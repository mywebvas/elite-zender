# Email Optimization System

Ultra-highly optimized MIME/multipart system for all emails going out from the platform, optimized for inbox placement regardless of content.

## Architecture

The system is built as a modular pipeline with clear separation of concerns:

### Core Components

1. **EmailOptimizationService** (Main Orchestrator)
   - Coordinates all optimization components
   - Single entry point for optimization
   - Handles errors gracefully with fallback strategies

2. **OptimizationContext** (Immutable Context)
   - Carries all information needed for optimization decisions
   - No database queries or service container access
   - Determines optimization tier based on plan

3. **OptimizationTier** (Enum)
   - `Fast` (<50ms) - Essential fixes only
   - `Balanced` (100-300ms) - Smart optimization with caching
   - `Deep` (500ms-2s) - Comprehensive analysis with ML

4. **MimeOptimizer** (MIME Structure)
   - Ensures proper multipart structure
   - Optimizes encoding based on provider support
   - Handles attachments and inline images

5. **HeaderOptimizer** (Headers)
   - List-Unsubscribe headers (RFC 8058)
   - Precedence headers for bulk mail
   - Message-ID generation
   - Compliance headers

6. **ContentAnalyzer** (Content Intelligence)
   - Spam word detection
   - Image-to-text ratio analysis
   - Link quality checking
   - HTML complexity scoring
   - Alt text validation

7. **ProviderDetector** (Provider Detection)
   - Detects Gmail, Outlook, Yahoo, etc.
   - Provider-specific preferences
   - Reputation thresholds

8. **OptimizedEmail** (Result Object)
   - Contains optimized email and metadata
   - User-friendly reporting
   - Content analysis results

## Usage

### Basic Usage

```php
use App\Services\EmailOptimization\EmailOptimizationService;
use App\Services\EmailOptimization\OptimizationContext;

$optimizer = app(EmailOptimizationService::class);

// Create context
$context = $optimizer->createContextForCampaign(
    tenant: $tenant,
    campaign: $campaign,
    contact: $contact,
    subject: $subject,
    htmlBody: $htmlBody,
    textBody: $textBody,
);

// Optimize email
$optimized = $optimizer->optimize($email, $context);

if ($optimized->isSuccess()) {
    // Use optimized email
    $email = $optimized->email;
    
    // Log or display results
    $report = $optimized->getUserReport();
    $summary = $optimized->getSummary();
} else {
    // Handle failure based on user preference
    // Option A: Block send
    // Option B: Send unoptimized (degrade gracefully)
    $email = $optimized->email; // Original unoptimized email
}
```

### Integration with CampaignEmail

The system integrates seamlessly with existing mailables:

```php
// In CampaignEmail::content()
$optimizer = app(EmailOptimizationService::class);

$context = $optimizer->createContextForCampaign(
    tenant: $this->tenant,
    campaign: $this->campaign,
    contact: $this->contact,
    subject: $this->subject,
    htmlBody: $this->htmlBody,
    textBody: $this->textBody,
);

$optimized = $optimizer->optimize($email, $context);

// Use optimized email or handle failure
```

## Optimization Tiers

### Fast Tier (<50ms)
- Essential MIME fixes
- Basic header optimization
- Suitable for: Free plan, high-volume sends

### Balanced Tier (100-300ms)
- Smart MIME optimization
- Content analysis
- Provider detection
- Suitable for: Starter, Growth plans

### Deep Tier (500ms-2s)
- Comprehensive analysis
- ML-based predictions
- A/B testing support
- Suitable for: Scale, Enterprise plans

## Provider-Specific Optimizations

### Gmail
- Requires List-Unsubscribe headers
- Very strict reputation threshold (0.95)
- Prefers HTML with plain text alternative

### Outlook
- Moderate reputation threshold (0.85)
- Supports 8-bit encoding
- Prefers HTML

### Yahoo
- Strict reputation threshold (0.90)
- Requires quoted-printable encoding
- Prefers multipart/alternative

## Compliance

The system automatically applies appropriate compliance rules based on recipient location:

- **US**: CAN-SPAM, FCC
- **Canada**: CASL
- **EU/UK**: GDPR
- **Australia**: Spam Act

## Monitoring

### Logging

The system logs optimization events at different levels:

- **Debug**: Optimization start/finish, tier, provider
- **Info**: Content issues detected
- **Warning**: Processing time exceeded budget
- **Error**: Optimization failures

### Metrics

Integrate with your monitoring system:

```php
$stats = $optimizer->getStatistics();

// Report to your metrics system
metrics()->increment('email_optimization.total');
metrics()->timing('email_optimization.processing_time', $optimized->processingTimeMs);
```

## Testing

Run the test suite:

```bash
php artisan test --filter=EmailOptimization
```

## Performance

### Optimization Time Budgets

| Tier | Max Time | Use Case |
|------|----------|----------|
| Fast | 50ms | High-volume sends |
| Balanced | 300ms | Standard sends |
| Deep | 2000ms | Premium analysis |

### Caching

The system uses caching for:
- Provider detection results
- Content analysis (for repeated sends)
- Reputation scores

## Configuration

### Disabling Optimization

Users can disable optimization at two levels:

1. **Campaign level**: Set `metadata.optimization_disabled = true`
2. **Tenant level**: Set `settings.email_optimization_enabled = false`

### Fallback Strategy

When optimization fails, users can choose:
- **Block**: Prevent send, require manual review
- **Degrade**: Send unoptimized but logged
- **Retry**: Attempt optimization multiple times

## Future Enhancements

### Phase 2: Intelligence
- Adaptive relay selection based on recipient provider
- Real-time reputation tracking per relay
- Automated warm-up scheduling

### Phase 3: Advanced
- BIMI support (Brand Indicators)
- TLS reporting integration
- ML-based deliverability prediction

### Phase 4: Enterprise
- Custom optimization rules per workspace
- White-label optimization reports
- API for programmatic optimization control

## Best Practices

1. **Always provide plain text alternative** - Improves deliverability significantly
2. **Keep image-to-text ratio below 60%** - Spam filters penalize image-heavy emails
3. **Use List-Unsubscribe headers** - Required by Gmail and Yahoo
4. **Monitor content scores** - Low scores indicate deliverability issues
5. **Test with different providers** - Each has unique requirements

## Support

For issues or questions:
1. Check logs: `storage/logs/laravel.log`
2. Review optimization reports in campaign details
3. Test with different providers
4. Consult deliverability documentation

## License

Proprietary - EliteSender Platform