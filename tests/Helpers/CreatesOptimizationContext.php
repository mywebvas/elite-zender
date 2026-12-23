<?php

declare(strict_types=1);

namespace Tests\Helpers;

use App\Models\Tenant;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Services\EmailOptimization\OptimizationContext;
use App\Services\EmailOptimization\OptimizationTier;

/**
 * Helper trait for creating optimization contexts in tests.
 */
trait CreatesOptimizationContext
{
    protected function createContext(
        string $email = 'recipient@gmail.com',
        OptimizationTier $tier = OptimizationTier::Balanced,
        bool $optimizationDisabled = false,
        ?string $provider = null,
    ): OptimizationContext {
        $tenant = Tenant::factory()->create();
        $list = ContactList::factory()->create(['tenant_id' => $tenant->id]);
        $contact = Contact::factory()->create([
            'email' => $email,
            'tenant_id' => $tenant->id,
        ]);

        $campaign = Campaign::factory()->create([
            'tenant_id' => $tenant->id,
            'list_id' => $list->id,
        ]);

        return new OptimizationContext(
            tenant: $tenant,
            campaign: $campaign,
            contact: $contact,
            subject: 'Test Subject',
            htmlBody: '<p>Test content</p>',
            textBody: 'Test content',
        );
    }
}