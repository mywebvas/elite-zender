<?php

use App\Services\DnsDiagnosticService;

it('extracts domain from email address or naked domain string', function (): void {
    $service = new DnsDiagnosticService;

    expect($service->extractDomain('sender@example.com'))->toBe('example.com')
        ->and($service->extractDomain('EXAMPLE.COM'))->toBe('example.com')
        ->and($service->extractDomain('https://sub.example.com/path'))->toBe('sub.example.com')
        ->and($service->extractDomain(''))->toBe('');
});

it('parses DMARC records correctly', function (): void {
    $service = new DnsDiagnosticService;

    $parsed = $service->parseDmarc('v=DMARC1; p=quarantine; pct=100; rua=mailto:dmarc@example.com');
    expect($parsed['valid'])->toBeTrue()
        ->and($parsed['policy'])->toBe('quarantine')
        ->and($parsed['rua'])->toBe('mailto:dmarc@example.com');

    $invalid = $service->parseDmarc('v=spf1 include:_spf.google.com ~all');
    expect($invalid['valid'])->toBeFalse();
});

it('parses SPF records correctly', function (): void {
    $service = new DnsDiagnosticService;

    $parsed = $service->parseSpf('v=spf1 include:_spf.google.com ~all');
    expect($parsed['valid'])->toBeTrue()
        ->and($parsed['all'])->toBe('~all')
        ->and($parsed['includes'])->toContain('_spf.google.com');

    $none = $service->parseSpf('some random txt record');
    expect($none['valid'])->toBeFalse();
});
