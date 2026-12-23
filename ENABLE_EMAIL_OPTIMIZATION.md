# How to Enable Email Optimization

## Quick Start

To enable the email optimization system, add this line to your `.env` file:

```env
EMAIL_OPTIMIZATION_ENABLED=true
```

Then clear the config cache:

```bash
php artisan config:clear
```

## What It Does

When enabled, all campaign emails will be optimized for:
- **Inbox placement** — Better chances of landing in primary inbox
- **Provider-specific optimization** — Gmail, Outlook, Yahoo, etc.
- **Content analysis** — Spam words, image ratio, link quality
- **Compliance** — CAN-SPAM, GDPR, CASL based on recipient region
- **Performance** — Tiered optimization (Fast/Balanced/Deep) based on plan

## Monitoring

Once enabled, monitor optimization in logs:

```bash
tail -f storage/logs/laravel.log | grep "Optimized campaign email"
```

You'll see logs like:

```
[2026-12-23 10:30:15] local.INFO: Optimized campaign email sent {
  "campaign_id": "abc123",
  "contact_id": "def456",
  "optimized": true,
  "processing_time_ms": 45.2,
  "provider": "gmail",
  "tier": "balanced"
}
```

## Disabling

To disable, set to `false` or remove the line:

```env
EMAIL_OPTIMIZATION_ENABLED=false
```

## Rollout Strategy

### Phase 1: Testing (Local/Staging)
```env
EMAIL_OPTIMIZATION_ENABLED=true
```
Test with a few campaigns, monitor logs, verify deliverability.

### Phase 2: Beta (Select Tenants)
Enable for 2-3 beta tenants first, monitor their metrics.

### Phase 3: Full Rollout
Enable globally after validation.

## Troubleshooting

### Optimization Not Working

1. Check feature flag is enabled:
   ```bash
   php artisan tinker
   >>> config('features.email_optimization')
   // Should return: true
   ```

2. Check logs for errors:
   ```bash
   grep "Email optimization failed" storage/logs/laravel.log
   ```

3. Run tests:
   ```bash
   php artisan test --filter=EmailOptimization
   ```

### Performance Issues

If optimization is too slow, check the tier:
- **Fast tier** (<50ms) — For high-volume sends
- **Balanced tier** (100-300ms) — Standard optimization
- **Deep tier** (500ms-2s) — Comprehensive analysis

The tier is automatically selected based on the tenant's plan.

## Support

For issues:
1. Check `docs/EMAIL_OPTIMIZATION_INTEGRATION.md`
2. Run test suite
3. Contact development team

---

**Status:** Ready to enable  
**Risk Level:** Low (fallback to original method)  
**Recommended:** Test in staging first