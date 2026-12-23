<?php

use App\Models\Campaign;
use App\Support\EmailTemplates;

beforeEach(function (): void {
    $this->user = actingAsTenantUser();
});

it('provides exactly 15 unique high-deliverability starter templates', function (): void {
    $templates = EmailTemplates::all();

    expect($templates)->toHaveCount(15);

    $ids = [];
    foreach ($templates as $template) {
        expect($template['id'])->toBeString()->not->toBeEmpty()
            ->and($template['name'])->toBeString()->not->toBeEmpty()
            ->and($template['category'])->toBeString()->not->toBeEmpty()
            ->and($template['category_label'])->toBeString()->not->toBeEmpty()
            ->and($template['subject'])->toBeString()->not->toBeEmpty()
            ->and($template['preheader'])->toBeString()->not->toBeEmpty()
            ->and($template['description'])->toBeString()->not->toBeEmpty()
            ->and($template['body_html'])->toBeString()->not->toBeEmpty();

        expect($ids)->not->toContain($template['id']);
        $ids[] = $template['id'];
    }
});

it('renders the template library and starter bar on campaigns create', function (): void {
    $response = $this->get(route('campaigns.create'))->assertOk();

    $response->assertSee('Need high-converting email copy?')
        ->assertSee('15 Niche Templates')
        ->assertSee('Browse 15 Templates')
        ->assertSee('Email Template Library');

    foreach (EmailTemplates::all() as $template) {
        $response->assertSee($template['id']);
    }
});

it('stores and renders a campaign initialized with template copy', function (): void {
    $template = EmailTemplates::all()[0]; // B2B Cold Outreach

    $this->post(route('campaigns.store'), [
        'name' => 'Outreach Campaign',
        'subject' => $template['subject'],
        'preheader' => $template['preheader'],
        'editor_html' => $template['body_html'],
    ])->assertRedirect(route('campaigns.index'))->assertSessionHasNoErrors();

    $campaign = Campaign::where('name', 'Outreach Campaign')->first();
    expect($campaign)->not->toBeNull()
        ->and($campaign->subject)->toBe($template['subject'])
        ->and($campaign->preheader)->toBe($template['preheader'])
        ->and($campaign->body_html)->toContain('role="presentation"');
});
