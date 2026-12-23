<?php

namespace App\Services;

use App\Models\Tenant;
use App\Platform\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * OpenRouter LLM API & Dynamic Free Model Orchestration Service.
 *
 * Provides:
 *  - Dynamic discovery and ranking of OpenRouter zero-cost (:free) models
 *  - Encrypted credential resolution (tenant override -> platform settings)
 *  - Strict JSON schema completions for campaign deliverability optimization
 *  - Resilient timeout handling, latency telemetry, and circuit breaker caching
 */
final class OpenRouterService
{
    private const COMPLETIONS_URL = 'https://openrouter.ai/api/v1/chat/completions';

    private const MODELS_URL = 'https://openrouter.ai/api/v1/models';

    private const CACHE_FREE_MODELS = 'platform:openrouter_free_models';

    /**
     * Curated priority rank for free models when dynamic list is resolved.
     *
     * @var list<string>
     */
    private const FREE_MODEL_PRIORITY = [
        'google/gemini-2.0-flash-exp:free',
        'google/gemini-2.0-flash:free',
        'meta-llama/llama-3.3-70b-instruct:free',
        'deepseek/deepseek-r1:free',
        'deepseek/deepseek-chat:free',
        'qwen/qwen-2.5-72b-instruct:free',
        'meta-llama/llama-3.1-70b-instruct:free',
        'mistralai/mistral-7b-instruct:free',
    ];

    public function __construct(
        private readonly DeliverabilityPromptBuilder $promptBuilder,
    ) {}

    /**
     * Resolve the effective OpenRouter API key.
     * Checks tenant workspace override first, falling back to platform settings.
     */
    public function getApiKey(?Tenant $tenant = null): ?string
    {
        if ($tenant !== null && app(\App\Billing\PlanGate::class)->canUseByok($tenant)) {
            $tenantKey = (string) $tenant->setting('ai.openrouter_api_key');
            if (trim($tenantKey) !== '') {
                try {
                    return trim(\Illuminate\Support\Facades\Crypt::decryptString($tenantKey));
                } catch (Throwable) {
                    return trim($tenantKey);
                }
            }
        }

        $platformKey = (string) Settings::value('ai.openrouter.api_key');

        return trim($platformKey) !== '' ? trim($platformKey) : null;
    }

    /**
     * Discover and cache active free (:free) models from OpenRouter.
     *
     * @return list<array{id: string, name: string, context_length: int}>
     */
    public function discoverFreeModels(): array
    {
        return Cache::remember(self::CACHE_FREE_MODELS, 6 * 3600, function (): array {
            try {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'HTTP-Referer' => 'https://elitesender.app',
                        'X-Title' => 'EliteSender Free Model Discovery',
                    ])
                    ->get(self::MODELS_URL);

                if (! $response->successful()) {
                    return $this->fallbackFreeModels();
                }

                $data = $response->json('data') ?? [];
                $freeModels = [];

                foreach ($data as $m) {
                    $id = (string) ($m['id'] ?? '');
                    $pricing = $m['pricing'] ?? [];
                    $isZeroPrice = (float) ($pricing['prompt'] ?? 1) === 0.0 && (float) ($pricing['completion'] ?? 1) === 0.0;

                    if (str_ends_with($id, ':free') || $isZeroPrice) {
                        $freeModels[] = [
                            'id' => $id,
                            'name' => (string) ($m['name'] ?? $id),
                            'context_length' => (int) ($m['context_length'] ?? 8192),
                        ];
                    }
                }

                if ($freeModels === []) {
                    return $this->fallbackFreeModels();
                }

                // Sort models according to our curated priority rank
                usort($freeModels, function (array $a, array $b): int {
                    $rankA = array_search($a['id'], self::FREE_MODEL_PRIORITY, true);
                    $rankB = array_search($b['id'], self::FREE_MODEL_PRIORITY, true);

                    $rankA = $rankA === false ? 999 : $rankA;
                    $rankB = $rankB === false ? 999 : $rankB;

                    return $rankA <=> $rankB;
                });

                return $freeModels;
            } catch (Throwable) {
                return $this->fallbackFreeModels();
            }
        });
    }

    /**
     * Resolve the active model ID to use.
     */
    public function resolveActiveModel(?Tenant $tenant = null): string
    {
        $autoSelectFree = (bool) Settings::value('ai.openrouter.auto_select_free', true);

        if ($autoSelectFree) {
            $freeList = $this->discoverFreeModels();
            if ($freeList !== [] && isset($freeList[0]['id'])) {
                return $freeList[0]['id'];
            }

            return self::FREE_MODEL_PRIORITY[0];
        }

        $configured = (string) Settings::value('ai.openrouter.model');

        return trim($configured) !== '' ? trim($configured) : self::FREE_MODEL_PRIORITY[0];
    }

    /**
     * Test OpenRouter connection and return live latency and active model.
     *
     * @return array{success: bool, model: string, latency_ms: int, error: ?string}
     */
    public function testConnection(?string $apiKey = null): array
    {
        $key = $apiKey ?? $this->getApiKey();

        if ($key === null || $key === '') {
            return [
                'success' => false,
                'model' => 'none',
                'latency_ms' => 0,
                'error' => 'No OpenRouter API key configured.',
            ];
        }

        $model = $this->resolveActiveModel();
        $start = microtime(true);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => "Bearer {$key}",
                    'HTTP-Referer' => 'https://elitesender.app',
                    'X-Title' => 'EliteSender Connection Check',
                ])
                ->post(self::COMPLETIONS_URL, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Respond with the single word "OK".'],
                    ],
                    'max_tokens' => 10,
                ]);

            $latency = (int) round((microtime(true) - $start) * 1000);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'model' => $model,
                    'latency_ms' => $latency,
                    'error' => null,
                ];
            }

            $errMsg = $response->json('error.message') ?? "HTTP {$response->status()}";

            return [
                'success' => false,
                'model' => $model,
                'latency_ms' => $latency,
                'error' => "OpenRouter Error: {$errMsg}",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'model' => $model,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Optimize campaign subject, preheader, and body for deliverability and open rates.
     *
     * @return array{
     *     success: bool,
     *     subject: string,
     *     preheader: string,
     *     body_html: string,
     *     explanation: string,
     *     improvements: list<string>,
     *     ab_variants: list<array{label: string, angle: string, subject: string, preheader: string}>,
     *     model_used: string,
     *     error: ?string
     * }
     */
    public function optimize(
        string $subject,
        string $preheader,
        string $htmlBody,
        string $mode = 'deliverability_scrub',
        string $target = 'full',
        ?Tenant $tenant = null,
        ?string $customInstructions = null,
    ): array {
        $apiKey = $this->getApiKey($tenant);

        if ($apiKey === null || $apiKey === '') {
            return [
                'success' => false,
                'subject' => $subject,
                'preheader' => $preheader,
                'body_html' => $htmlBody,
                'explanation' => '',
                'improvements' => [],
                'ab_variants' => [],
                'model_used' => 'none',
                'error' => 'OpenRouter API key is not configured. Please add an API key in Platform Settings or Workspace Settings.',
            ];
        }

        $model = $this->resolveActiveModel($tenant);
        $systemPrompt = $this->promptBuilder->buildSystemPrompt($mode);
        $userPrompt = $this->promptBuilder->buildUserPrompt($subject, $preheader, $htmlBody, $target, $customInstructions);

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'HTTP-Referer' => 'https://elitesender.app',
                    'X-Title' => 'EliteSender Deliverability Copilot',
                ])
                ->post(self::COMPLETIONS_URL, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => 0.25,
                ]);

            if (! $response->successful()) {
                $err = $response->json('error.message') ?? "HTTP {$response->status()}";

                return [
                    'success' => false,
                    'subject' => $subject,
                    'preheader' => $preheader,
                    'body_html' => $htmlBody,
                    'explanation' => '',
                    'improvements' => [],
                    'ab_variants' => [],
                    'model_used' => $model,
                    'error' => "OpenRouter error: {$err}",
                ];
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            $parsed = json_decode($content, true);

            if (! is_array($parsed)) {
                // If JSON extraction failed, try matching with regex
                if (preg_match('/\{[\s\S]*\}/', $content, $jsonMatch)) {
                    $parsed = json_decode($jsonMatch[0], true);
                }
            }

            if (! is_array($parsed)) {
                return [
                    'success' => false,
                    'subject' => $subject,
                    'preheader' => $preheader,
                    'body_html' => $htmlBody,
                    'explanation' => '',
                    'improvements' => [],
                    'ab_variants' => [],
                    'model_used' => $model,
                    'error' => 'Model did not return valid JSON output. Please retry.',
                ];
            }

            $optimizedSubject = trim((string) ($parsed['subject'] ?? $subject));
            $optimizedPreheader = trim((string) ($parsed['preheader'] ?? $preheader));
            $optimizedBody = trim((string) ($parsed['body_html'] ?? $htmlBody));
            $explanation = trim((string) ($parsed['explanation'] ?? ''));

            /** @var list<string> $improvements */
            $improvements = array_values(array_filter(
                (array) ($parsed['improvements'] ?? []),
                'is_string',
            ));

            /** @var list<array{label: string, angle: string, subject: string, preheader: string}> $variants */
            $variants = [];
            foreach ((array) ($parsed['ab_variants'] ?? []) as $v) {
                if (is_array($v) && isset($v['subject'])) {
                    $variants[] = [
                        'label' => (string) ($v['label'] ?? 'Variant'),
                        'angle' => (string) ($v['angle'] ?? ''),
                        'subject' => (string) $v['subject'],
                        'preheader' => (string) ($v['preheader'] ?? ''),
                    ];
                }
            }

            return [
                'success' => true,
                'subject' => $target === 'body' ? $subject : $optimizedSubject,
                'preheader' => $target === 'body' ? $preheader : $optimizedPreheader,
                'body_html' => ($target === 'subject' || $target === 'preheader') ? $htmlBody : $optimizedBody,
                'explanation' => $explanation,
                'improvements' => $improvements,
                'ab_variants' => $variants,
                'model_used' => $model,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'subject' => $subject,
                'preheader' => $preheader,
                'body_html' => $htmlBody,
                'explanation' => '',
                'improvements' => [],
                'ab_variants' => [],
                'model_used' => $model,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return list<array{id: string, name: string, context_length: int}>
     */
    private function fallbackFreeModels(): array
    {
        return [
            ['id' => 'google/gemini-2.0-flash-exp:free', 'name' => 'Google: Gemini 2.0 Flash (Free)', 'context_length' => 1048576],
            ['id' => 'meta-llama/llama-3.3-70b-instruct:free', 'name' => 'Meta: Llama 3.3 70B Instruct (Free)', 'context_length' => 131072],
            ['id' => 'deepseek/deepseek-r1:free', 'name' => 'DeepSeek: R1 (Free)', 'context_length' => 65536],
            ['id' => 'qwen/qwen-2.5-72b-instruct:free', 'name' => 'Qwen 2.5 72B Instruct (Free)', 'context_length' => 32768],
        ];
    }
}
