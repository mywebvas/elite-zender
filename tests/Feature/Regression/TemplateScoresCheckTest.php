<?php

use App\Services\SpamScoreAnalyzer;
use App\Support\EmailTemplates;

it('guarantees all 15 built-in email templates score a legitimate 100/100 spam score with zero flags', function (): void {
    $analyzer = app(SpamScoreAnalyzer::class);
    $templates = EmailTemplates::all();

    expect($templates)->toHaveCount(15);

    foreach ($templates as $template) {
        $result = $analyzer->analyze($template['subject'], $template['body_html'], $template['preheader']);

        expect($result['score'])->toBe(100, "Template {$template['id']} scored {$result['score']} instead of 100.")
            ->and($result['grade'])->toBe('A')
            ->and($result['status'])->toBe('Inbox Ready')
            ->and($result['flags'])->toBeEmpty("Template {$template['id']} has unexpected spam flags: ".json_encode($result['flags']));
    }
});
