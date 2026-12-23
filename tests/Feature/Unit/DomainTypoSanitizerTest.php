<?php

use App\Services\DomainTypoSanitizer;

it('corrects common email provider domain typos', function (): void {
    $sanitizer = new DomainTypoSanitizer;

    expect($sanitizer->sanitize('subscriber@gmial.com'))->toBe('subscriber@gmail.com')
        ->and($sanitizer->sanitize('user@gmai.com'))->toBe('user@gmail.com')
        ->and($sanitizer->sanitize('hello@gmail.con'))->toBe('hello@gmail.com')
        ->and($sanitizer->sanitize('person@yaho.com'))->toBe('person@yahoo.com')
        ->and($sanitizer->sanitize('lead@hotmial.com'))->toBe('lead@hotmail.com')
        ->and($sanitizer->sanitize('ceo@outloo.com'))->toBe('ceo@outlook.com')
        ->and($sanitizer->sanitize('apple@icoud.com'))->toBe('apple@icloud.com');
});

it('preserves valid and corporate domains unchanged', function (): void {
    $sanitizer = new DomainTypoSanitizer;

    expect($sanitizer->sanitize('clean@gmail.com'))->toBe('clean@gmail.com')
        ->and($sanitizer->sanitize('founder@stripe.com'))->toBe('founder@stripe.com')
        ->and($sanitizer->sanitize(''))->toBe('');
});
