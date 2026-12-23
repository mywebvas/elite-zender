<?php

declare(strict_types=1);

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Models\Tenant;
use App\Models\SmtpAccount;
use App\Services\EmailOptimization\OptimizedCampaignSender;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    Mail::fake();

    $this->tenant = Tenant::factory()->create();
    $this->list = ContactList::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->contact = Contact::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'recipient@gmail.com',
    ]);
    $this->campaign = Campaign::factory()->create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'subject' => 'Test Campaign',
        'body_html' => '<p>Test content</p>',
        'body_text' => 'Test content',
    ]);
    $this->smtp = SmtpAccount::factory()->create([
        'tenant_id' => $this->tenant->id,
        'from_email' => 'sender@example.com',
        'from_name' => 'Test Sender',
    ]);

    $this->sender = app(OptimizedCampaignSender::class);
});

describe('OptimizedCampaignSender', function () {
    it('sends optimized email successfully', function () {
        $result = $this->sender->send(
            campaign: $this->campaign,
            contact: $this->contact,
            smtp: $this->smtp,
            mailerKey: 'default',
        );

        expect($result['success'])->toBeTrue();
        expect($result['error'])->toBeNull();
        expect($result['optimization_result'])->not->toBeNull();

        Mail::assertSent(\App\Mail\CampaignEmail::class);
    });

    it('returns optimization result with metadata', function () {
        $result = $this->sender->send(
            campaign: $this->campaign,
            contact: $this->contact,
            smtp: $this->smtp,
            mailerKey: 'default',
        );

        $optimizationResult = $result['optimization_result'];

        expect($optimizationResult)->toBeInstanceOf(\App\Services\EmailOptimization\OptimizedEmail::class);
        expect($optimizationResult->provider)->toBe('gmail');
        expect($optimizationResult->tier)->not->toBeNull();
        expect($optimizationResult->processingTimeMs)->toBeGreaterThan(0);
    });

    it('logs optimization results', function () {
        Log::shouldReceive('info')
            ->once()
            ->with('Optimized campaign email sent', Mockery::type('array'));

        $this->sender->send(
            campaign: $this->campaign,
            contact: $this->contact,
            smtp: $this->smtp,
            mailerKey: 'default',
        );
    });

    it('handles send failures gracefully', function () {
        Mail::shouldReceive('mailer')
            ->andReturnSelf();

        Mail::shouldReceive('send')
            ->andThrow(new Exception('Send failed'));

        $result = $this->sender->send(
            campaign: $this->campaign,
            contact: $this->contact,
            smtp: $this->smtp,
            mailerKey: 'default',
        );

        expect($result['success'])->toBeFalse();
        expect($result['error'])->not->toBeNull();
    });

    it('provides campaign optimization stats', function () {
        $stats = $this->sender->getCampaignOptimizationStats($this->campaign);

        expect($stats)->toBeArray();
        expect($stats)->toHaveKeys(['total', 'optimized', 'avg_score', 'issues']);
    });
});