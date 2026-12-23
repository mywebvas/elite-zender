# Browser Testing Guide

## Server Status

✅ **Dev server running:** http://localhost:8085

## What to Test

### 1. November Batch Features

#### AI Deliverability Copilot
- Navigate to: `/campaigns/create`
- Create a new campaign
- Click "AI Optimize" button
- Test spam analysis in preview
- Check admin settings: `/admin/settings` → AI section

#### Ambassador/Referral System
- Navigate to: `/ambassador` (after login)
- Check referral code generation
- Test referral link: `/r/{code}`
- View referral stats and rewards

#### Billing Enhancements
- Navigate to: `/billing`
- Test annual vs monthly toggle
- Check in-flight downgrade warnings
- Test add-on purchases (AI, BYOK)

#### Campaign Features
- Navigate to: `/campaigns`
- Test pause/resume functionality
- Test email templates
- Check scheduled campaign dispatch

#### Infrastructure
- Navigate to: `/settings`
- Test webhook endpoint creation
- Test API token generation
- Test lead capture forms
- Test DNS diagnostics

### 2. Email Optimization (Once Enabled)

**To Enable:**
1. Add to `.env`: `EMAIL_OPTIMIZATION_ENABLED=true`
2. Clear cache: `php artisan config:clear`
3. Send a test campaign
4. Check logs: `tail -f storage/logs/laravel.log | grep "Optimized campaign"`

**What to Verify:**
- Emails are being optimized
- Optimization logs show provider detection
- Content analysis is working
- Processing time is reasonable (<300ms for balanced tier)

### 3. UI/UX Review

**Pages to Check:**
- Dashboard: `/dashboard`
- Campaigns: `/campaigns`, `/campaigns/create`, `/campaigns/{id}`
- Contacts: `/contacts`
- Automations: `/automations`
- SMTP: `/smtp`
- Billing: `/billing`
- Settings: `/settings`
- Profile: `/profile`
- Ambassador: `/ambassador`

**Admin Panel:**
- `/admin` — Dashboard
- `/admin/affiliates` — Affiliate management
- `/admin/plans` — Plan management
- `/admin/settings` — Platform settings

### 4. Security & Compliance

**Check:**
- Security headers present (CSP, X-Frame-Options, etc.)
- CSRF protection working
- Tenant isolation maintained
- Authorization checks in place

## Testing Checklist

- [ ] Server starts successfully
- [ ] Can login/register
- [ ] Dashboard loads
- [ ] Can create campaign
- [ ] AI optimization works (if enabled)
- [ ] Ambassador page loads
- [ ] Billing page loads
- [ ] Settings page loads
- [ ] Admin panel accessible (if admin)
- [ ] Email optimization logs appear (if enabled)
- [ ] No console errors
- [ ] No PHP errors in logs

## Known Issues

None currently reported.

## Feedback

Please report any issues found during testing:
1. Note the page/feature
2. Describe the issue
3. Include screenshots if possible
4. Check browser console for errors
5. Check server logs for errors

---

**Server:** http://localhost:8085  
**Status:** Ready for testing  
**All systems:** Go! 🚀