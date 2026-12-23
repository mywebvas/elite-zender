<?php

use App\Models\Contact;
use App\Models\Role;
use App\Models\Tenant;
use App\Tenancy\TenantContext;

beforeEach(function (): void {
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);

    TenantContext::run($this->tenant, function (): void {
        Contact::factory()->create(['tenant_id' => $this->tenant->id]);
    });
});

it('includes pre-flight spam analysis in the live preview payload', function (): void {
    $response = $this->postJson(route('campaigns.preview'), [
        'subject' => 'URGENT: WIN 100% FREE PRIZES NOW!!!',
        'editor_html' => '<p>Click here immediately: <a href="http://insecure.org">claim</a></p>',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'subject',
                'preheader',
                'html',
                'text',
                'spam_analysis' => [
                    'score',
                    'grade',
                    'flags',
                ],
            ],
        ]);

    $score = $response->json('data.spam_analysis.score');
    expect($score)->toBeLessThan(80);
});
