<?php

namespace App\Services;

use App\Platform\Settings;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SystemMailerService
{
    /**
     * Determine if a managed system mailer is active and configured.
     */
    public function isManaged(): bool
    {
        $driver = (string) Settings::value('system.mail.driver', 'env');
        $host = (string) Settings::value('system.mail.host', '');

        return $driver === 'managed' && filled($host);
    }

    /**
     * Get the configured sender identity for system notifications.
     *
     * @return array{address: string, name: string}
     */
    public function fromIdentity(): array
    {
        $address = (string) Settings::value('system.mail.from_address', '');
        $name = (string) Settings::value('system.mail.from_name', '');

        return [
            'address' => filled($address) ? $address : (string) config('mail.from.address', 'notifications@elitesender.app'),
            'name' => filled($name) ? $name : (string) config('mail.from.name', 'EliteSender'),
        ];
    }

    /**
     * Execute a closure using the dynamically registered system mailer.
     *
     * Under Octane and queue workers, mailer configurations survive requests.
     * We register a transient throwaway mailer config and clean it up immediately
     * after execution in a finally block to prevent credential leakage.
     *
     * @template T
     *
     * @param  callable(Mailer, array{address: string, name: string}): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed
    {
        if (! $this->isManaged()) {
            $from = $this->fromIdentity();
            /** @var Mailer $defaultMailer */
            $defaultMailer = Mail::mailer();

            return $callback($defaultMailer, $from);
        }

        $mailerKey = 'system_managed_'.bin2hex(random_bytes(4));
        $host = (string) Settings::value('system.mail.host');
        $port = (int) Settings::value('system.mail.port', 587);
        $encryption = (string) Settings::value('system.mail.encryption', 'tls');
        $username = (string) Settings::value('system.mail.username');
        $password = (string) Settings::value('system.mail.password');
        $from = $this->fromIdentity();

        Config::set("mail.mailers.{$mailerKey}", [
            'transport' => 'smtp',
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption === 'none' ? null : $encryption,
            'username' => $username,
            'password' => $password,
            'timeout' => 15,
        ]);

        try {
            /** @var Mailer $mailer */
            $mailer = Mail::mailer($mailerKey);

            return $callback($mailer, $from);
        } finally {
            $mailers = config('mail.mailers', []);
            unset($mailers[$mailerKey]);
            Config::set('mail.mailers', $mailers);
            Mail::forgetMailers();
        }
    }

    /**
     * Send a real-time diagnostic test email and report latency and status.
     *
     * @return array{success: bool, message: string, latency_ms: int}
     */
    public function testConnection(string $recipientEmail): array
    {
        $startTime = microtime(true);

        try {
            $this->run(function (Mailer $mailer, array $from) use ($recipientEmail): void {
                $time = now()->toDateTimeString();
                $host = $this->isManaged() ? (string) Settings::value('system.mail.host') : (string) config('mail.mailers.smtp.host', 'env-default');

                $mailer->raw(
                    "Hello from EliteSender,\n\nThis is a verified test email sent via your configured System Transactional Mailer ({$host}).\n\nDispatched at: {$time}\nSender: {$from['address']}\nRecipient: {$recipientEmail}\n\nYour system transactional mail pipeline is operational and healthy.",
                    function ($message) use ($recipientEmail, $from): void {
                        $message->to($recipientEmail)
                            ->from($from['address'], $from['name'])
                            ->subject('✅ EliteSender System Mailer Verification Test');
                    },
                );
            });

            $latency = (int) round((microtime(true) - $startTime) * 1000);

            return [
                'success' => true,
                'message' => "Test email successfully delivered to {$recipientEmail} in {$latency}ms.",
                'latency_ms' => $latency,
            ];
        } catch (Throwable $e) {
            $latency = (int) round((microtime(true) - $startTime) * 1000);
            Log::error('SystemMailer testConnection failed', [
                'error' => $e->getMessage(),
                'recipient' => $recipientEmail,
            ]);

            return [
                'success' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
                'latency_ms' => $latency,
            ];
        }
    }
}
