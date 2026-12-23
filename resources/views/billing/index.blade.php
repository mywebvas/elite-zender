<x-layouts.app header="Plan & billing">

    @php
        $current = $subscription?->plan;
        $pending = $subscription?->pendingPlan;

        $statusTone = [
            'trialing' => ['Trial', 'sky'],
            'active' => ['Active', 'emerald'],
            'past_due' => ['Payment due', 'amber'],
            'canceled' => ['Cancelled', 'slate'],
            'expired' => ['Lapsed', 'rose'],
        ][$subscription?->status ?? 'canceled'] ?? ['Cancelled', 'slate'];
    @endphp

    {{-- ───────────────────────── Current plan ───────────────────────── --}}
    <section class="bg-gradient-to-br from-[#0E3E96] via-[#12409A] to-[#0A255E] border border-blue-400/35 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_12px_36px_-8px_rgba(14,62,150,0.5)] rounded-2xl p-6 text-white overflow-hidden mb-6 relative">
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-blue-400/25 blur-2xl"></div>
        <div class="pointer-events-none absolute -left-20 -bottom-20 h-64 w-64 rounded-full bg-cyan-400/20 blur-2xl"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/80">Your plan</p>

                <div class="mt-1.5 flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-bold tracking-tight text-white">
                        {{ $current?->name ?? 'No plan yet' }}
                    </h2>
                    <span class="rounded-full bg-white/20 text-white border border-white/25 px-2.5 py-0.5 text-xs font-semibold">
                        {{ $statusTone[0] }}
                    </span>
                </div>

                <p class="mt-2 max-w-prose text-sm text-blue-100/90 leading-relaxed">
                    @if($subscription?->onTrial())
                        Your trial runs until <span class="font-semibold text-white">{{ $subscription->trial_ends_at->toFormattedDayDateString() }}</span>
                        ({{ $subscription->trial_ends_at->diffForHumans() }}). Nothing is charged until then.
                    @elseif($subscription?->isEnding())
                        You have access to everything until <span class="font-semibold text-white">{{ $subscription->cancel_at?->toFormattedDayDateString() }}</span>.
                        After that you move to the Free plan — your contacts, campaigns and history all stay put.
                    @elseif($subscription?->status === 'expired')
                        Sending is paused until the open invoice is settled. Everything else is exactly where you left it.
                    @elseif($subscription?->current_period_end)
                        Renews <span class="font-semibold text-white">{{ $subscription->current_period_end->toFormattedDayDateString() }}</span>
                        @if($subscription->amount > 0)
                            for <x-money :amount="$subscription->amount" :currency="$subscription->currency" class="font-bold text-white underline decoration-cyan-300 underline-offset-2" />
                        @endif
                        @if($card) · {{ $card->label() }} @endif
                    @else
                        Pick a plan below to get started.
                    @endif
                </p>

                @if($pending)
                    @if($subscription?->hasInFlightHold())
                        <div class="mt-3 rounded-xl border border-amber-400/40 bg-black/30 backdrop-blur-xs p-4">
                            <div class="flex items-start gap-3">
                                <svg class="w-5 h-5 text-amber-300 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <div class="text-sm">
                                    <p class="font-semibold text-amber-200">
                                        Safe Completion Hold Active
                                    </p>
                                    <p class="text-blue-100 mt-1 leading-relaxed">
                                        You requested a switch to <span class="font-bold text-white">{{ $pending->name }}</span>. To protect deliverability and prevent cutting off in-flight jobs, we placed a safe hold.
                                    </p>
                                    @if(! empty($subscription->pending_plan_reasons))
                                        <ul class="mt-2 list-disc list-inside text-xs text-amber-200/90 space-y-1">
                                            @foreach($subscription->pending_plan_reasons as $reason)
                                                <li>{{ $reason }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <p class="text-xs text-blue-200/80 mt-2">
                                        This downgrade will automatically finalize once active workloads finish, or by <span class="font-medium text-white">{{ $subscription->pending_plan_expires_at?->toFormattedDayDateString() }} {{ $subscription->pending_plan_expires_at?->format('H:i') }} ({{ $subscription->pending_plan_expires_at?->diffForHumans() }})</span>.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="mt-2 text-sm font-semibold text-cyan-200">
                            Scheduled: moving to <span class="text-white">{{ $pending->name }}</span> on {{ $subscription->current_period_end?->toFormattedDayDateString() }}.
                        </p>
                    @endif
                @endif
            </div>

            <div class="flex flex-shrink-0 flex-wrap items-center gap-2">
                @if($subscription?->isEnding())
                    <form method="POST" action="{{ route('billing.resume') }}" x-data="{ submitting: false }" @submit="if(submitting){ $event.preventDefault(); return false; } submitting = true">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded-xl bg-white hover:bg-blue-50 text-[#0E3E96] px-4 py-2 text-xs font-bold shadow-lg transition active:scale-[0.985]" :disabled="submitting">
                            <span x-show="!submitting">Keep my plan</span>
                            <span x-show="submitting" x-cloak>Resuming…</span>
                        </button>
                    </form>
                @elseif($pending)
                    <div class="flex flex-wrap items-center gap-2">
                        @if($subscription?->hasInFlightHold())
                            <div x-data="{ forceModalOpen: false }">
                                <button type="button"
                                        @click="forceModalOpen = true"
                                        class="inline-flex items-center rounded-xl bg-rose-500 hover:bg-rose-600 text-white px-3.5 py-2 text-xs font-semibold shadow-xs transition"
                                        title="Switch immediately and bypass safe completion hold">
                                    Force immediate switch
                                </button>

                                <x-modal x-show="forceModalOpen" @close-modal="forceModalOpen = false" title="Bypass Safe Completion Hold?" size="md">
                                    <div class="space-y-4">
                                        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 flex items-start gap-3">
                                            <svg class="w-5 h-5 text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            <div class="text-xs text-rose-200">
                                                <p class="font-bold text-white text-sm">Are you sure you want to bypass protection?</p>
                                                <p class="mt-1 leading-relaxed">
                                                    You currently have in-flight workloads (active campaigns or automations). Bypassing safe protection will apply lower plan quotas immediately, which may interrupt active sends.
                                                </p>
                                            </div>
                                        </div>

                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                            If you keep the safe hold, your downgrade will automatically apply the exact second your ongoing broadcast finishes, without any deliverability interruption.
                                        </p>

                                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200 dark:border-white/10">
                                            <button type="button" @click="forceModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/10 transition">
                                                Keep Safe Hold
                                            </button>
                                            <form method="POST" action="{{ route('billing.force-downgrade') }}" x-data="{ submitting: false }" @submit="submitting = true">
                                                @csrf
                                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-md transition" :disabled="submitting">
                                                    <span x-show="!submitting">Yes, Force Switch Now</span>
                                                    <span x-show="submitting" x-cloak>Switching…</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </x-modal>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('billing.keep-plan') }}" x-data="{ submitting: false }" @submit="if(submitting){ $event.preventDefault(); return false; } submitting = true">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 px-3.5 py-2 text-xs font-semibold shadow-xs transition" :disabled="submitting">
                                <span x-show="!submitting">Cancel scheduled change</span>
                                <span x-show="submitting" x-cloak>Cancelling…</span>
                            </button>
                        </form>
                    </div>
                @elseif($subscription && $current && ! $current->isFree())
                    {{--
                        A bare confirm() dialog asks one question and learns
                        nothing. This asks why — churn you cannot attribute is
                        churn you cannot fix — and offers the two outcomes that
                        are better than losing the customer outright: a smaller
                        plan, or the free tier.
                    --}}
                    <div x-data="{ open: false }">
                        <button type="button" class="text-xs font-medium text-blue-200/80 hover:text-white transition px-2.5 py-1.5 rounded-lg hover:bg-white/10" @click="open = true">Cancel plan</button>

                        <x-modal x-show="open" @close-modal="open = false" title="Before you go">
                            <form method="POST" action="{{ route('billing.cancel') }}" x-data="{ saving: false }" @submit="if(saving){ $event.preventDefault(); return false; } saving = true" class="space-y-5">
                                @csrf

                                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                                    Your plan stays fully active until
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $subscription->current_period_end?->toFormattedDayDateString() ?? 'the end of this period' }}</span>,
                                    then the workspace moves to Free. Nothing is deleted, and you can undo this at any point.
                                </p>

                                <div>
                                    <label for="cancel-reason" class="input-label">What is pushing you to cancel?</label>
                                    <select id="cancel-reason" name="reason" class="input" required>
                                        <option value="" disabled selected>Choose the closest one</option>
                                        @foreach(App\Models\Subscription::CANCELLATION_REASONS as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="cancel-feedback" class="input-label">Anything else? <span class="font-normal text-slate-400">(optional)</span></label>
                                    <textarea id="cancel-feedback" name="feedback" rows="3" maxlength="1000"
                                              class="input" placeholder="The more specific, the more likely we fix it."></textarea>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Two alternatives, in case either helps</p>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        If it is cost, a smaller plan keeps your sending alive for less.
                                        If you just need a break, the Free plan holds everything indefinitely at no charge.
                                    </p>
                                    <a href="#plans" @click="open = false"
                                       class="mt-2.5 inline-block text-sm font-semibold text-brand-600 underline-offset-2 hover:underline dark:text-brand-400">
                                        Compare plans instead &rarr;
                                    </a>
                                </div>

                                <div class="flex justify-end gap-2 pt-1 border-t border-slate-100 dark:border-white/[0.06]">
                                    <x-button type="button" variant="secondary" @click="open = false">Stay on {{ $current->name }}</x-button>
                                    <x-button type="submit" variant="ghost" x-bind:disabled="saving">
                                        <svg x-show="saving" class="w-4 h-4 animate-spin mr-1.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                        <span x-show="!saving">Cancel my plan</span><span x-show="saving">Processing…</span>
                                    </x-button>
                                </div>
                            </form>
                        </x-modal>
                    </div>
                @endif
            </div>
        </div>

        {{-- Payment method on file --}}
        @if($card)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-3.5 dark:border-white/[0.06] dark:bg-white/[0.02]">
                <div class="flex items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                    <span><span class="font-medium">{{ $card->label() }}</span> — renewals happen automatically.</span>
                </div>
                <form method="POST" action="{{ route('billing.card.forget') }}"
                      onsubmit="return confirm('Remove this card? We will email you an invoice before each renewal instead.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-slate-500 underline-offset-2 hover:text-rose-600 hover:underline dark:hover:text-rose-400">
                        Remove card
                    </button>
                </form>
            </div>
        @endif
    </section>

    {{-- ───────────────────────── Usage ───────────────────────── --}}
    <section class="card mb-6 p-6">
        <div class="mb-5 flex items-baseline justify-between gap-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Usage this month</h3>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Your sending allowance resets on {{ now()->endOfMonth()->addDay()->toFormattedDayDateString() }}.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['contacts' => 'Contacts', 'emails_per_month' => 'Emails sent', 'smtp_accounts' => 'SMTP relays', 'users' => 'Team members'] as $key => $label)
                @php $row = $usage[$key]; @endphp
                <div>
                    <div class="mb-2 flex items-baseline justify-between gap-2">
                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ $label }}</span>
                        <span class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ number_format($row['used']) }}<span class="text-slate-400">{{ $row['limit'] === null ? '' : ' / '.number_format($row['limit']) }}</span>
                        </span>
                    </div>

                    @if($row['percent'] === null)
                        <div class="h-1.5 w-full rounded-full bg-emerald-500/20"></div>
                        <p class="mt-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">Unlimited</p>
                    @else
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                            <div class="h-full rounded-full transition-[width] duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] {{ $row['percent'] >= 90 ? 'bg-rose-500' : ($row['percent'] >= 70 ? 'bg-amber-500' : 'bg-indigo-500') }}"
                                 style="width: {{ max(2, $row['percent']) }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs {{ $row['percent'] >= 90 ? 'font-medium text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                            {{ $row['percent'] >= 90 ? 'Nearly full — consider upgrading' : $row['percent'].'% used' }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───────────────────────── Plans ───────────────────────── --}}
    <section id="plans" class="mb-8"
             x-data="{
                 billingInterval: 'monthly',
                 enterpriseModalOpen: false,
                 confirmModalOpen: false,
                 isSubmitting: false,
                 confirmPlan: {
                     code: '',
                     name: '',
                     priceMonthly: '',
                     priceAnnual: '',
                     isUpgrade: false,
                     isDowngrade: false,
                     isFree: false,
                     formId: ''
                 },
                 promptPlanChange(data) {
                     this.confirmPlan = data;
                     this.confirmModalOpen = true;
                 },
                 executePlanChange() {
                     if (! this.confirmPlan.formId) return;
                     this.isSubmitting = true;
                     const form = document.getElementById(this.confirmPlan.formId);
                     if (form) {
                         form.submit();
                     }
                 },
                 init() {
                     const saved = sessionStorage.getItem('billing_scroll');
                     if (saved) {
                         sessionStorage.removeItem('billing_scroll');
                         window.scrollTo({ top: parseInt(saved, 10), behavior: 'instant' });
                     }
                 }
             }">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Choose your plan</h3>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Switch, upgrade, or downgrade instantly. New plan capabilities and quotas unlock immediately once confirmed.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                {{-- Interactive Currency Switcher (Preserves exact scroll position) --}}
                <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/[0.07] text-xs font-semibold">
                    <a href="{{ route('billing.index', ['currency' => 'USD']) }}#plans"
                       @click="sessionStorage.setItem('billing_scroll', window.scrollY)"
                       @class([
                        'px-2.5 py-1 rounded-lg transition-all',
                        'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-xs' => $currency === 'USD',
                        'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $currency !== 'USD',
                    ])>
                        USD ($)
                    </a>
                    <a href="{{ route('billing.index', ['currency' => 'NGN']) }}#plans"
                       @click="sessionStorage.setItem('billing_scroll', window.scrollY)"
                       @class([
                        'px-2.5 py-1 rounded-lg transition-all',
                        'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-xs' => $currency === 'NGN',
                        'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $currency !== 'NGN',
                    ])>
                        NGN (₦)
                    </a>
                </div>

                {{-- Interactive Monthly / Annual Switcher --}}
                <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/[0.07] text-xs font-medium">
                    <button type="button" @click="billingInterval = 'monthly'"
                            :class="billingInterval === 'monthly' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-semibold shadow-xs' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            class="px-3 py-1 rounded-lg transition-all cursor-pointer">
                        Monthly
                    </button>
                    <button type="button" @click="billingInterval = 'yearly'"
                            :class="billingInterval === 'yearly' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-semibold shadow-xs' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            class="px-3 py-1 rounded-lg flex items-center gap-1.5 transition-all cursor-pointer">
                        <span>Annual</span>
                        <span class="text-[9px] px-1.5 py-0.2 rounded-full font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25">Save 20%</span>
                    </button>
                </div>
                <x-badge variant="indigo">Billed in {{ $currency }}</x-badge>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            @foreach($plans as $plan)
                @php
                    $price = $plan->priceFor($currency);
                    $annualPrice = $plan->annualPriceFor($currency);
                    $annualMonthlyEq = $plan->monthlyEquivalentFor($currency, 'yearly');
                    $discountPercent = $plan->annualDiscountPercent();
                    $isCurrent = $current?->id === $plan->id;
                    $isPending = $pending?->id === $plan->id;
                    $isUpgrade = $subscription !== null && $price !== null && $price > $subscription->amount;
                    $isDowngrade = $subscription !== null && $price !== null && $price < $subscription->amount;
                    $featured = $plan->code === 'growth';
                @endphp

                <div @class([
                    'relative flex flex-col p-5',
                    'card' => ! $isCurrent,
                    'card-elevated ring-2 ring-indigo-500' => $isCurrent,
                ])>
                    @if($featured && ! $isCurrent)
                        <span class="absolute -top-2.5 left-5 rounded-full bg-gradient-to-r from-indigo-600 to-violet-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm">
                            Most popular
                        </span>
                    @endif

                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-semibold text-slate-900 dark:text-white">{{ $plan->name }}</h4>
                            @if($isCurrent)
                                <x-badge variant="indigo">Current</x-badge>
                            @elseif($isPending)
                                <x-badge variant="amber">Scheduled</x-badge>
                            @endif
                        </div>

                        <div class="mt-3">
                            @if($plan->isQuoteOnly())
                                <span class="text-2xl font-bold tracking-[-0.035em] text-slate-900 dark:text-white">Let's talk</span>
                            @else
                                {{-- Monthly Mode --}}
                                <div x-show="billingInterval === 'monthly'">
                                    <div class="flex items-baseline gap-1">
                                        <x-money :amount="$price" :currency="$currency"
                                                 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white" />
                                        <span class="text-sm font-medium text-slate-400">/month</span>
                                    </div>
                                    @if($price > 0)
                                        <p class="text-[11px] text-slate-400 mt-0.5">Billed monthly · cancel anytime</p>
                                    @else
                                        <p class="text-[11px] text-emerald-500 font-medium mt-0.5">Forever free tier</p>
                                    @endif
                                </div>

                                {{-- Annual Mode --}}
                                <div x-show="billingInterval === 'yearly'" x-cloak>
                                    <div class="flex items-baseline gap-1">
                                        <x-money :amount="$annualMonthlyEq" :currency="$currency"
                                                 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white" />
                                        <span class="text-sm font-medium text-slate-400">/mo</span>
                                    </div>
                                    @if($annualPrice > 0)
                                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold mt-0.5">
                                            Billed <x-money :amount="$annualPrice" :currency="$currency" />/yr · Save {{ $discountPercent }}%
                                        </p>
                                    @else
                                        <p class="text-[11px] text-emerald-500 font-medium mt-0.5">Forever free tier</p>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <p class="mt-2 min-h-[2.5rem] text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ $plan->description }}
                        </p>

                        <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs dark:border-white/[0.06]">
                            @foreach(['contacts' => 'contacts', 'emails_per_month' => 'emails a month', 'smtp_accounts' => 'sending relays', 'users' => 'team members'] as $key => $label)
                                <li class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                                    <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>
                                        <span class="font-medium text-slate-900 dark:text-white">
                                             {{ $plan->limit($key) === null ? 'Unlimited' : number_format($plan->limit($key)) }}
                                        </span>
                                        {{ $label }}
                                    </span>
                                </li>
                            @endforeach

                            {{-- Automations & Flows --}}
                            @php
                                $autoLimit = $plan->limit('automations_max');
                                $stepsLimit = $plan->limit('automation_steps_max');
                            @endphp
                            <li class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                                <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>
                                    <span class="font-medium text-slate-900 dark:text-white">
                                        {{ $autoLimit === null ? 'Unlimited' : number_format($autoLimit) }}
                                    </span>
                                    active {{ Str::plural('flow', $autoLimit ?? 2) }}
                                    @if($stepsLimit !== null)
                                        <span class="text-slate-400">({{ $stepsLimit }} steps)</span>
                                    @endif
                                </span>
                            </li>

                            {{-- Lead Forms --}}
                            @php
                                $formsLimit = $plan->limit('lead_forms_max');
                            @endphp
                            <li class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                                <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>
                                    <span class="font-medium text-slate-900 dark:text-white">
                                        {{ $formsLimit === null ? 'Unlimited' : number_format($formsLimit) }}
                                    </span>
                                    lead capture forms
                                    @if($plan->allowsWhiteLabel())
                                        <span class="text-emerald-500 font-semibold">(White-label)</span>
                                    @endif
                                </span>
                            </li>

                            {{-- Webhooks / API --}}
                            @php
                                $hooksLimit = $plan->limit('webhooks_max');
                            @endphp
                            @if($hooksLimit !== 0)
                                <li class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                                    <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>
                                        <span class="font-medium text-slate-900 dark:text-white">
                                            {{ $hooksLimit === null ? 'Unlimited' : number_format($hooksLimit) }}
                                        </span>
                                        webhooks &amp; REST API
                                    </span>
                                </li>
                            @endif

                            {{-- Deliverability & Smart Routing --}}
                            @if($plan->allowsSmtpSmartRouting() || $plan->allowsSmtpWarmup())
                                <li class="flex items-start gap-2 text-emerald-600 dark:text-emerald-400 font-medium">
                                    <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>🔀 Smart relay routing &amp; warmup</span>
                                </li>
                            @endif

                            @if($plan->hasFeature('ai_deliverability'))
                                @php
                                    $aiLvl = $plan->aiLevel();
                                    $aiMonthly = $plan->limit('ai_optimizations_monthly') ?? match($aiLvl) {
                                        'low' => 10,
                                        'medium' => 50,
                                        'high' => 200,
                                        'extra_high' => 1000,
                                        default => null,
                                    };
                                @endphp
                                <li class="flex items-start gap-2 text-indigo-600 dark:text-indigo-400 font-semibold">
                                    <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>✨ AI Deliverability ({{ ucfirst(str_replace('_', ' ', $aiLvl)) }}{{ $aiMonthly ? ': '.$aiMonthly.'/mo' : '' }})</span>
                                </li>
                            @endif

                            @if($plan->allowsByok())
                                <li class="flex items-start gap-2 text-emerald-600 dark:text-emerald-400 font-medium">
                                    <svg class="mt-0.5 h-3.5 w-3.5 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>🔑 BYOK OpenRouter Key</span>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <div class="mt-5">
                        @if($isCurrent)
                            <x-button variant="secondary" class="w-full justify-center" disabled>Your current plan</x-button>
                        @elseif($plan->isQuoteOnly())
                            <x-button type="button" @click="enterpriseModalOpen = true" variant="secondary" class="w-full justify-center">
                                Talk to sales &rarr;
                            </x-button>
                        @else
                            @php
                                $symbols = ['NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];
                                $sym = $symbols[strtoupper($currency)] ?? ($currency.' ');
                                $formattedMonthly = $price > 0 ? $sym.number_format($price / 100, 2) : 'Free';
                                $formattedAnnual = $annualPrice > 0 ? $sym.number_format($annualPrice / 100, 2) : 'Free';
                            @endphp
                            <form id="subscribe-form-{{ $plan->code }}" method="POST" action="{{ route('billing.subscribe') }}">
                                @csrf
                                <input type="hidden" name="plan" value="{{ $plan->code }}">
                                <input type="hidden" name="currency" value="{{ $currency }}">
                                <input type="hidden" name="interval" :value="billingInterval">
                                <x-button type="button"
                                          @click="promptPlanChange({
                                              code: '{{ $plan->code }}',
                                              name: '{{ $plan->name }}',
                                              priceMonthly: '{{ $formattedMonthly }}',
                                              priceAnnual: '{{ $formattedAnnual }}',
                                              isUpgrade: {{ $isUpgrade ? 'true' : 'false' }},
                                              isDowngrade: {{ $isDowngrade ? 'true' : 'false' }},
                                              isFree: {{ $plan->isFree() ? 'true' : 'false' }},
                                              formId: 'subscribe-form-{{ $plan->code }}'
                                          })"
                                          :variant="$featured ? 'gradient' : 'secondary'"
                                          class="w-full justify-center cursor-pointer">
                                    @if($subscription === null || $price === 0)
                                        {{ $price === 0 ? 'Switch to Free' : 'Choose '.$plan->name }}
                                    @elseif($isUpgrade)
                                        Upgrade now
                                    @else
                                        {{ 'Switch to '.$plan->name }}
                                    @endif
                                </x-button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($gateways === [])
            <x-banner tone="warning" class="mt-4" title="No payment method is set up for {{ $currency }}">
                Get in touch and we will arrange an alternative — you will not lose access in the meantime.
            </x-banner>
        @endif

        {{-- Interactive Feature Comparison Matrix Accordion --}}
        <div x-data="{ showMatrix: false }" class="mt-8 rounded-2xl border border-slate-200/80 bg-white dark:border-white/[0.08] dark:bg-[#0E131F] shadow-xs overflow-hidden transition-all">
            <button type="button" @click="showMatrix = !showMatrix"
                    class="w-full flex items-center justify-between p-5 text-left hover:bg-slate-50 dark:hover:bg-white/[0.02] transition cursor-pointer">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                            Compare All Features, Quotas &amp; Technical Capabilities
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            See how EliteSender gives you full multi-relay ownership without competitor price penalties.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hidden sm:inline" x-text="showMatrix ? 'Hide comparison' : 'View full matrix'">View full matrix</span>
                    <svg class="h-5 w-5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': showMatrix }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </button>

            <div x-show="showMatrix" x-cloak x-collapse class="border-t border-slate-200/80 dark:border-white/[0.08] overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 dark:bg-white/[0.02] border-b border-slate-200/80 dark:border-white/[0.06]">
                            <th class="py-3 px-4 font-bold text-slate-900 dark:text-white uppercase tracking-wider text-[11px] min-w-[200px]">Feature / Quota</th>
                            @foreach($plans as $p)
                                <th class="py-3 px-4 font-bold text-slate-900 dark:text-white text-center min-w-[120px] {{ $p->code === 'growth' ? 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' : '' }}">
                                    {{ $p->name }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04]">
                        {{-- Audience & Sending --}}
                        <tr class="bg-slate-100/50 dark:bg-white/[0.01]">
                            <td colspan="{{ count($plans) + 1 }}" class="py-2 px-4 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-widest text-[10px]">
                                Audience &amp; Sending Capacity
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Contacts Quota</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('contacts') === null ? 'Unlimited' : number_format($p->limit('contacts')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Emails / Month</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('emails_per_month') === null ? 'Unlimited' : number_format($p->limit('emails_per_month')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">CSV Import Max Rows</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('csv_max_rows') === null ? '1,000,000' : number_format($p->limit('csv_max_rows')) }}
                                </td>
                            @endforeach
                        </tr>

                        {{-- Relay Pool & Deliverability --}}
                        <tr class="bg-slate-100/50 dark:bg-white/[0.01]">
                            <td colspan="{{ count($plans) + 1 }}" class="py-2 px-4 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-widest text-[10px]">
                                Sending Relays &amp; Deliverability Engine
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">SMTP Sending Relays</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('smtp_accounts') === null ? 'Unlimited' : number_format($p->limit('smtp_accounts')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Smart Relay Health Routing</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsSmtpSmartRouting())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Automated Warmup Schedules</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsSmtpWarmup())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">IMAP Bounce &amp; FBL Listener</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsImapBounceListener())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Apple MPP Privacy Filter</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsMppFiltering())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Custom Tracking Domains</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('tracking_domains_max') === null ? 'Unlimited' : ($p->limit('tracking_domains_max') ?: '—') }}
                                </td>
                            @endforeach
                        </tr>

                        {{-- Automations & Audience Capture --}}
                        <tr class="bg-slate-100/50 dark:bg-white/[0.01]">
                            <td colspan="{{ count($plans) + 1 }}" class="py-2 px-4 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-widest text-[10px]">
                                Automations &amp; Audience Growth
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Active Automations</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('automations_max') === null ? 'Unlimited' : number_format($p->limit('automations_max')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Steps Per Automation</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('automation_steps_max') === null ? 'Unlimited' : number_format($p->limit('automation_steps_max')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Outgoing Automation Webhooks</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsAutomationWebhooks())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Lead Capture Forms</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('lead_forms_max') === null ? 'Unlimited' : number_format($p->limit('lead_forms_max')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">White-Label Lead Forms</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsWhiteLabel())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>

                        {{-- AI & Developer Platform --}}
                        <tr class="bg-slate-100/50 dark:bg-white/[0.01]">
                            <td colspan="{{ count($plans) + 1 }}" class="py-2 px-4 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-widest text-[10px]">
                                AI Deliverability &amp; Developer API
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">AI Deliverability Tier</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-medium capitalize text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ str_replace('_', ' ', $p->aiLevel()) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">BYOK OpenRouter Key</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03]' : '' }}">
                                    @if($p->allowsByok())
                                        <span class="inline-flex items-center text-emerald-500 font-bold">✓ Included</span>
                                    @else
                                        <span class="text-slate-400">Add-on</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Webhook Endpoints</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('webhooks_max') === null ? 'Unlimited' : ($p->limit('webhooks_max') ?: '—') }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">API Access Tokens</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('api_tokens_max') === null ? 'Unlimited' : number_format($p->limit('api_tokens_max')) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-200">Team Seats</td>
                            @foreach($plans as $p)
                                <td class="py-2.5 px-4 text-center font-mono text-slate-700 dark:text-slate-300 {{ $p->code === 'growth' ? 'bg-indigo-500/[0.03] font-semibold text-indigo-600 dark:text-indigo-300' : '' }}">
                                    {{ $p->limit('users') === null ? 'Unlimited' : number_format($p->limit('users')) }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Enterprise Inquiry Modal Component --}}
        <x-enterprise-inquiry-modal />

        {{-- Plan Change Confirmation Modal --}}
        <x-modal x-show="confirmModalOpen" @close-modal="confirmModalOpen = false" size="md">
            <div class="space-y-5">
                {{-- Dynamic Icon & Header --}}
                <div class="flex items-start gap-3.5">
                    <template x-if="confirmPlan.isUpgrade">
                        <div class="w-11 h-11 rounded-2xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xl shrink-0 shadow-xs">
                            🚀
                        </div>
                    </template>
                    <template x-if="confirmPlan.isDowngrade && !confirmPlan.isFree">
                        <div class="w-11 h-11 rounded-2xl bg-amber-500/15 border border-amber-500/30 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl shrink-0 shadow-xs">
                            🛡️
                        </div>
                    </template>
                    <template x-if="confirmPlan.isFree">
                        <div class="w-11 h-11 rounded-2xl bg-slate-500/15 border border-slate-500/30 text-slate-600 dark:text-slate-400 flex items-center justify-center text-xl shrink-0 shadow-xs">
                            📦
                        </div>
                    </template>
                    <template x-if="!confirmPlan.isUpgrade && !confirmPlan.isDowngrade && !confirmPlan.isFree">
                        <div class="w-11 h-11 rounded-2xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xl shrink-0 shadow-xs">
                            ⚡
                        </div>
                    </template>

                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white"
                            x-text="confirmPlan.isUpgrade ? 'Confirm Upgrade to ' + confirmPlan.name : (confirmPlan.isFree ? 'Confirm Switch to Free Tier' : (confirmPlan.isDowngrade ? 'Confirm Plan Downgrade to ' + confirmPlan.name : 'Confirm ' + confirmPlan.name + ' Plan Selection'))">
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Please confirm that you want to switch your workspace plan.
                        </p>
                    </div>
                </div>

                {{-- Comparison summary --}}
                <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50/80 dark:bg-white/[0.03] p-4 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Current Plan</span>
                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ $current?->name ?? 'None' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs border-t border-slate-200/60 dark:border-white/5 pt-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Target Plan</span>
                        <span class="font-bold text-indigo-600 dark:text-indigo-400" x-text="confirmPlan.name"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs border-t border-slate-200/60 dark:border-white/5 pt-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Billed Rate</span>
                        <span class="font-mono font-bold text-slate-900 dark:text-white"
                              x-text="billingInterval === 'yearly' ? confirmPlan.priceAnnual + ' / year' : confirmPlan.priceMonthly + ' / month'">
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs border-t border-slate-200/60 dark:border-white/5 pt-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Billing Interval</span>
                        <span class="font-medium text-slate-700 dark:text-slate-300 capitalize" x-text="billingInterval"></span>
                    </div>
                </div>

                {{-- Contextual details --}}
                <template x-if="confirmPlan.isUpgrade">
                    <div class="rounded-xl border border-indigo-500/25 bg-indigo-500/10 p-3.5 text-xs text-indigo-900 dark:text-indigo-200 space-y-1">
                        <p class="font-bold text-indigo-700 dark:text-indigo-300">Upgrade Highlights:</p>
                        <p>• Your increased sending quotas, larger relay pool, and unlocked capabilities activate immediately.</p>
                        <p>• Unused time remaining on your current subscription will be prorated automatically.</p>
                    </div>
                </template>

                <template x-if="confirmPlan.isDowngrade && !confirmPlan.isFree">
                    <div class="rounded-xl border border-amber-500/25 bg-amber-500/10 p-3.5 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                        <p class="font-bold text-amber-700 dark:text-amber-300">Safe Completion Protection:</p>
                        <p>• If you have campaigns currently sending or active automations, a safe hold activates to avoid disrupting delivery.</p>
                        <p>• Your subscriber contacts, lists, and templates are permanently preserved.</p>
                    </div>
                </template>

                <template x-if="confirmPlan.isFree">
                    <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-100 dark:bg-white/[0.04] p-3.5 text-xs text-slate-700 dark:text-slate-300 space-y-1">
                        <p class="font-bold text-slate-900 dark:text-white">Switching to Free Tier:</p>
                        <p>• Your workspace will adopt the Free plan quotas. No renewal charges will be made.</p>
                        <p>• Your existing audience, sending history, and account settings remain intact.</p>
                    </div>
                </template>

                {{-- Action buttons --}}
                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3 pt-3 border-t border-slate-200 dark:border-white/10">
                    <button type="button"
                            @click="confirmModalOpen = false"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300 transition">
                        Cancel, keep current plan
                    </button>
                    <button type="button"
                            @click="executePlanChange"
                            :disabled="isSubmitting"
                            :class="confirmPlan.isDowngrade ? 'bg-amber-600 hover:bg-amber-500 text-white' : 'btn-gradient'"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold shadow-md transition active:scale-[0.985] cursor-pointer flex items-center justify-center gap-1.5">
                        <span x-show="!isSubmitting"
                              x-text="confirmPlan.isUpgrade ? 'Yes, Upgrade to ' + confirmPlan.name : (confirmPlan.isDowngrade ? 'Yes, Downgrade to ' + confirmPlan.name : (confirmPlan.isFree ? 'Yes, Switch to Free' : 'Yes, Confirm Selection'))">
                        </span>
                        <span x-show="isSubmitting" x-cloak class="flex items-center gap-1.5">
                            <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            Processing…
                        </span>
                    </button>
                </div>
            </div>
        </x-modal>
    </section>

    {{-- ───────────────────────── Workspace Add-ons ───────────────────────── --}}
    @php
        $hasAiPlanFeature = $current?->hasFeature('ai_deliverability') ?? false;
        $hasAiAddon = (bool) data_get($tenant->settings ?? [], 'addons.ai_deliverability.active', false);
        $aiPriceUsd = (int) \App\Platform\Settings::value('ai.addon.price_usd', 1900);
        $aiPriceNgn = (int) \App\Platform\Settings::value('ai.addon.price_ngn', 1500000);
        $aiDisplayPrice = $currency === 'NGN' ? $aiPriceNgn : $aiPriceUsd;

        $hasByokPlanFeature = $current?->allowsByok() ?? false;
        $hasByokAddon = (bool) data_get($tenant->settings ?? [], 'addons.ai_byok.active', false);
        $byokPriceUsd = (int) \App\Platform\Settings::value('ai.byok_addon.price_usd', 900);
        $byokPriceNgn = (int) \App\Platform\Settings::value('ai.byok_addon.price_ngn', 750000);
        $byokDisplayPrice = $currency === 'NGN' ? $byokPriceNgn : $byokPriceUsd;
    @endphp

    <div class="space-y-6 mb-8">
        {{-- AI Deliverability Copilot Add-on --}}
        <section class="card p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-white/[0.06] pb-5">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xl">✨</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white">AI Deliverability Copilot</h3>
                        @if($hasAiPlanFeature)
                            <x-badge variant="emerald">Included with {{ $current->name }}</x-badge>
                        @elseif($hasAiAddon)
                            <x-badge variant="indigo">Active Add-on</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Auto-rewrite campaigns for Grade A+ inbox delivery, eliminate spam words, run A/B subject tests, and land in Gmail's Primary Tab.
                    </p>
                </div>
                <div class="flex items-baseline gap-1.5 shrink-0">
                    @if($hasAiPlanFeature)
                        <span class="text-lg font-bold text-emerald-600 dark:text-emerald-400">Included Free</span>
                    @else
                        <x-money :amount="$aiDisplayPrice" :currency="$currency" class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white" />
                        <span class="text-xs text-slate-400">/month</span>
                    @endif
                </div>
            </div>

            <div class="mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1">
                    <p class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Zero API markup — OpenRouter high-performance free model routing included.</span>
                    </p>
                    <p class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Included runs reset on the 1st of every month.</span>
                    </p>
                </div>

                @if(! $hasAiPlanFeature)
                    <form method="POST" action="{{ route('billing.addon') }}">
                        @csrf
                        <input type="hidden" name="addon" value="ai_deliverability">
                        <input type="hidden" name="active" value="{{ $hasAiAddon ? '0' : '1' }}">
                        <x-button type="submit" :variant="$hasAiAddon ? 'secondary' : 'primary'">
                            {{ $hasAiAddon ? 'Cancel Add-on' : 'Activate Add-on' }}
                        </x-button>
                    </form>
                @endif
            </div>
        </section>

        {{-- BYOK (Bring Your Own Key) Add-on (Royal Blue Signature Tactile) --}}
        <section class="bg-gradient-to-br from-[#0E3E96] via-[#12409A] to-[#0A255E] border border-blue-400/35 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_12px_36px_-8px_rgba(14,62,150,0.5)] rounded-2xl p-6 text-white mb-6 relative overflow-hidden">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-blue-400/25 blur-2xl"></div>
            <div class="pointer-events-none absolute -left-20 -bottom-20 h-64 w-64 rounded-full bg-cyan-400/20 blur-2xl"></div>

            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-white/10 pb-5">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xl">🔑</span>
                        <h3 class="text-base font-bold text-white">Bring Your Own Key (BYOK)</h3>
                        @if($hasByokPlanFeature)
                            <span class="rounded-full bg-cyan-400/20 text-cyan-200 border border-cyan-400/30 px-2.5 py-0.5 text-xs font-semibold">Included with {{ $current->name }}</span>
                        @elseif($hasByokAddon)
                            <span class="rounded-full bg-white/20 text-white border border-white/30 px-2.5 py-0.5 text-xs font-semibold">Active Add-on</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-blue-100/90 leading-relaxed">
                        Unlock the OpenRouter API key field in Workspace Settings. When using your personal key, optimizations bypass platform monthly limits entirely!
                    </p>
                </div>
                <div class="flex items-baseline gap-1.5 shrink-0">
                    @if($hasByokPlanFeature)
                        <span class="text-lg font-bold text-cyan-300">Included Free</span>
                    @else
                        <x-money :amount="$byokDisplayPrice" :currency="$currency" class="text-2xl font-bold tracking-tight text-white" />
                        <span class="text-xs text-blue-200/80">/month</span>
                    @endif
                </div>
            </div>

            <div class="relative mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-xs text-blue-100/90 space-y-1">
                    <p class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-cyan-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bypasses monthly quota limits — optimize as many campaigns as your personal key allows.</span>
                    </p>
                    <p class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-cyan-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Encrypted at rest and strictly scoped to this workspace.</span>
                    </p>
                </div>

                @if(! $hasByokPlanFeature)
                    <form method="POST" action="{{ route('billing.addon') }}">
                        @csrf
                        <input type="hidden" name="addon" value="ai_byok">
                        <input type="hidden" name="active" value="{{ $hasByokAddon ? '0' : '1' }}">
                        @if($hasByokAddon)
                            <button type="submit" class="inline-flex items-center rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 px-4 py-2.5 text-xs font-semibold shadow-xs transition">
                                Cancel Add-on
                            </button>
                        @else
                            <button type="submit" class="inline-flex items-center rounded-xl bg-white hover:bg-blue-50 text-[#0E3E96] px-4 py-2.5 text-xs font-bold shadow-lg shadow-black/20 transition active:scale-[0.985]">
                                Activate BYOK Add-on
                            </button>
                        @endif
                    </form>
                @endif
            </div>
        </section>
    </div>

    {{-- ───────────────────────── Invoices ───────────────────────── --}}
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/[0.06]">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white">Invoices</h3>
            <span class="text-xs text-slate-400">{{ $invoices->count() }} shown</span>
        </div>

        @forelse($invoices as $invoice)
            @if($loop->first)<ul class="divide-y divide-slate-100 dark:divide-white/[0.04]">@endif
            <li class="flex flex-wrap items-center gap-4 px-6 py-4 transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-sm font-semibold text-slate-900 dark:text-white">{{ $invoice->number }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $invoice->created_at->toFormattedDayDateString() }}
                        @if($invoice->reason === 'renewal') · renewal
                        @elseif($invoice->reason === 'upgrade') · upgrade
                        @endif
                        @if($invoice->isOverdue())
                            · <span class="font-semibold text-rose-600 dark:text-rose-400">overdue</span>
                        @endif
                    </p>
                </div>

                <x-money :amount="$invoice->total" :currency="$invoice->currency"
                         class="text-sm font-semibold text-slate-900 dark:text-white" />

                <x-badge :variant="$invoice->isPaid() ? 'emerald' : ($invoice->status === 'void' ? 'slate' : 'amber')">
                    {{ ucfirst($invoice->status) }}
                </x-badge>

                <a href="{{ route('billing.invoices.show', $invoice->id) }}"
                   class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    {{ $invoice->isPayable() ? 'Pay now →' : 'View →' }}
                </a>
            </li>
            @if($loop->last)</ul>@endif
        @empty
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-900 dark:text-white">No invoices yet</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">They will appear here as soon as you move to a paid plan.</p>
            </div>
        @endforelse
    </section>
</x-layouts.app>
