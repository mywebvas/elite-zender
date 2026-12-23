<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateReferral;
use App\Models\AffiliateReward;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AffiliateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Tenant::query()
            ->withCount('referrals')
            ->orderByDesc('referrals_count')
            ->orderByDesc('invoice_credit_usd');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('referral_code', 'like', "%{$search}%");
            });
        }

        $affiliates = $query->paginate(20)->withQueryString();

        $metrics = [
            'total_referrers' => Tenant::has('referrals')->count(),
            'total_signups' => AffiliateReferral::count(),
            'total_conversions' => AffiliateReferral::where('status', AffiliateReferral::STATUS_SUBSCRIBED_PAID)->count(),
            'total_commission_usd' => (int) AffiliateReferral::sum('total_commission_usd'),
            'total_commission_ngn' => (int) AffiliateReferral::sum('total_commission_ngn'),
            'total_credit_usd' => (int) Tenant::sum('invoice_credit_usd'),
            'total_credit_ngn' => (int) Tenant::sum('invoice_credit_ngn'),
        ];

        return view('admin.affiliates.index', [
            'affiliates' => $affiliates,
            'metrics' => $metrics,
        ]);
    }

    public function adjust(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'credit_usd' => ['nullable', 'numeric', 'min:-10000', 'max:10000'],
            'credit_ngn' => ['nullable', 'numeric', 'min:-10000000', 'max:10000000'],
            'bonus_emails' => ['nullable', 'integer', 'min:-1000000', 'max:1000000'],
            'bonus_ai' => ['nullable', 'integer', 'min:-500', 'max:500'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if (! empty($validated['credit_usd'])) {
            $minorUsd = (int) round(((float) $validated['credit_usd']) * 100);
            $newVal = max(0, ((int) $tenant->invoice_credit_usd) + $minorUsd);
            $tenant->invoice_credit_usd = $newVal;

            AffiliateReward::create([
                'tenant_id' => $tenant->getKey(),
                'type' => 'credit',
                'currency' => 'USD',
                'amount' => abs($minorUsd),
                'status' => 'settled',
                'reason' => 'admin_adjustment: '.$validated['reason'],
            ]);
        }

        if (! empty($validated['credit_ngn'])) {
            $minorNgn = (int) round(((float) $validated['credit_ngn']) * 100);
            $newVal = max(0, ((int) $tenant->invoice_credit_ngn) + $minorNgn);
            $tenant->invoice_credit_ngn = $newVal;

            AffiliateReward::create([
                'tenant_id' => $tenant->getKey(),
                'type' => 'credit',
                'currency' => 'NGN',
                'amount' => abs($minorNgn),
                'status' => 'settled',
                'reason' => 'admin_adjustment: '.$validated['reason'],
            ]);
        }

        if (! empty($validated['bonus_emails'])) {
            $tenant->bonus_emails_per_month = max(0, ((int) $tenant->bonus_emails_per_month) + (int) $validated['bonus_emails']);
        }

        if (! empty($validated['bonus_ai'])) {
            $tenant->bonus_ai_checks = max(0, ((int) $tenant->bonus_ai_checks) + (int) $validated['bonus_ai']);
        }

        $tenant->save();

        return redirect()->back()->with('success', 'Affiliate balances and allowances updated.');
    }
}
