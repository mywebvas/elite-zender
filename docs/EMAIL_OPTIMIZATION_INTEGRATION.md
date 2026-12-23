# Email Optimization Integration Guide

## Overview

The email optimization system is complete and ready for integration into the campaign sending pipeline. This guide explains how to enable it gradually and safely.

## Current Status

✅ **Built & Tested:**
- Email optimization system (30 tests passing)
- OptimizedCampaignSender integration service (5 tests passing)
- All existing tests still pass (no regressions)

⚠️ **Not Yet Enabled:**
- Integration service is ready but not forced into sending pipeline
- This allows safe gradual rollout

## How to Enable Integration

### Option 1: Feature Flag (Recommended)

Add to `config/features.php`:

```php
return [
    'email_optimization' => env('EMAIL_OPTIMIZATION_ENABLED', false),
];
```

Then modify `SendCampaignChunkJob::deliver()`:

```php
private function deliver(...): bool {
    // Check feature flag
    if (config('features.email_optimization')) {
        $optimizedSender = app(\App\Services\EmailOptimization\OptimizedCampaignSender::class);
        
        $result = $optimizedSender->send(
            campaign: $this->campaign,
            contact: $contact,
            smtp: $smtp,
            mailerKey: $mailerKey,
        );
        
        return $result['success'];
    }
    
    // Fall through to original implementation
    // ... existing code ...
}
```

**Benefits:**
- Global control via environment variable
- Easy to enable/disable
- Can be toggled per environment (staging vs production)

### Option 2: Tenant Setting

Check tenant setting before using optimized sender:

```php
$useOptimization = $campaign->tenant?->setting('email_optimization_enabled') ?? false;

if ($useOptimization) {
    $optimizedSender = app(\App\Services\EmailOptimization\OptimizedCampaignSender::class);
    $result = $optimizedSender->send(...);
    return $result['success'];
}
```

**Benefits:**
- Per-tenant control
- Can enable for beta testers first
- Gradual rollout by workspace

### Option 3: Direct Replacement (After Validation)

Once validated in staging, replace the deliver method entirely:

```php
private function deliver(...): bool {
    $optimizedSender = app(\App\Services\EmailOptimization\OptimizedCampaignSender::class);
    
    $result = $optimizedSender->send(
        campaign: $this->campaign,
        contact: $contact,
        smtp: $smtp,
        mailerKey: $mailerKey,
    );
    
    return $result['success'];
}
```

**Benefits:**
- Simplest implementation
- All emails optimized
- No conditional logic

## Recommended Rollout Strategy

### Phase 1: Staging Validation (1-2 days)

1. Enable feature flag in staging environment
2. Send test campaigns
3. Monitor optimization logs:
   ```bash
   tail -f storage/logs/laravel.log | grep "Optimized campaign email"
   ```
4. Verify deliverability improvements
5. Check for any regressions

### Phase 2: Beta Tenants (3-5 days)

1. Enable for 2-3 beta tenants via tenant setting
2. Monitor their deliverability metrics
3. Collect feedback
4. Compare open rates, bounce rates, spam complaints

### Phase 3: Full Rollout (1 week)

1. Enable feature flag globally
2. Monitor all campaigns
3. Track optimization impact
4. Gather metrics for release notes

### Phase 4: Direct Replacement (After 1 week validation)

1. Replace deliver method entirely
2. Remove feature flag logic
3. Update documentation
4. Announce to all users

## Monitoring

### Optimization Logs

The system logs detailed optimization results:

```php
Log::info('Optimized campaign email sent', [
    'campaign_id' => ...,
    'contact_id' => ...,
    'optimized' => true,
    'processing_time_ms' => 45.2,
    'provider' => 'gmail',
    'tier' => 'balanced',
]);
```

### Content Issues

Content analysis issues are logged:

```php
Log::info('Email content issues detected', [
    'campaign_id' => ...,
    'issues' => ['Found 3 spam trigger words', 'Image ratio too high'],
    'recommendations' => [...],
]);
```

### Metrics to Track

1. **Processing time** — Should be <300ms for balanced tier
2. **Optimization success rate** — Should be >95%
3. **Content scores** — Average should be >0.7
4. **Deliverability** — Open rates, bounce rates, spam complaints
5. **User feedback** — Any issues or complaints

## Troubleshooting

### Optimization Failing

If optimization is failing:

1. Check logs for errors:
   ```bash
   grep "Email optimization failed" storage/logs/laravel.log
   ```

2. Verify dependencies:
   ```bash
   php artisan test --filter=EmailOptimization
   ```

3. Check provider detection:
   ```php
   $provider = ProviderDetector::detect('user@gmail.com');
   // Should return 'gmail'
   ```

### Performance Issues

If optimization is too slow:

1. Check tier assignment:
   ```php
   $tier = $context->optimizationTier();
   // Fast tier should be <50ms
   ```

2. Disable content analysis for high-volume sends:
   ```php
   // Use Fast tier instead of Balanced
   ```

3. Add caching for provider detection

### Fallback Not Working

If fallback to original method isn't working:

1. Verify feature flag is checked correctly
2. Ensure original code is still present
3. Test with optimization disabled

## Testing

### Run Optimization Tests

```bash
php artisan test --filter=EmailOptimization
```

### Run Integration Tests

```bash
php artisan test --filter=OptimizedCampaignSender
```

### Test with Real Campaign

1. Create test campaign
2. Enable optimization
3. Send to test contacts
4. Verify optimization in logs
5. Check deliverability

## Rollback Plan

If issues arise:

1. **Immediate:** Disable feature flag
   ```bash
   # Set EMAIL_OPTIMIZATION_ENABLED=false
   ```

2. **Per-tenant:** Disable tenant setting
   ```php
   $tenant->update(['settings' => ['email_optimization_enabled' => false]]);
   ```

3. **Full rollback:** Revert to previous commit
   ```bash
   git revert <commit-hash>
   ```

## Support

For issues:

1. Check logs first
2. Run test suite
3. Verify configuration
4. Contact development team

---

**Status:** Ready for gradual rollout  
**Risk Level:** Low (fallback to original method)  
**Recommended:** Start with feature flag in staging