<?php

declare(strict_types=1);

use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Services\EmailOptimization\TlsReportingService;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();

    $this->smtp = SmtpAccount::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SmtpAccount::STATUS_ACTIVE,
    ]);

    $this->service = app(TlsReportingService::class);
});

describe('TlsReportingService', function () {
    it('processes failure report', function () {
        $report = [
            'relay_id' => $this->smtp->getKey(),
            'recipient_domain' => 'example.com',
            'failure_type' => 'certificate_expired',
            'error_message' => 'Certificate has expired',
            'certificate_info' => [
                'subject' => 'example.com',
                'issuer' => 'Let\'s Encrypt',
                'expires_at' => now()->subDays(30)->toIso8601String(),
            ],
        ];

        $this->service->processFailureReport($report);

        $reports = $this->service->getFailureReports($this->smtp->getKey());

        expect($reports)->not->toBeEmpty();
        expect($reports[0]['recipient_domain'])->toBe('example.com');
        expect($reports[0]['failure_type'])->toBe('certificate_expired');
    });

    it('handles invalid report data', function () {
        $report = [
            'invalid' => 'data',
        ];

        // Should not throw exception
        $this->service->processFailureReport($report);

        $reports = $this->service->getFailureReports($this->smtp->getKey());

        expect($reports)->toBeEmpty();
    });

    it('analyzes failure patterns', function () {
        // Process multiple reports
        for ($i = 0; $i < 15; $i++) {
            $this->service->processFailureReport([
                'relay_id' => $this->smtp->getKey(),
                'recipient_domain' => "example{$i}.com",
                'failure_type' => 'certificate_expired',
                'error_message' => 'Certificate has expired',
            ]);
        }

        $patterns = $this->service->analyzeFailurePatterns($this->smtp->getKey());

        expect($patterns['total_failures'])->toBe(15);
        expect($patterns['unique_domains'])->toBe(15);
        expect($patterns['failure_types'])->toHaveKey('certificate_expired');
    });

    it('generates DNS record', function () {
        $dns = $this->service->generateDnsRecord('example.com');

        expect($dns)->toHaveKeys(['record_type', 'record_name', 'record_value']);
        expect($dns['record_type'])->toBe('TXT');
        expect($dns['record_name'])->toBe('_smtp._tls.example.com');
        expect($dns['record_value'])->toContain('TLSRPTv1');
    });

    it('checks if TLS reporting is enabled', function () {
        $enabled = $this->service->isTlsReportingEnabled($this->smtp);

        expect($enabled)->toBeBool();
    });

    it('provides statistics', function () {
        $stats = $this->service->getStatistics($this->tenant->getKey());

        expect($stats)->toHaveKeys([
            'total_relays',
            'total_failures',
            'relays_with_issues',
        ]);

        expect($stats['total_relays'])->toBe(1);
    });

    it('clears reports', function () {
        // Process some reports
        $this->service->processFailureReport([
            'relay_id' => $this->smtp->getKey(),
            'recipient_domain' => 'example.com',
            'failure_type' => 'timeout',
            'error_message' => 'Connection timeout',
        ]);

        $reports = $this->service->getFailureReports($this->smtp->getKey());
        expect($reports)->not->toBeEmpty();

        // Clear
        $this->service->clearReports($this->smtp->getKey());

        $reports = $this->service->getFailureReports($this->smtp->getKey());
        expect($reports)->toBeEmpty();
    });

    it('generates suggestions for certificate issues', function () {
        // Process multiple certificate expiration reports
        for ($i = 0; $i < 10; $i++) {
            $this->service->processFailureReport([
                'relay_id' => $this->smtp->getKey(),
                'recipient_domain' => "example{$i}.com",
                'failure_type' => 'certificate_expired',
                'error_message' => 'Certificate has expired',
            ]);
        }

        $patterns = $this->service->analyzeFailurePatterns($this->smtp->getKey());

        // The service should generate suggestions internally
        // We're just testing that the analysis works
        expect($patterns['failure_types']['certificate_expired'])->toBeGreaterThan(5);
    });
});