<?php

/**
 * Quick test script to verify email optimization is working.
 *
 * Run with: php test_email_optimization.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Tenant;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Services\EmailOptimization\EmailOptimizationService;
use App\Services\EmailOptimization\OptimizationTier;

echo "=== Email Optimization Test ===\n\n";

// Check feature flag
$enabled = config('features.email_optimization');
echo "Feature flag enabled: " . ($enabled ? 'YES ✅' : 'NO ❌') . "\n\n";

if (!$enabled) {
    echo "ERROR: Email optimization is not enabled!\n";
    echo "Set EMAIL_OPTIMIZATION_ENABLED=true in .env\n";
    exit(1);
}

// Create test data
echo "Creating test data...\n";
$tenant = Tenant::factory()->create();
$list = ContactList::factory()->create(['tenant_id' => $tenant->id]);
$contact = Contact::factory()->create([
    'tenant_id' => $tenant->id,
    'email' => 'test@gmail.com',
]);
$campaign = Campaign::factory()->create([
    'tenant_id' => $tenant->id,
    'list_id' => $list->id,
    'subject' => 'Test Campaign',
    'body_html' => '<p>This is a test campaign with FREE content!</p>',
    'body_text' => 'This is a test campaign with FREE content!',
]);

echo "✓ Tenant: {$tenant->id}\n";
echo "✓ Contact: {$contact->email}\n";
echo "✓ Campaign: {$campaign->id}\n\n";

// Test optimization
echo "Testing optimization...\n";
$optimizer = app(EmailOptimizationService::class);

$context = $optimizer->createContextForCampaign(
    tenant: $tenant,
    campaign: $campaign,
    contact: $contact,
    subject: $campaign->subject,
    htmlBody: $campaign->body_html,
    textBody: $campaign->body_text,
);

$email = (new Symfony\Component\Mime\Email())
    ->subject($campaign->subject)
    ->from('sender@example.com')
    ->to($contact->email)
    ->html($campaign->body_html)
    ->text($campaign->body_text);

$startTime = microtime(true);
$result = $optimizer->optimize($email, $context);
$processingTime = (microtime(true) - $startTime) * 1000;

echo "✓ Optimization completed\n";
echo "  - Success: " . ($result->isSuccess() ? 'YES ✅' : 'NO ❌') . "\n";
echo "  - Optimized: " . ($result->optimized ? 'YES ✅' : 'NO ❌') . "\n";
echo "  - Provider: " . ($result->provider ?? 'N/A') . "\n";
echo "  - Tier: " . ($result->tier?->value ?? 'N/A') . "\n";
echo "  - Processing time: " . round($processingTime, 2) . "ms\n";
echo "  - Content score: " . ($result->getContentScore() ?? 'N/A') . "\n";

if ($result->getContentIssues()) {
    echo "  - Issues found: " . count($result->getContentIssues()) . "\n";
    foreach ($result->getContentIssues() as $issue) {
        echo "    * $issue\n";
    }
}

echo "\n";
echo "=== Test Complete ===\n";

// Cleanup
$contact->delete();
$campaign->delete();
$list->delete();
$tenant->delete();

echo "✓ Test data cleaned up\n";