<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Platform\ActivityLogger;
use App\Platform\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Platform configuration.
 *
 * Everything here was previously env-only, which meant rotating a leaked
 * Stripe key or closing signups during an incident required a deploy. That is
 * the wrong response time for both.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly Settings $settings,
        private readonly ActivityLogger $activity,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.index', [
            'schema' => Settings::schema(),
            'groups' => Settings::groups(),
            'values' => $this->settings->forDisplay(),
            'gateways' => app(\App\Billing\PaymentGatewayManager::class)->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $schema = Settings::schema();

        $rules = [];

        foreach ($schema as $key => $meta) {
            // Dots are path separators in validation, so the form posts a
            // flat map keyed by index and we rebuild it below.
            $rules['settings.'.str_replace('.', '__', $key)] = match ($meta['type']) {
                'bool' => ['nullable', 'boolean'],
                'int' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
                default => ['nullable', 'string', 'max:2048'],
            };
        }

        $validated = $request->validate($rules);

        $values = [];

        foreach ($schema as $key => $meta) {
            $field = str_replace('.', '__', $key);

            $values[$key] = $meta['type'] === 'bool'
                ? $request->boolean('settings.'.$field)
                : ($validated['settings'][$field] ?? null);
        }

        $this->settings->put($values);

        // The values themselves are not logged — Settings marks secrets, and
        // an audit row that leaks the key it recorded is worse than no row.
        $this->activity->record(
            action: 'settings.update',
            description: 'Updated platform settings',
            severity: AdminActivity::SEVERITY_CRITICAL,
            changes: ['fields' => array_keys(array_filter($values, static fn ($v) => $v !== null && $v !== ''))],
        );

        return back()->with('success', 'Settings saved. Changes are live immediately.');
    }

    /** Remove one override so the compiled config takes over again. */
    public function reset(Request $request): RedirectResponse
    {
        $key = (string) $request->input('key');

        abort_unless(array_key_exists($key, Settings::schema()), 422);

        $this->settings->forget($key);

        $this->activity->record(
            action: 'settings.reset',
            description: "Reset “{$key}” to its deployed default",
            severity: AdminActivity::SEVERITY_NOTICE,
        );

        return back()->with('success', 'Reset to the deployed default.');
    }

    /** Test OpenRouter connection with configured or submitted key. */
    public function testOpenRouter(Request $request, \App\Services\OpenRouterService $openRouter): \Illuminate\Http\JsonResponse
    {
        $submittedKey = $request->input('api_key') ? (string) $request->input('api_key') : null;
        $result = $openRouter->testConnection($submittedKey);
        $freeModels = $openRouter->discoverFreeModels();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['success'] ? "Connection successful! Model responded in {$result['latency_ms']}ms." : ($result['error'] ?? 'Connection failed'),
            'latency_ms' => $result['latency_ms'],
            'resolved_model' => $result['model'],
            'free_models_count' => count($freeModels),
            'error' => $result['error'],
        ]);
    }

    /** Test system mail delivery with configured or submitted recipient. */
    public function testSystemMail(Request $request, \App\Services\SystemMailerService $systemMailer): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);

        $result = $systemMailer->testConnection($validated['email']);

        $this->activity->record(
            action: 'settings.test_system_mail',
            description: "Dispatched system test email to {$validated['email']}: ".($result['success'] ? 'SUCCESS' : 'FAILED'),
            severity: $result['success'] ? AdminActivity::SEVERITY_INFO : AdminActivity::SEVERITY_NOTICE,
            changes: ['recipient' => $validated['email'], 'result' => $result],
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
