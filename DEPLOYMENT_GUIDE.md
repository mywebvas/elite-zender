# Deployment Guide — Phase 2-3 Integration

## Overview

This guide covers deploying the Phase 2-3 features (Adaptive Relay Selection, Real-Time Reputation Tracking, TLS Reporting) with full integration into the campaign sending pipeline.

---

## Pre-Deployment Checklist

- ✅ All tests passing (20 Phase 2-3 tests + 30 email optimization tests + existing)
- ✅ Feature flags configured (all enabled by default)
- ✅ Dashboard accessible at `/admin/reputation`
- ✅ Documentation complete
- ✅ `.env.example` updated with new feature flags

---

## Deployment Steps

### 1. Pull Latest Code

```bash
git pull origin main
```

### 2. Update Environment Variables

Add to your `.env` file (or verify existing):

```env
# Email Optimization & Phase 2-3 Features
# All enabled by default, set to 'false' to disable

EMAIL_OPTIMIZATION_ENABLED=true
ADAPTIVE_RELAY_SELECTION=true
REPUTATION_TRACKING=true
TLS_REPORTING=true
```

**Note:** All features are enabled by default. Set to `false` to disable individually.

### 3. Clear Caches

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### 4. Run Migrations (if any)

```bash
php artisan migrate --force
```

**Note:** No new migrations required for Phase 2-3 features.

### 5. Rebuild Caches

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Restart Queue Workers

```bash
# If using Supervisor
sudo supervisorctl restart elitesender-worker:*

# Or restart manually
php artisan queue:restart
```

### 7. Verify Deployment

```bash
# Check feature flags
php artisan tinker
>>> config('features.email_optimization')
>>> config('features.adaptive_relay_selection')
>>> config('features.reputation_tracking')
>>> config('features.tls_reporting')

# Should all return: true
```

### 8. Test Dashboard

Navigate to: `/admin/reputation`

Verify:
- Dashboard loads without errors
- Relay metrics display correctly
- Actions work (reset metrics, clear TLS)

---

## Post-Deployment Verification

### 1. Monitor Logs

```bash
tail -f storage/logs/laravel.log | grep "Optimized campaign email sent"
```

Expected log entry:
```json
{
  "campaign_id": "...",
  "contact_id": "...",
  "optimized": true,
  "processing_time_ms": 45.2,
  "provider": "gmail",
  "tier": "balanced",
  "relay_id": "...",
  "adaptive_relay_selection": true,
  "reputation_tracking": true
}
```

### 2. Check Reputation Tracking

```bash
tail -f storage/logs/laravel.log | grep "ReputationTracker"
```

### 3. Verify TLS Reporting

```bash
tail -f storage/logs/laravel.log | grep "TlsReportingService"
```

### 4. Test Campaign Sending

1. Create a test campaign
2. Send to a small test list
3. Verify emails are optimized
4. Check reputation tracking in logs
5. Verify dashboard shows updated metrics

---

## Rollback Plan

If issues arise:

### Option 1: Disable Individual Features

```env
# Disable specific features
EMAIL_OPTIMIZATION_ENABLED=false
ADAPTIVE_RELAY_SELECTION=false
REPUTATION_TRACKING=false
TLS_REPORTING=false
```

Then clear caches:
```bash
php artisan config:clear
php artisan config:cache
```

### Option 2: Full Rollback

```bash
git revert <commit-hash>
git push origin main
```

Then redeploy.

---

## Monitoring

### Dashboard

Access: `/admin/reputation`

Monitor:
- Reputation scores per relay
- Bounce rates, complaint rates, open rates
- TLS failures
- Alerts for declining reputation

### Logs

Key log entries:
- `Optimized campaign email sent` — Email optimization working
- `ReputationTracker: tracked campaign results` — Reputation tracking working
- `TlsReportingService: processed failure report` — TLS reporting working

### Alerts

Automatic alerts when:
- Reputation score drops below 70 (warning)
- Reputation score drops below 60 (critical, auto-pause)
- TLS failures exceed 10 in 24 hours

---

## Performance Considerations

### Expected Impact

- **Processing time:** +5-10ms per email (optimization + tracking)
- **Database queries:** Minimal (cached)
- **Memory:** Negligible increase

### Optimization

All services use caching:
- Reputation scores: 1 hour TTL
- Reputation metrics: 24 hour TTL
- TLS reports: 24 hour TTL

---

## Troubleshooting

### Features Not Working

1. **Check feature flags:**
   ```bash
   php artisan tinker
   >>> config('features.email_optimization')
   ```

2. **Check logs:**
   ```bash
   tail -f storage/logs/laravel.log | grep -i "optimization\|reputation\|tls"
   ```

3. **Run tests:**
   ```bash
   php artisan test --filter="EmailOptimization|AdaptiveRelaySelector|ReputationTracker|TlsReportingService"
   ```

### Dashboard Not Loading

1. **Check routes:**
   ```bash
   php artisan route:list | grep reputation
   ```

2. **Check controller:**
   ```bash
   php artisan tinker
   >>> app(\App\Http\Controllers\Admin\ReputationDashboardController::class)
   ```

3. **Check permissions:**
   - Ensure user has admin access
   - Verify tenant_id is set

### Reputation Not Tracking

1. **Check feature flag:**
   ```bash
   php artisan tinker
   >>> config('features.reputation_tracking')
   ```

2. **Check service:**
   ```bash
   php artisan tinker
   >>> app(\App\Services\EmailOptimization\ReputationTracker::class)
   ```

3. **Verify campaign events exist:**
   - Reputation tracking requires campaign events
   - Check `campaign_events` table

---

## Support

For issues:
1. Check logs: `storage/logs/laravel.log`
2. Run tests: `php artisan test`
3. Review documentation: `docs/PHASE_2-3_FEATURES.md`
4. Contact development team

---

## Success Criteria

- ✅ All features enabled and working
- ✅ Dashboard accessible and functional
- ✅ Campaign emails being optimized
- ✅ Reputation tracking active
- ✅ TLS reporting monitoring
- ✅ No errors in logs
- ✅ Tests passing

---

**Status:** Ready for deployment  
**Risk Level:** Low (all features can be disabled individually)  
**Recommended:** Deploy during low-traffic period, monitor closely for 24 hours

---

**Deployment Guide Complete!** 🚀