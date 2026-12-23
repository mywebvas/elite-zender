<x-layouts.app header="Elite Ambassador & Rewards">
    <div x-data="{
        copied: false,
        activeTab: 'referrals',
        copyLink(url) {
            navigator.clipboard.writeText(url).then(() => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            });
        }
    }" class="space-y-8 max-w-7xl mx-auto pb-16">

        {{-- Hero / Ambassador Status Banner --}}
        <div class="relative overflow-hidden rounded-3xl border border-white/[0.08] bg-gradient-to-br from-slate-900/90 via-[#0a0a14] to-slate-950 p-6 sm:p-10 shadow-2xl backdrop-blur-xl">
            <div class="absolute -top-32 -right-32 h-80 w-80 rounded-full bg-gradient-to-br from-indigo-500/20 via-purple-500/15 to-transparent blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-32 -left-32 h-80 w-80 rounded-full bg-gradient-to-tr from-emerald-500/15 via-teal-500/10 to-transparent blur-3xl pointer-events-none"></div>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <div class="inline-flex items-center gap-2 rounded-full border border-indigo-500/30 bg-indigo-500/10 px-3 py-1 text-xs font-semibold text-indigo-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Partner & Ambassador Program
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white leading-tight">
                        Earn <span class="bg-gradient-to-r from-indigo-400 via-purple-300 to-pink-400 bg-clip-text text-transparent">{{ $programConfig['commission_rate'] }}% Recurring Revenue</span> & Unlimited Free Capacity
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 max-w-2xl leading-relaxed">
                        Introduce fellow senders, agencies, and businesses to high-deliverability infrastructure. Earn automatic subscription invoice credits, monthly send expansions, and unlocked AI deliverability tokens.
                    </p>

                    {{-- Referral Link Input & Quick Share --}}
                    <div class="pt-2 space-y-3">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Your Unique Ambassador Link (60-day attribution)</label>
                        <div class="flex flex-col sm:flex-row items-stretch gap-2.5 max-w-xl">
                            <div class="relative flex-1">
                                <input type="text" readonly value="{{ $stats['referral_url'] }}"
                                       class="w-full rounded-xl border border-white/10 bg-black/40 px-4 py-3 text-sm font-mono text-indigo-300 focus:outline-hidden select-all shadow-inner">
                            </div>
                            <button type="button" @click="copyLink('{{ $stats['referral_url'] }}')"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 active:scale-[0.985] transition-all shrink-0">
                                <svg x-show="!copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                </svg>
                                <svg x-show="copied" x-cloak class="h-4 w-4 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="copied ? 'Link Copied!' : 'Copy Link'"></span>
                            </button>
                        </div>

                        {{-- Social Share Shortcuts --}}
                        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-slate-400">
                            <span class="font-medium text-slate-500">Quick share:</span>
                            <a href="https://twitter.com/intent/tweet?text={{ urlencode('I use EliteSender for high-deliverability email marketing with custom SMTP pools. Check it out: ') }}&url={{ urlencode($stats['referral_url']) }}"
                               target="_blank" rel="noopener noreferrer"
                               class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 font-medium text-slate-300 hover:bg-white/10 hover:text-white transition-all">
                                𝕏 / Twitter
                            </a>
                            <a href="https://api.whatsapp.com/send?text={{ urlencode('Check out EliteSender for clean inbox email campaigns: ' . $stats['referral_url']) }}"
                               target="_blank" rel="noopener noreferrer"
                               class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 font-medium text-slate-300 hover:bg-white/10 hover:text-emerald-400 transition-all">
                                WhatsApp
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($stats['referral_url']) }}"
                               target="_blank" rel="noopener noreferrer"
                               class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 font-medium text-slate-300 hover:bg-white/10 hover:text-indigo-400 transition-all">
                                LinkedIn
                            </a>
                            <a href="mailto:?subject={{ urlencode('Recommended: EliteSender Email Infrastructure') }}&body={{ urlencode('Hey,\n\nI recommend checking out EliteSender for email marketing and campaigns through custom SMTP pools:\n' . $stats['referral_url']) }}"
                               class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 font-medium text-slate-300 hover:bg-white/10 hover:text-purple-300 transition-all">
                                Email
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Unit Economics / Wallet Overview Card --}}
                <div class="lg:col-span-5">
                    <div class="rounded-2xl border border-white/10 bg-slate-900/80 p-6 space-y-5 shadow-inner">
                        <div class="flex items-center justify-between border-b border-white/5 pb-4">
                            <div>
                                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Available Subscription Credit</span>
                                <div class="mt-1 flex items-baseline gap-2">
                                    <span class="text-3xl font-extrabold text-emerald-400 tracking-tight">
                                        ${{ number_format(($tenant->invoice_credit_usd ?? 0) / 100, 2) }}
                                    </span>
                                    @if(($tenant->invoice_credit_ngn ?? 0) > 0)
                                        <span class="text-sm font-semibold text-slate-400">
                                            / ₦{{ number_format(($tenant->invoice_credit_ngn ?? 0) / 100) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-3 py-1 text-xs font-mono font-bold text-emerald-400">
                                Auto-Applied
                            </span>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between text-slate-300">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    Bonus Monthly Send Quota:
                                </span>
                                <span class="font-mono font-bold text-white">+{{ number_format($tenant->bonus_emails_per_month ?? 0) }} /mo</span>
                            </div>
                            <div class="flex items-center justify-between text-slate-300">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    Bonus AI Deliverability Audits:
                                </span>
                                <span class="font-mono font-bold text-white">+{{ number_format($tenant->bonus_ai_checks ?? 0) }} Checks</span>
                            </div>
                            <div class="flex items-center justify-between text-slate-300">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    Active Paying Referrals:
                                </span>
                                <span class="font-mono font-bold text-emerald-400">{{ $stats['paying_referrals'] }} ({{ $stats['total_referrals'] }} total)</span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-white/5 bg-black/30 p-3 text-[11px] text-slate-400 leading-relaxed">
                            💡 <span class="text-slate-300 font-medium">Automatic Offset:</span> Your available credits are automatically subtracted from future renewal invoices. When your balance reaches ${{ $programConfig['min_payout_usd'] }} or ₦{{ number_format($programConfig['min_payout_ngn']) }}, you can also request a direct bank or card payout via support.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Gamification & Milestone Pathway --}}
        <div class="space-y-4">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Reputation & Capacity Milestones</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Complete deliverability best practices and viral growth tasks to unlock permanent allowances.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($milestones as $m)
                    <div @class([
                        'relative rounded-2xl border p-5 flex flex-col justify-between transition-all backdrop-blur-md',
                        'border-emerald-500/30 bg-emerald-500/[0.04] dark:bg-emerald-500/[0.03]' => $m['completed'],
                        'border-slate-200 dark:border-white/[0.08] bg-white dark:bg-[#0c0d16]' => ! $m['completed'],
                    ])>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                                    'border border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $m['completed'],
                                    'border border-slate-200 dark:border-white/10 bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-400' => ! $m['completed'],
                                ])>
                                    @if($m['completed'])
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        UNLOCKED
                                    @else
                                        IN PROGRESS
                                    @endif
                                </span>

                                <span class="text-[11px] font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ $m['reward'] }}
                                </span>
                            </div>

                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $m['title'] }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $m['description'] }}</p>
                        </div>

                        <div class="pt-4 mt-3 border-t border-slate-100 dark:border-white/5 flex items-center justify-between">
                            @if($m['completed'])
                                <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Earned & Credited</span>
                            @else
                                <a href="{{ $m['action_url'] ?? '#' }}"
                                   class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 inline-flex items-center gap-1">
                                    {{ $m['action_label'] ?? 'Start' }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Referrals & Earnings Ledger --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/[0.08] bg-white dark:bg-[#0c0d16] shadow-xl overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-white/[0.08] px-6 py-4">
                <div class="flex items-center gap-4">
                    <button type="button" @click="activeTab = 'referrals'"
                            :class="activeTab === 'referrals' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 font-bold' : 'text-slate-500 dark:text-slate-400 font-medium hover:text-slate-800 dark:hover:text-white'"
                            class="pb-2 text-sm transition-all">
                        Referred Workspaces ({{ $referrals->total() }})
                    </button>
                    <button type="button" @click="activeTab = 'rewards'"
                            :class="activeTab === 'rewards' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 font-bold' : 'text-slate-500 dark:text-slate-400 font-medium hover:text-slate-800 dark:hover:text-white'"
                            class="pb-2 text-sm transition-all">
                        Reward & Milestone Ledger ({{ $rewards->total() }})
                    </button>
                </div>
            </div>

            {{-- Tab 1: Referrals Table --}}
            <div x-show="activeTab === 'referrals'" class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02] text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Referred Workspace</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Signup Date</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider text-right">Commission Earned</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04] text-slate-700 dark:text-slate-300">
                        @forelse($referrals as $ref)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">
                                    {{ $ref->referredTenant?->name ?? 'Workspace #' . substr($ref->referred_tenant_id, 0, 8) }}
                                </td>
                                <td class="px-6 py-4 text-slate-500 font-mono">
                                    {{ $ref->created_at->toFormattedDateString() }}
                                </td>
                                <td class="px-6 py-4">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                                        'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' => $ref->status === 'converted',
                                        'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' => $ref->status === 'signed_up',
                                        'bg-slate-500/10 text-slate-400' => $ref->status === 'churned',
                                    ])>
                                        {{ $ref->status === 'converted' ? 'Active Paid' : 'Signed Up' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold text-slate-900 dark:text-white">
                                    ${{ number_format($ref->total_commission_usd / 100, 2) }}
                                    @if($ref->total_commission_ngn > 0)
                                        <span class="text-slate-400 font-normal"> / ₦{{ number_format($ref->total_commission_ngn / 100) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <p class="font-medium">No referrals tracked yet.</p>
                                    <p class="mt-1 text-xs text-slate-500">Share your ambassador link above to start generating lifetime commissions!</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-slate-200 dark:border-white/[0.06]">
                    {{ $referrals->links() }}
                </div>
            </div>

            {{-- Tab 2: Rewards Ledger Table --}}
            <div x-show="activeTab === 'rewards'" x-cloak class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02] text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Reward Type</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider">Detail / Reason</th>
                            <th class="px-6 py-3 font-semibold uppercase tracking-wider text-right">Value Credited</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04] text-slate-700 dark:text-slate-300">
                        @forelse($rewards as $reward)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4 text-slate-500 font-mono">
                                    {{ $reward->created_at->toFormattedDateString() }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-mono font-bold uppercase bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                                        {{ str_replace('_', ' ', $reward->type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">
                                    {{ match($reward->reason) {
                                        'payment_commission' => '20% Recurring Payment Commission',
                                        'first_relay_dns_verified' => 'Relay Verification Milestone',
                                        'first_campaign_completed' => 'First Campaign Delivery Milestone',
                                        'referred_signup' => 'Referred Customer Signup Bonus',
                                        default => $reward->reason ?? 'Platform Reward',
                                    } }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold text-emerald-500">
                                    @if($reward->type === 'commission' || $reward->type === 'credit')
                                        {{ $reward->currency === 'USD' ? '$' : '₦' }}{{ number_format($reward->amount / 100, 2) }}
                                    @elseif($reward->type === 'bonus_sends')
                                        +{{ number_format($reward->amount) }} Sends/mo
                                    @elseif($reward->type === 'bonus_ai_checks')
                                        +{{ number_format($reward->amount) }} AI Scans
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <p class="font-medium">No rewards credited yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-slate-200 dark:border-white/[0.06]">
                    {{ $rewards->links() }}
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>
