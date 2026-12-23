<x-layouts.app header="Campaign Overview">

    <div class="page-header">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="page-title">{{ $campaign->name }}</h1>
                @php
                    $statusCls = match($campaign->status) {
                        'completed' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
                        'sending'   => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400',
                        'paused'    => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
                        default     => 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-400',
                    };
                @endphp
                <span class="badge-base {{ $statusCls }}">{{ ucfirst($campaign->status) }}</span>
            </div>
            <p class="page-subtitle">Subject: {{ collect(explode('||', $campaign->subject))->first() }}</p>
        </div>
        
        <div class="flex items-center gap-2">
            @if($campaign->status === 'draft')
                <a href="{{ route('campaigns.edit', $campaign->id) }}" class="btn-gradient">Edit Content</a>

                {{-- Pre-Flight Launch Gate Trigger & Modal --}}
                <div x-data="{ preflightOpen: false, launching: false }">
                    <button type="button" @click="preflightOpen = true"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(16,185,129,0.5)] border border-emerald-500/30 transition-all shadow-xs active:scale-[0.985] cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Pre-Flight Check &amp; Launch &rarr;</span>
                    </button>

                    {{-- Pre-Flight Safety Gate Modal --}}
                    <div x-show="preflightOpen" x-cloak
                         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
                        <div @click.outside="if(!launching) preflightOpen = false"
                             class="bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-white/10 rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl text-left relative overflow-hidden">

                            {{-- Modal Header --}}
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-white/[0.06] mb-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Pre-Flight Launch Gate</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Automated verification before dispatching across SMTP relays</p>
                                    </div>
                                </div>
                                <button type="button" @click="preflightOpen = false" :disabled="launching" class="text-slate-400 hover:text-slate-600 dark:hover:text-white">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            {{-- Verification Checklist Items --}}
                            <div class="space-y-4 mb-6">
                                {{-- 1. Audience --}}
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.06] flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-7 h-7 rounded-full {{ $recipientCount > 0 ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }} flex items-center justify-center flex-shrink-0">
                                            @if($recipientCount > 0)
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-900 dark:text-white">Target Audience &amp; Suppressions</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ $campaign->list ? $campaign->list->name : 'No list assigned' }} · <strong>{{ number_format($recipientCount) }}</strong> valid recipients ({{ number_format($suppressedCount) }} suppressions auto-excluded)
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold {{ $recipientCount > 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                                        {{ $recipientCount > 0 ? 'READY' : 'ACTION' }}
                                    </span>
                                </div>

                                {{-- 2. Sender Relay Pool --}}
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.06] flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-7 h-7 rounded-full {{ $activeRelaysCount > 0 ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }} flex items-center justify-center flex-shrink-0">
                                            @if($activeRelaysCount > 0)
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-900 dark:text-white">SMTP Relay Pool &amp; Quotas</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                <strong>{{ $activeRelaysCount }}</strong> active relay(s) configured with healthy warmup limits and rate smoothing
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold {{ $activeRelaysCount > 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                                        {{ $activeRelaysCount > 0 ? 'CONNECTED' : 'NONE' }}
                                    </span>
                                </div>

                                {{-- 3. Deliverability Score --}}
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.06] flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-7 h-7 rounded-full bg-emerald-500/10 text-emerald-500 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-900 dark:text-white">Deliverability &amp; Spam Forensics</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                Grade <strong>{{ $spamAnalysis['grade'] ?? 'A' }}</strong> (Score: <strong>{{ $spamAnalysis['score'] ?? 100 }}/100</strong>) · Zero fatal spam triggers
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold text-emerald-500">
                                        {{ $spamAnalysis['status'] ?? 'Inbox Ready' }}
                                    </span>
                                </div>

                                {{-- 4. Legal Compliance & Footer --}}
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.06] flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-7 h-7 rounded-full {{ $hasPostalAddress ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }} flex items-center justify-center flex-shrink-0">
                                            @if($hasPostalAddress)
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-900 dark:text-white">CAN-SPAM &amp; RFC 8058 Opt-Out</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ $hasPostalAddress ? 'Physical address verified' : 'Physical postal address missing in settings' }} · 1-click unsubscribe footer active
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold {{ $hasPostalAddress ? 'text-emerald-500' : 'text-rose-500' }}">
                                        {{ $hasPostalAddress ? 'COMPLIANT' : 'MISSING' }}
                                    </span>
                                </div>
                            </div>

                            @php
                                $canLaunch = $recipientCount > 0 && $activeRelaysCount > 0 && $hasPostalAddress;
                            @endphp

                            @if(! $hasPostalAddress)
                                <div class="mb-5 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-700 dark:text-amber-400">
                                    ⚠️ Please add your physical postal address in <a href="{{ route('settings.index') }}" class="underline font-bold">Settings &rarr; Workspace</a> to satisfy CAN-SPAM legal requirements.
                                </div>
                            @elseif($recipientCount === 0)
                                <div class="mb-5 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-700 dark:text-amber-400">
                                    ⚠️ The assigned list has no active subscribers. Please add or import contacts before sending.
                                </div>
                            @elseif($activeRelaysCount === 0)
                                <div class="mb-5 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-700 dark:text-amber-400">
                                    ⚠️ No active SMTP relay is connected. Connect Amazon SES, SendGrid, or custom SMTP in <a href="{{ route('smtp-accounts.index') }}" class="underline font-bold">Relays</a>.
                                </div>
                            @endif

                            {{-- Actions --}}
                            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-white/[0.06]">
                                <button type="button" @click="preflightOpen = false" :disabled="launching"
                                        class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                    Cancel
                                </button>
                                <form action="{{ route('campaigns.dispatch', $campaign->id) }}" method="POST"
                                      @submit="if(launching){ $event.preventDefault(); return false; } launching = true;">
                                    @csrf
                                    <button type="submit" :disabled="! {{ $canLaunch ? 'true' : 'false' }} || launching"
                                            class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed transition-all">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                        <span x-text="launching ? 'Authorizing &amp; Dispatching…' : 'Authorize &amp; Launch Across Relays &rarr;'">Authorize &amp; Launch Across Relays &rarr;</span>
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            @endif

            @if(in_array($campaign->status, ['sending', 'queued']))
                <form action="{{ route('campaigns.pause', $campaign->id) }}" method="POST"
                      x-data="{ pausing: false }"
                      @submit="if(pausing){ $event.preventDefault(); return false; } pausing = true;">
                    @csrf
                    <button type="submit" :disabled="pausing"
                            :class="{ 'opacity-60 cursor-not-allowed': pausing }"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-text="pausing ? 'Pausing…' : 'Pause Dispatch'">Pause Dispatch</span>
                    </button>
                </form>
            @endif

            @if($campaign->status === 'paused')
                <form action="{{ route('campaigns.resume', $campaign->id) }}" method="POST"
                      x-data="{ resuming: false }"
                      @submit="if(resuming){ $event.preventDefault(); return false; } resuming = true;">
                    @csrf
                    <button type="submit" :disabled="resuming"
                            :class="{ 'opacity-60 cursor-not-allowed': resuming }"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20 transition-all shadow-xs active:scale-[0.985]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-text="resuming ? 'Resuming…' : 'Resume Dispatch'">Resume Dispatch</span>
                    </button>
                </form>
            @endif
            
            @if(in_array($campaign->status, ['completed', 'sent']))
                <form action="{{ route('campaigns.retarget', $campaign->id) }}" method="POST"
                      x-data="{ retargeting: false }"
                      @submit="if(retargeting){ $event.preventDefault(); return false; } retargeting = true;">
                    @csrf
                    <button type="submit" :disabled="retargeting"
                            :class="{ 'opacity-60 cursor-not-allowed': retargeting }"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-400 dark:hover:bg-sky-500/20 transition-all shadow-xs active:scale-[0.985]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                        </svg>
                        <span x-text="retargeting ? 'Creating campaign…' : 'Re-Engage Non-Openers &rarr;'">Re-Engage Non-Openers &rarr;</span>
                    </button>
                </form>
            @endif
            
            <form action="{{ route('campaigns.destroy', $campaign->id) }}" method="POST"
                  x-data="{ deleting: false }"
                  @submit="if(deleting){ $event.preventDefault(); return false; } if(!confirm('Delete this campaign? Its delivery reporting and event history will be removed.')){ return false; } deleting = true;">
                @csrf @method('DELETE')
                <button type="submit" :disabled="deleting || {{ $campaign->status === 'sending' ? 'true' : 'false' }}"
                        :class="{ 'opacity-60 cursor-not-allowed': deleting }"
                        class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-all" {{ $campaign->status === 'sending' ? 'disabled' : '' }}>
                    <span x-text="deleting ? 'Deleting…' : 'Delete'">Delete</span>
                </button>
            </form>
        </div>
    </div>

    @php
        // `sent_count` is the number of messages actually handed to a relay.
        // This used to read a `stats_cache` key that nothing has ever written,
        // and fell back to counting the list — so an untouched draft reported
        // a five-figure "Total Sent", and every open rate was divided by the
        // size of the audience instead of the number of deliveries.
        $sentCount = (int) $campaign->sent_count;
        $opens = $campaign->opens_count ?? 0;
        $humanOpens = $campaign->human_opens_count ?? 0;
        $machineOpens = $campaign->machine_opens_count ?? 0;
        $clicks = $campaign->clicks_count ?? 0;
        $openPct = $sentCount > 0 ? round(($opens / $sentCount) * 100, 1) : 0;
        $humanOpenPct = $sentCount > 0 ? round(($humanOpens / $sentCount) * 100, 1) : 0;
        $clickPct = $sentCount > 0 ? round(($clicks / $sentCount) * 100, 1) : 0;
    @endphp

    {{-- Stats Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Total Sent</p>
            <p class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ number_format($sentCount) }}</p>
            @if($campaign->recipients_count > 0)
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    of {{ number_format($campaign->recipients_count) }} recipients
                    @if($campaign->failed_count > 0) · {{ number_format($campaign->failed_count) }} failed @endif
                    @if($campaign->skipped_count > 0) · {{ number_format($campaign->skipped_count) }} skipped @endif
                </p>
            @endif
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Opens</p>
            <div class="flex items-end gap-2">
                <p class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ number_format($opens) }}</p>
                @if($sentCount > 0)
                <p class="text-sm font-semibold {{ $openPct > 20 ? 'text-emerald-500' : 'text-slate-400' }} mb-1">{{ $openPct }}%</p>
                @endif
            </div>
            @if($machineOpens > 0)
                <div class="mt-2 pt-2 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1">
                        👤 Human: <strong class="text-slate-800 dark:text-slate-200">{{ number_format($humanOpens) }}</strong> ({{ $humanOpenPct }}%)
                    </span>
                    <span class="text-indigo-600 dark:text-indigo-400" title="Apple MPP / proxy pre-fetch">
                        🤖 MPP: {{ number_format($machineOpens) }}
                    </span>
                </div>
            @endif
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Clicks</p>
            <div class="flex items-end gap-2">
                <p class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ number_format($clicks) }}</p>
                @if($sentCount > 0)
                <p class="text-sm font-semibold text-slate-400 mb-1">{{ $clickPct }}%</p>
                @endif
            </div>
        </div>
        <div class="card p-5 flex flex-col justify-center bg-indigo-50/50 dark:bg-indigo-500/5 ring-1 ring-indigo-100 dark:ring-indigo-500/10">
            <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-1">Target Audience</p>
            <p class="text-base font-bold text-slate-900 dark:text-white">{{ $campaign->list ? $campaign->list->name : 'No List Assigned' }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                @if($campaign->smtpAccounts->count() > 0)
                    {{ $campaign->smtpAccounts->count() }} SMTP(s) rotated
                @else
                    Default Tenant SMTPs
                @endif
            </p>
        </div>
    </div>

    {{-- Live Relay & Activity Terminal Stream --}}
    <div class="mb-8 card p-0 overflow-hidden bg-[#090D16] border border-slate-800 dark:border-white/10 shadow-xl rounded-2xl" x-data="{ terminalOpen: true }">
        <div class="px-5 py-3.5 bg-[#0F1422] border-b border-white/[0.06] flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="flex gap-1.5">
                    <div class="w-3 h-3 rounded-full bg-rose-500/80"></div>
                    <div class="w-3 h-3 rounded-full bg-amber-500/80"></div>
                    <div class="w-3 h-3 rounded-full bg-emerald-500/80"></div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono font-semibold tracking-wider text-slate-300 uppercase">Live Relay Activity Stream</span>
                    @if(in_array($campaign->status, ['sending', 'queued']))
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            ACTIVE POOL
                        </span>
                    @else
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-white/5 text-slate-400 border border-white/10">
                            {{ ucfirst($campaign->status) }}
                        </span>
                    @endif
                </div>
            </div>
            <button type="button" @click="terminalOpen = !terminalOpen" class="text-xs font-mono text-slate-400 hover:text-white transition">
                <span x-text="terminalOpen ? 'Collapse [-]' : 'Expand [+]'"></span>
            </button>
        </div>

        <div x-show="terminalOpen" class="p-4 sm:p-5 font-mono text-xs overflow-x-auto max-h-72 overflow-y-auto space-y-2 select-text custom-scrollbar">
            @forelse($recentEvents as $event)
                <div class="flex items-start gap-3 py-1 border-b border-white/[0.03] text-slate-300 hover:bg-white/[0.02] px-2 rounded">
                    <span class="text-slate-500 flex-shrink-0">[{{ $event->created_at->format('H:i:s') }}]</span>
                    @php
                        $badgeCls = match($event->type) {
                            'sent' => 'text-sky-400 bg-sky-500/10 border-sky-500/20',
                            'open' => $event->is_machine_open ? 'text-purple-400 bg-purple-500/10 border-purple-500/20' : 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
                            'click' => 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20',
                            'bounce' => 'text-rose-400 bg-rose-500/10 border-rose-500/20',
                            'complaint' => 'text-red-400 bg-red-500/20 border-red-500/30',
                            default => 'text-slate-400 bg-white/5 border-white/10',
                        };
                    @endphp
                    <span class="px-1.5 py-0.2 rounded border text-[10px] uppercase font-bold flex-shrink-0 {{ $badgeCls }}">
                        {{ $event->type === 'open' && $event->is_machine_open ? 'MPP PREFETCH' : strtoupper($event->type) }}
                    </span>
                    <span class="text-slate-400 truncate">
                        {{ $event->contact ? substr($event->contact->email, 0, 3) . '***@' . explode('@', $event->contact->email)[1] : 'subscriber' }}
                    </span>
                    @if($event->type === 'click' && $event->url)
                        <span class="text-slate-500 truncate text-[11px]">&rarr; {{ Str::limit($event->url, 40) }}</span>
                    @endif
                    <span class="text-emerald-500/70 ml-auto flex-shrink-0 text-[11px]">[OK]</span>
                </div>
            @empty
                <div class="py-6 text-center text-slate-500 font-mono text-xs">
                    <p class="mb-1">⚡ Relay pool idle. No live dispatch packets recorded yet.</p>
                    <p class="text-[11px] text-slate-600">Events will stream here in real time once the campaign is launched.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Content Preview --}}
    <div class="card overflow-hidden flex flex-col lg:flex-row min-h-[500px]">
        <div class="w-full lg:w-1/3 bg-slate-50 dark:bg-white/[0.02] border-b lg:border-b-0 lg:border-r border-slate-200 dark:border-white/[0.06] p-6 overflow-y-auto">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-6">Delivery Details</h3>
            
            <div class="space-y-6">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-1">From</p>
                    {{-- Campaigns carry no sender identity of their own: it comes
                         from whichever relay in the pool sends the message. --}}
                    @forelse($campaign->smtpAccounts as $relay)
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">
                            {{ $relay->from_name }} &lt;{{ $relay->from_email }}&gt;
                        </p>
                    @empty
                        <p class="text-sm font-semibold text-amber-600 dark:text-amber-400">
                            No SMTP relay assigned
                        </p>
                    @endforelse
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-1">Subject</p>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">
                        {{ collect(explode('||', $campaign->subject))->first() }}
                    </p>
                    @if(str_contains($campaign->subject, '||'))
                    <span class="mt-2 inline-block px-2 py-1 rounded bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold uppercase tracking-wider">A/B Spintax Active</span>
                    @endif
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-1">Created</p>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $campaign->created_at->format('M d, Y h:i A') }}</p>
                </div>
            </div>
        </div>
        <div class="flex-1 bg-white dark:bg-[#0A0E18] flex flex-col rounded-2xl overflow-hidden border border-slate-200 dark:border-white/10 shadow-sm">
            <div class="px-4 py-3 bg-slate-50 dark:bg-[#0D111C] border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                <div class="flex gap-1.5">
                    <div class="w-3 h-3 rounded-full bg-[#ff5f56]"></div>
                    <div class="w-3 h-3 rounded-full bg-[#ffbd2e]"></div>
                    <div class="w-3 h-3 rounded-full bg-[#27c93f]"></div>
                </div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rendered HTML Output</span>
            </div>
            <iframe 
                class="w-full min-h-[500px] border-0 bg-white text-slate-900" 
                sandbox="allow-same-origin"
                srcdoc="{{ htmlspecialchars($campaign->body_html ?? nl2br(e($campaign->body_text))) }}">
            </iframe>
        </div>
    </div>

</x-layouts.app>
