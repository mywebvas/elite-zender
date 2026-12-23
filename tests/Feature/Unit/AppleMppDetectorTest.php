<?php

use App\Services\AppleMppDetector;

it('detects google image proxy pre-fetches as machine opens', function (): void {
    $detector = new AppleMppDetector;

    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/42.0.2311.135 Safari/537.36 GoogleImageProxy';
    expect($detector->detectClientType($ua))->toBe(AppleMppDetector::CLIENT_GOOGLE_PROXY)
        ->and($detector->isMachineOpen($ua))->toBeTrue();
});

it('detects apple mail privacy protection (mpp) pre-fetches', function (): void {
    $detector = new AppleMppDetector;

    // Standard macOS Apple Mail MPP proxy UA
    $mppUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko)';
    expect($detector->detectClientType($mppUa))->toBe(AppleMppDetector::CLIENT_APPLE_MPP)
        ->and($detector->isMachineOpen($mppUa))->toBeTrue();

    // iOS Apple Mail MPP UA
    $iosUa = 'Mozilla/5.0 AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148';
    expect($detector->detectClientType($iosUa))->toBe(AppleMppDetector::CLIENT_APPLE_MPP)
        ->and($detector->isMachineOpen($iosUa))->toBeTrue();
});

it('identifies genuine human desktop and mobile browsers', function (): void {
    $detector = new AppleMppDetector;

    $chromeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
    expect($detector->detectClientType($chromeUa))->toBe(AppleMppDetector::CLIENT_HUMAN)
        ->and($detector->isMachineOpen($chromeUa))->toBeFalse();

    $safariUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2.1 Safari/605.1.15';
    expect($detector->detectClientType($safariUa))->toBe(AppleMppDetector::CLIENT_HUMAN)
        ->and($detector->isMachineOpen($safariUa))->toBeFalse();
});
