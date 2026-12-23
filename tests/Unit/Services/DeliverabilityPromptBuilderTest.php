<?php

use App\Services\DeliverabilityPromptBuilder;

beforeEach(function (): void {
    $this->builder = new DeliverabilityPromptBuilder;
});

it('builds system prompt with deliverability heuristics and merge tag preservation', function (): void {
    $prompt = $this->builder->buildSystemPrompt('deliverability_scrub');

    expect($prompt)
        ->toContain('MERGE TAG PRESERVATION')
        ->toContain('must NEVER be removed, deleted, or fabricated')
        ->toContain('ZERO HIGH-RISK SPAM TRIGGERS')
        ->toContain('SENDCHECKIT 17-FACTOR SUBJECT LINE STANDARDS')
        ->toContain('PREHEADER HARMONY')
        ->toContain('"subject"')
        ->toContain('"preheader"')
        ->toContain('"body_html"')
        ->toContain('"improvements"');
});

it('tailors system prompt for ab_variants mode', function (): void {
    $prompt = $this->builder->buildSystemPrompt('ab_variants');

    expect($prompt)
        ->toContain('Curiosity Hook')
        ->toContain('Social Proof')
        ->toContain('Direct 1-to-1');
});

it('tailors system prompt for primary_tab_transformer mode', function (): void {
    $prompt = $this->builder->buildSystemPrompt('primary_tab_transformer');

    expect($prompt)
        ->toContain('PROMOTIONS TO PRIMARY TAB TRANSFORMER')
        ->toContain('lands in Gmail/Outlook Primary Inbox');
});

it('builds user prompt with target and custom operator instructions', function (): void {
    $prompt = $this->builder->buildUserPrompt(
        subject: '100% Free Trial!',
        preheader: 'Act now before it ends',
        htmlBody: '<p>Click here to win cash!</p>',
        target: 'subject',
        customInstructions: 'Make tone humorous and target B2B founders',
    );

    expect($prompt)
        ->toContain('Target to optimize: subject')
        ->toContain('Current Subject Line: "100% Free Trial!"')
        ->toContain('Current Preheader: "Act now before it ends"')
        ->toContain('<p>Click here to win cash!</p>')
        ->toContain('Special Operator Instructions:')
        ->toContain('Make tone humorous and target B2B founders');
});
