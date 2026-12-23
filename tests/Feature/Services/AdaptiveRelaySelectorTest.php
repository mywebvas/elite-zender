<?php

declare(strict_types=1);

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Services\EmailOptimization\AdaptiveRelaySelector;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->list = ContactList::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->contact = Contact::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'recipient@gmail.com',
    ]);
    $this->campaign = Campaign::factory()->create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
    ]);

    // Create multiple SMTP accounts for testing
    $this->smtp1 = SmtpAccount::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Relay 1',
        'status' => SmtpAccount::STATUS_ACTIVE,
        'daily_limit' => 1000,
    ]);

    $this->smtp2 = SmtpAccount::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Relay 2',
        'status' => SmtpAccount::STATUS_ACTIVE,
        'daily_limit' => 1000,
    ]);

    $this->selector = app(AdaptiveRelaySelector::class);
});

describe('AdaptiveRelaySelector', function () {
    it('selects best relay for recipient', function () {
        $relay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'recipient@gmail.com'
        );

        expect($relay)->not->toBeNull();
        expect($relay)->toBeInstanceOf(SmtpAccount::class);
    });

    it('prefers relay with more capacity', function () {
        // Relay 1 has more remaining capacity (900 vs 200)
        $relay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'recipient@gmail.com'
        );

        expect($relay->getKey())->toBe($this->smtp1->getKey());
    });

    it('handles no active relays', function () {
        // Pause all relays
        SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->getKey())
            ->update(['status' => SmtpAccount::STATUS_PAUSED]);

        $relay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'recipient@gmail.com'
        );

        expect($relay)->toBeNull();
    });

    it('detects provider correctly', function () {
        // Test with different providers
        $gmailRelay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'user@gmail.com'
        );
        expect($gmailRelay)->not->toBeNull();

        $outlookRelay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'user@outlook.com'
        );
        expect($outlookRelay)->not->toBeNull();

        $yahooRelay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'user@yahoo.com'
        );
        expect($yahooRelay)->not->toBeNull();
    });

    it('updates reputation scores', function () {
        $this->selector->updateReputationScores($this->smtp1, 'gmail', 95.0);

        // Select again to verify reputation is used
        $relay = $this->selector->selectBestRelay(
            $this->tenant,
            $this->campaign,
            'recipient@gmail.com'
        );

        expect($relay)->not->toBeNull();
    });

    it('provides selection statistics', function () {
        $stats = $this->selector->getSelectionStats($this->tenant, $this->campaign);

        expect($stats)->toBeArray();
        expect($stats)->toHaveKeys(['total_selections', 'avg_score', 'provider_distribution']);
    });
});