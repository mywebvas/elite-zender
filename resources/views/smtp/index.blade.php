<x-layouts.app header="SMTP Pool">
    <div class="max-w-7xl mx-auto" x-data="{
        modalOpen: {{ $errors->any() ? 'true' : 'false' }},
        isEditing: false,
        saving: false,
        dnsModalOpen: false,
        dnsLoading: false,
        dnsData: null,
        selectedAccount: null,
        checkDns(account) {
            this.selectedAccount = account;
            this.dnsModalOpen = true;
            this.dnsLoading = true;
            this.dnsData = null;
            fetch('/smtp-accounts/' + account.id + '/dns-check')
                .then(res => res.json())
                .then(data => {
                    this.dnsData = data;
                    this.dnsLoading = false;
                })
                .catch(() => {
                    this.dnsLoading = false;
                });
        },
        formAction: '{{ route('smtp-accounts.store') }}',
        formData: {
            name: '{{ old('name', '') }}',
            host: '{{ old('host', '') }}',
            port: '{{ old('port', 587) }}',
            encryption: '{{ old('encryption', 'tls') }}',
            username: '{{ old('username', '') }}',
            password: '',
            from_name: '{{ old('from_name', '') }}',
            from_email: '{{ old('from_email', '') }}',
            daily_limit: '{{ old('daily_limit', 1000) }}',
            is_warmup: {{ old('is_warmup', false) ? 'true' : 'false' }},
            warmup_day: '{{ old('warmup_day', 1) }}',
            max_rate_per_second: '{{ old('max_rate_per_second', '') }}'
        },
        openAdd() {
            this.isEditing = false;
            this.formAction = '{{ route('smtp-accounts.store') }}';
            this.formData = { name: '', host: '', port: 587, encryption: 'tls', username: '', password: '', from_name: '', from_email: '', daily_limit: 1000, is_warmup: false, warmup_day: 1, max_rate_per_second: '' };
            this.modalOpen = true;
        },
        openEdit(account) {
            this.isEditing = true;
            this.formAction = '/smtp-accounts/' + account.id;
            this.formData = {
                name: account.name || '',
                host: account.host || '',
                port: account.port || 587,
                encryption: account.encryption || 'tls',
                username: account.username || '',
                password: '',
                from_name: account.from_name || '',
                from_email: account.from_email || '',
                daily_limit: account.daily_limit || 1000,
                is_warmup: Boolean(account.is_warmup),
                warmup_day: account.warmup_day || 1,
                max_rate_per_second: account.max_rate_per_second || ''
            };
            this.modalOpen = true;
        }
    }">
        <div class="sm:flex sm:items-center sm:justify-between mb-6 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Infrastructure</span>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">SMTP Relay Pool</h1>
                </div>
                <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Connect and balance your SMTP relays to protect sender reputation, bypass single-provider limits, and maximize inbox placement.</p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <button type="button" @click="openAdd()" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/30 active:scale-[0.985] flex-shrink-0 text-xs font-semibold min-h-[40px] px-4 py-2 rounded-xl inline-flex items-center gap-1.5 transition-all">
                    <svg class="w-4 h-4 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Relay &rarr;
                </button>
            </div>
        </div>

        @if($accounts->isNotEmpty())
        @php
            $totalRelays = $accounts->count();
            $activeRelays = $accounts->where('status', 'active')->count();
            $totalDailyQuota = $accounts->sum('daily_limit');
            $totalSentToday = $accounts->sum('sent_today');
            $avgHealth = round($accounts->avg('health_score') ?? 100);
        @endphp
        {{-- Pool Capacity Summary Strip (Option B: Neo-Elevated Obsidian) --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-4">
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Active Relays</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1">
                    {{ $activeRelays }} <span class="text-xs font-medium text-slate-400">/ {{ $totalRelays }}</span>
                </p>
            </div>
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-4">
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Daily Capacity</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white font-mono mt-1">
                    {{ number_format($totalDailyQuota) }}
                </p>
            </div>
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-4">
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Sent Today</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white font-mono mt-1">
                    {{ number_format($totalSentToday) }}
                </p>
            </div>
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-4">
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Avg Health Score</p>
                <p class="text-2xl font-bold mt-1 {{ $avgHealth >= 80 ? 'text-emerald-600 dark:text-emerald-400' : ($avgHealth >= 50 ? 'text-amber-500' : 'text-rose-600 dark:text-rose-400') }}">
                    {{ $avgHealth }}<span class="text-xs font-medium text-slate-400">/100</span>
                </p>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($accounts as $account)
                <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl flex flex-col relative overflow-hidden hover:border-slate-300 dark:hover:border-white/20 transition-all" x-data="{ testing: false }">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white truncate">{{ $account->name }}</h3>
                            <div class="flex items-center gap-1.5">
                                @if($account->is_warmup)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                        🔥 Day {{ $account->warmup_day }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $account->status === 'active' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : ($account->status === 'error' ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border-slate-200 dark:border-white/10') }}">
                                    {{ ucfirst($account->status) }}
                                </span>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-slate-400 font-mono truncate">{{ $account->host }}:{{ $account->port }}</p>
                        
                        <div class="mt-6 flex items-end justify-between">
                            <div>
                                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Health Score</p>
                                <div class="flex items-center gap-2">
                                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl font-bold font-mono text-sm border {{ $account->health_score >= 80 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : ($account->health_score >= 50 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20') }}">
                                        {{ $account->health_score }}
                                    </div>
                                    <div class="text-xs font-semibold {{ $account->health_score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : ($account->health_score >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                        {{ $account->health_score >= 80 ? 'Optimal' : ($account->health_score >= 50 ? 'Warning' : 'Critical') }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Sent Today</p>
                                <div class="text-sm font-bold text-slate-900 dark:text-white tabular-nums">
                                    {{ number_format($account->sent_today ?? 0) }} / {{ number_format($account->effectiveDailyLimit()) }}
                                </div>
                            </div>
                        </div>

                        {{-- Quota progress bar --}}
                        @php
                            $effectiveCap = $account->effectiveDailyLimit();
                            $quotaPct = $effectiveCap > 0 ? min(100, (int) round(($account->sent_today ?? 0) / $effectiveCap * 100)) : 0;
                            $barColor = $quotaPct > 90 ? 'bg-rose-500' : ($quotaPct > 70 ? 'bg-amber-500' : 'bg-emerald-500');
                        @endphp
                        <div class="mt-3 w-full bg-slate-100 dark:bg-white/10 h-2 rounded-full overflow-hidden">
                            <div class="{{ $barColor }} h-full rounded-full transition-all duration-300" style="width: {{ $quotaPct }}%;"></div>
                        </div>

                        @if($account->is_warmup)
                            <div class="mt-4 p-3 rounded-xl bg-amber-500/5 dark:bg-amber-500/10 border border-amber-500/20">
                                <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                                    <span class="text-amber-700 dark:text-amber-400">Automated Warmup Schedule</span>
                                    <span class="font-mono text-slate-400 font-medium">Day {{ $account->warmup_day }} / 14</span>
                                </div>
                                <div class="grid grid-cols-7 gap-1">
                                    @for($d = 1; $d <= 14; $d += 2)
                                        <div class="h-1.5 rounded-full {{ $d <= $account->warmup_day ? 'bg-amber-500' : 'bg-slate-200 dark:bg-white/10' }}"
                                             title="Day {{ $d }}"></div>
                                    @endfor
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-auto border-t border-slate-100 dark:border-white/[0.04] p-4 bg-slate-50/50 dark:bg-[#121622]/50 flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <button type="button" @click="openEdit(@js($account))"
                                    class="text-xs font-semibold text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                Edit
                            </button>
                            <span class="text-slate-300 dark:text-slate-700">|</span>
                            <form action="{{ route('smtp-accounts.destroy', $account) }}" method="POST"
                                  x-data="{ deleting: false }"
                                  @submit="if(deleting){ $event.preventDefault(); return false; } if(!confirm('Are you sure you want to remove this SMTP relay?')){ return false; } deleting = true;" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" :disabled="deleting"
                                        :class="{ 'opacity-50 cursor-not-allowed': deleting }"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 transition-colors">
                                    <span x-text="deleting ? 'Deleting...' : 'Delete'">Delete</span>
                                </button>
                            </form>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="checkDns(@js($account))"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/20 active:scale-[0.985] transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>DNS</span>
                            </button>
                            <form method="POST" action="{{ route('smtp-accounts.test', $account->id) }}"
                                  x-data="{ testing: false }" @submit="if(testing){ $event.preventDefault(); return false; } testing = true;">
                                @csrf
                                <button type="submit" :disabled="testing"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-[#121622] hover:bg-slate-50 dark:hover:bg-white/[0.04] border border-slate-200/80 dark:border-white/[0.08] shadow-xs active:scale-[0.985] disabled:opacity-60 transition-colors">
                                    <svg x-show="testing" x-cloak class="w-3 h-3 animate-spin text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                    <span x-show="!testing">Test</span>
                                    <span x-show="testing" x-cloak>Testing…</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full">
                    <x-empty-state
                        icon="relay"
                        eyebrow="Deliverability Foundation"
                        title="Connect your first sending relay"
                        description="Add an SMTP relay (SendGrid, Mailgun, Amazon SES, Postmark, or custom SMTP) to start sending broadcasts with automatic reputation balancing."
                        actionText="Connect Relay &rarr;"
                        actionUrl="#"
                        @click.prevent="openAdd()"
                    />
                </div>
            @endforelse
        </div>

        {{-- Add / Edit Modal --}}
        <x-modal x-show="modalOpen" @close-modal="modalOpen = false" alpine-title="isEditing ? 'Edit SMTP Relay' : 'Connect SMTP Relay'">
            <form :action="formAction" method="POST" class="space-y-4" @submit="if(saving){ $event.preventDefault(); return false; } saving = true;">
                @csrf
                <template x-if="isEditing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-100 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-900/20" role="alert">
                        <p class="text-sm font-medium text-rose-800 dark:text-rose-300">Please fix the following:</p>
                        <ul class="mt-2 list-disc pl-5 text-sm text-rose-700 dark:text-rose-400">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label class="input-label">Relay Name / Label</label>
                    <input type="text" name="name" x-model="formData.name" required class="input" placeholder="e.g. Primary SES / SendGrid">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="input-label">SMTP Host</label>
                        <input type="text" name="host" x-model="formData.host" required class="input font-mono text-sm" placeholder="smtp.sendgrid.net">
                    </div>
                    <div>
                        <label class="input-label">Port</label>
                        <input type="number" name="port" x-model="formData.port" required class="input font-mono text-sm" placeholder="587">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="input-label">Encryption</label>
                        <select name="encryption" x-model="formData.encryption" class="input">
                            <option value="tls">TLS (STARTTLS - recommended)</option>
                            <option value="ssl">SSL (Port 465)</option>
                            <option value="none">None (Plaintext)</option>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Daily Limit</label>
                        <input type="number" name="daily_limit" x-model="formData.daily_limit" class="input tabular-nums" placeholder="10000">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="input-label">Username</label>
                        <input type="text" name="username" x-model="formData.username" class="input font-mono text-sm" placeholder="apikey">
                    </div>
                    <div>
                        <label class="input-label">Password / API Key</label>
                        <input type="password" name="password" class="input" :placeholder="isEditing ? 'Leave blank to keep unchanged' : '••••••••'">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="input-label">Default From Name</label>
                        <input type="text" name="from_name" x-model="formData.from_name" required class="input" placeholder="Acme Team">
                    </div>
                    <div>
                        <label class="input-label">Default From Email</label>
                        <input type="email" name="from_email" x-model="formData.from_email" required class="input font-mono text-sm" placeholder="newsletter@acme.com">
                    </div>
                </div>

                {{-- Warm-up Mode and Rate Limiting --}}
                <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                🔥 Gradual Warmup Protection
                            </span>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Gradually ramps daily volume over 14 days to build sender trust with Gmail and Yahoo (Day 1: 50, Day 7: 2,000).</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_warmup" value="0">
                            <input type="checkbox" name="is_warmup" value="1" x-model="formData.is_warmup" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                        </label>
                    </div>

                    <div x-show="formData.is_warmup" x-transition class="grid grid-cols-2 gap-4 pt-2 border-t border-amber-500/10">
                        <div>
                            <label class="input-label text-[11px]">Warmup Schedule Day</label>
                            <input type="number" name="warmup_day" min="1" max="365" x-model="formData.warmup_day" class="input py-1 text-xs tabular-nums">
                            <p class="text-[10px] text-slate-400 mt-0.5">Day 1: 50 · Day 2: 100 · Day 7: 2,000 · Day 9: 5,000.</p>
                        </div>
                        <div>
                            <label class="input-label text-[11px]">Max Rate (Sends / Sec)</label>
                            <input type="number" name="max_rate_per_second" min="1" max="100" x-model="formData.max_rate_per_second" class="input py-1 text-xs tabular-nums" placeholder="Uncapped">
                            <p class="text-[10px] text-slate-400 mt-0.5">Smooths sending cadence to prevent ISP rate limits.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                    <x-button type="button" variant="ghost" @click="modalOpen = false">Cancel</x-button>
                    <x-button type="submit" variant="primary" ::disabled="saving">
                        <svg x-show="saving" x-cloak class="w-4 h-4 animate-spin mr-1.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        <span x-text="saving ? 'Saving…' : (isEditing ? 'Update Relay' : 'Save Relay')"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>

        {{-- DNS Diagnostic Sentinel Modal --}}
        <div x-show="dnsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.away="dnsModalOpen = false" class="card max-w-xl w-full p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-white/[0.06] mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Domain Authentication Check</h3>
                            <p class="text-[11px] text-slate-400 font-mono" x-text="selectedAccount ? selectedAccount.from_email : ''"></p>
                        </div>
                    </div>
                    <button type="button" @click="dnsModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Loading state --}}
                <div x-show="dnsLoading" class="py-12 text-center space-y-3">
                    <svg class="w-8 h-8 animate-spin text-indigo-600 mx-auto" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <p class="text-xs text-slate-500 font-medium">Querying authoritative DNS records (SPF, DMARC, MX)...</p>
                </div>

                {{-- Report details --}}
                <div x-show="!dnsLoading && dnsData" class="space-y-4">
                    {{-- Status Banner --}}
                    <div class="p-3.5 rounded-xl border flex items-center justify-between"
                         :class="{
                             'bg-emerald-50/50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-300': dnsData?.status === 'pass',
                             'bg-amber-50/50 border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/20 dark:text-amber-300': dnsData?.status === 'warning',
                             'bg-rose-50/50 border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/20 dark:text-rose-300': dnsData?.status === 'fail'
                         }">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider" x-text="dnsData?.status === 'pass' ? 'Domain Authenticated & Ready' : (dnsData?.status === 'warning' ? 'Minor DNS Optimizations Recommended' : 'Action Required: Incomplete DNS Setup')"></span>
                            <p class="text-[11px] mt-0.5 opacity-90 font-mono" x-text="'Target Domain: ' + (dnsData?.domain || '')"></p>
                        </div>
                    </div>

                    {{-- SPF Record Card --}}
                    <div class="card p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full" :class="dnsData?.spf?.valid ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                SPF Authentication
                            </span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full" :class="dnsData?.spf?.valid ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'" x-text="dnsData?.spf?.valid ? 'Configured' : 'Missing'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="dnsData?.spf?.advisory"></p>
                        <template x-if="dnsData?.spf?.record">
                            <div class="p-2 rounded-lg bg-slate-100 dark:bg-slate-900 font-mono text-[10px] text-slate-700 dark:text-slate-300 break-all select-all" x-text="dnsData?.spf?.record"></div>
                        </template>
                    </div>

                    {{-- DMARC Record Card --}}
                    <div class="card p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full" :class="dnsData?.dmarc?.valid ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                DMARC Compliance (Gmail/Yahoo Mandate)
                            </span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full" :class="dnsData?.dmarc?.valid ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'" x-text="dnsData?.dmarc?.valid ? ('Policy: ' + dnsData?.dmarc?.policy) : 'Missing'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="dnsData?.dmarc?.advisory"></p>
                        <template x-if="dnsData?.dmarc?.record">
                            <div class="p-2 rounded-lg bg-slate-100 dark:bg-slate-900 font-mono text-[10px] text-slate-700 dark:text-slate-300 break-all select-all" x-text="dnsData?.dmarc?.record"></div>
                        </template>
                    </div>

                    {{-- MX Record Card --}}
                    <div class="card p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full" :class="dnsData?.mx?.valid ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                MX Inbound Routing
                            </span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full" :class="dnsData?.mx?.valid ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'" x-text="dnsData?.mx?.valid ? 'Active' : 'Unresolved'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="dnsData?.mx?.advisory"></p>
                    </div>

                    {{-- Recommendations --}}
                    <template x-if="dnsData?.recommendations && dnsData.recommendations.length > 0">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.06] space-y-1.5">
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white">Recommendations</h4>
                            <ul class="list-disc list-inside text-[11px] text-slate-500 dark:text-slate-400 space-y-1">
                                <template x-for="(rec, idx) in dnsData.recommendations" :key="idx">
                                    <li x-text="rec"></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
