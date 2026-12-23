<x-layouts.admin title="Affiliate & Ambassador Network" subtitle="Monitor partner performance, lifetime revenue shares, and credit liabilities.">
    <div x-data="{
        adjustModal: false,
        selectedTenant: null,
        openAdjust(tenant) {
            this.selectedTenant = tenant;
            this.adjustModal = true;
        }
    }" class="space-y-8 pb-16">

        {{-- Top KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-white/[0.08] bg-[#0c0d16] p-5 shadow-xl">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Active Partners</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-white">{{ number_format($metrics['total_referrers']) }}</span>
                    <span class="text-xs text-slate-400">referrers</span>
                </div>
            </div>

            <div class="rounded-2xl border border-white/[0.08] bg-[#0c0d16] p-5 shadow-xl">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Referred Signups / Paid</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-white">{{ number_format($metrics['total_signups']) }}</span>
                    <span class="text-xs text-emerald-400 font-semibold">({{ number_format($metrics['total_conversions']) }} paid)</span>
                </div>
            </div>

            <div class="rounded-2xl border border-white/[0.08] bg-[#0c0d16] p-5 shadow-xl">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Commissions Generated</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-emerald-400">${{ number_format($metrics['total_commission_usd'] / 100, 2) }}</span>
                    @if($metrics['total_commission_ngn'] > 0)
                        <span class="text-xs text-slate-400">/ ₦{{ number_format($metrics['total_commission_ngn'] / 100) }}</span>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-white/[0.08] bg-[#0c0d16] p-5 shadow-xl">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Credit Liability</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-indigo-400">${{ number_format($metrics['total_credit_usd'] / 100, 2) }}</span>
                    @if($metrics['total_credit_ngn'] > 0)
                        <span class="text-xs text-slate-400">/ ₦{{ number_format($metrics['total_credit_ngn'] / 100) }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Table Section --}}
        <div class="rounded-2xl border border-white/[0.08] bg-[#0a0a12]/90 shadow-2xl backdrop-blur-xl overflow-hidden">
            <div class="p-6 border-b border-white/[0.08] flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-white">Partner Directory</h2>
                    <p class="text-xs text-slate-400">All registered workspace ambassador identifiers and accumulated credit balances.</p>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <form method="GET" action="{{ route('admin.affiliates.index') }}" class="relative flex-1 sm:w-64">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or code..."
                               class="w-full rounded-xl border border-white/10 bg-white/[0.04] px-3.5 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-hidden focus:border-indigo-500">
                    </form>
                    <a href="{{ route('admin.settings.index') }}#affiliate"
                       class="rounded-xl border border-white/10 bg-white/5 hover:bg-white/10 px-3 py-1.5 text-xs font-semibold text-slate-300 transition-all shrink-0">
                        Program Settings &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-white/[0.06] bg-white/[0.02] text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Workspace</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Referral Code</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Referrals</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Current Credit</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Bonus Allowances</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04] text-slate-300">
                        @forelse($affiliates as $item)
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-white">{{ $item->name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $item->id }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="rounded-lg border border-indigo-500/20 bg-indigo-500/10 px-2.5 py-1 font-mono font-bold text-indigo-400">
                                        {{ $item->referral_code ?? 'None' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold text-white">{{ $item->referrals_count }}</span>
                                    <span class="text-slate-500">signups</span>
                                </td>
                                <td class="px-6 py-4 font-mono font-semibold text-emerald-400">
                                    ${{ number_format(($item->invoice_credit_usd ?? 0) / 100, 2) }}
                                    @if(($item->invoice_credit_ngn ?? 0) > 0)
                                        <span class="text-slate-400"> / ₦{{ number_format(($item->invoice_credit_ngn ?? 0) / 100) }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 space-y-0.5">
                                    <div><span class="text-slate-400">Sends:</span> +{{ number_format($item->bonus_emails_per_month ?? 0) }}/mo</div>
                                    <div><span class="text-slate-400">AI:</span> +{{ number_format($item->bonus_ai_checks ?? 0) }} checks</div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button type="button" @click="openAdjust({{ Js::from([
                                        'id' => $item->id,
                                        'name' => $item->name,
                                        'credit_usd' => number_format(($item->invoice_credit_usd ?? 0) / 100, 2),
                                        'credit_ngn' => number_format(($item->invoice_credit_ngn ?? 0) / 100, 2),
                                        'bonus_emails' => $item->bonus_emails_per_month ?? 0,
                                        'bonus_ai' => $item->bonus_ai_checks ?? 0,
                                    ]) }})"
                                            class="rounded-lg border border-white/10 bg-white/5 hover:bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-slate-200 transition-all">
                                        Adjust Balance
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    No affiliate workspaces found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-white/[0.06]">
                    {{ $affiliates->links() }}
                </div>
            </div>
        </div>

        {{-- Adjustment Modal --}}
        <div x-show="adjustModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/80 backdrop-blur-xs" @click="adjustModal = false"></div>

            <div class="relative w-full max-w-md rounded-2xl border border-white/10 bg-[#0c0d16] p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <h3 class="text-sm font-bold text-white">Adjust Partner Allowance: <span class="text-indigo-400" x-text="selectedTenant?.name"></span></h3>
                    <button type="button" @click="adjustModal = false" class="text-slate-400 hover:text-white">&times;</button>
                </div>

                <form method="POST" :action="'/admin/affiliates/' + selectedTenant?.id + '/adjust'" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Credit Adjustment (USD, e.g. +25.00 or -10.00)</label>
                        <input type="number" step="0.01" name="credit_usd" placeholder="0.00"
                               class="w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Credit Adjustment (NGN, e.g. +25000 or -5000)</label>
                        <input type="number" step="1" name="credit_ngn" placeholder="0"
                               class="w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Bonus Monthly Sends (e.g. +1000 or -500)</label>
                        <input type="number" step="100" name="bonus_emails" placeholder="0"
                               class="w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Bonus AI Checks (e.g. +10 or -5)</label>
                        <input type="number" step="1" name="bonus_ai" placeholder="0"
                               class="w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Audit Log Reason <span class="text-rose-400">*</span></label>
                        <input type="text" name="reason" required placeholder="e.g. Promotional partner bonus"
                               class="w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-white">
                    </div>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="adjustModal = false"
                                class="rounded-xl border border-white/10 px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">
                            Cancel
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-xs font-semibold text-white">
                            Apply Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts.admin>
