<x-layouts.admin title="Settings" subtitle="Changes take effect immediately — no deploy required.">
    {{-- Header Action & Warning Bar --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-amber-500/20 bg-amber-500/10 text-amber-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-semibold tracking-tight text-white">Platform Control Registry</h2>
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-mono font-bold text-amber-300">
                        Super Admin Only
                    </span>
                </div>
                <p class="text-xs text-slate-400">Runtime environment overrides for payments, security parameters, and platform branding.</p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-8 pb-16">
        @csrf
        @method('PUT')

        @foreach($groups as $groupKey => $groupLabel)
            @php $fields = array_filter($schema, fn ($m) => $m['group'] === $groupKey); @endphp

            <section class="rounded-2xl border border-white/[0.08] bg-[#0a0a12]/90 shadow-xl backdrop-blur-xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-white/[0.08] bg-white/[0.02] px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-semibold text-white">{{ $groupLabel }}</h2>
                    </div>

                    @if(in_array($groupKey, ['paystack', 'stripe'], true))
                        @php $gateway = $gateways[$groupKey] ?? null; @endphp
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-[10px] font-mono font-bold uppercase tracking-wider',
                            'bg-emerald-500/15 text-emerald-400 border border-emerald-500/20' => $gateway?->isConfigured(),
                            'bg-white/[0.06] text-slate-400 border border-white/10' => ! $gateway?->isConfigured(),
                        ])>
                            {{ $gateway?->isConfigured() ? 'Live at checkout' : 'Not configured' }}
                        </span>
                    @endif
                </div>

                <div class="divide-y divide-white/[0.04] p-6 space-y-6">
                    @foreach($fields as $key => $meta)
                        @php $field = str_replace('.', '__', $key); $value = $values[$key] ?? null; @endphp

                        <div class="grid grid-cols-1 gap-2 pt-6 first:pt-0 sm:grid-cols-3 sm:gap-6">
                            <div class="sm:pt-1">
                                <label for="{{ $field }}" class="block text-sm font-medium text-white">
                                    {{ $meta['label'] }}
                                </label>
                                <code class="mt-1 block text-[11px] font-mono text-slate-500">{{ $key }}</code>
                            </div>

                            <div class="sm:col-span-2 space-y-2">
                                @if($meta['type'] === 'bool')
                                    <div class="flex items-center gap-3">
                                        <input type="hidden" name="settings[{{ $field }}]" value="0">
                                        <label class="relative inline-flex cursor-pointer items-center">
                                            <input id="{{ $field }}" type="checkbox" name="settings[{{ $field }}]" value="1"
                                                   @checked((bool) $value) class="peer sr-only">
                                            <div class="peer h-6 w-11 rounded-full bg-white/10 border border-white/10 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all after:content-[''] peer-checked:bg-amber-500 peer-checked:border-amber-400 peer-checked:after:translate-x-full peer-focus:ring-2 peer-focus:ring-amber-500/50"></div>
                                        </label>
                                        <span class="text-xs text-slate-400">
                                            {{ (bool) $value ? 'Enabled' : 'Disabled' }}
                                        </span>
                                    </div>
                                @elseif($meta['type'] === 'secret')
                                    <div class="space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <div class="relative flex-1 min-w-[240px]">
                                                <input id="{{ $field }}" type="password" name="settings[{{ $field }}]"
                                                       autocomplete="new-password"
                                                       placeholder="{{ $value['set'] ? 'Leave blank to keep the current key' : 'Not set' }}"
                                                       class="w-full rounded-xl border-0 bg-white/[0.04] px-3.5 py-2.5 font-mono text-sm text-white ring-1 ring-white/10 placeholder:text-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-amber-500/60">
                                            </div>
                                            @if($value['set'])
                                                <code class="rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2 font-mono text-xs text-amber-300">
                                                    {{ $value['preview'] }}
                                                </code>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <input id="{{ $field }}" type="{{ $meta['type'] === 'int' ? 'number' : 'text' }}"
                                           name="settings[{{ $field }}]" value="{{ $value }}"
                                           class="w-full rounded-xl border-0 bg-white/[0.04] px-3.5 py-2.5 text-sm text-white ring-1 ring-white/10 placeholder:text-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-amber-500/60">
                                @endif

                                @if($meta['help'])
                                    <p class="text-xs leading-relaxed text-slate-400">{{ $meta['help'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if($groupKey === 'system_mail')
                        <div class="mt-6 pt-6 border-t border-white/[0.06] space-y-4" x-data="{
                            testing: false,
                            testResult: null,
                            testEmail: '{{ auth('admin')->user()?->email ?? 'admin@elitesender.app' }}',
                            applyPreset(preset) {
                                const hostInput = document.getElementById('system__mail__host');
                                const portInput = document.getElementById('system__mail__port');
                                const encInput = document.getElementById('system__mail__encryption');
                                const driverInput = document.getElementById('system__mail__driver');
                                const presetInput = document.getElementById('system__mail__preset');

                                if (driverInput) driverInput.value = 'managed';
                                if (presetInput) presetInput.value = preset;

                                if (preset === 'amazon_ses') {
                                    if (hostInput) hostInput.value = 'email-smtp.us-east-1.amazonaws.com';
                                    if (portInput) portInput.value = '587';
                                    if (encInput) encInput.value = 'tls';
                                } else if (preset === 'postmark') {
                                    if (hostInput) hostInput.value = 'smtp.postmarkapp.com';
                                    if (portInput) portInput.value = '587';
                                    if (encInput) encInput.value = 'tls';
                                } else if (preset === 'resend') {
                                    if (hostInput) hostInput.value = 'smtp.resend.com';
                                    if (portInput) portInput.value = '465';
                                    if (encInput) encInput.value = 'ssl';
                                } else if (preset === 'brevo') {
                                    if (hostInput) hostInput.value = 'smtp-relay.brevo.com';
                                    if (portInput) portInput.value = '587';
                                    if (encInput) encInput.value = 'tls';
                                }
                            }
                        }">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">1-Click Provider Presets</span>
                                <p class="text-xs text-slate-500 mt-0.5">Click a provider to auto-fill recommended host, port, and TLS encryption parameters.</p>
                                <div class="flex flex-wrap items-center gap-2 mt-2.5">
                                    <button type="button" @click="applyPreset('amazon_ses')" class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.03] hover:bg-white/[0.08] text-xs font-semibold text-slate-300 transition">
                                        Amazon SES
                                    </button>
                                    <button type="button" @click="applyPreset('postmark')" class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.03] hover:bg-white/[0.08] text-xs font-semibold text-slate-300 transition">
                                        Postmark
                                    </button>
                                    <button type="button" @click="applyPreset('resend')" class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.03] hover:bg-white/[0.08] text-xs font-semibold text-slate-300 transition">
                                        Resend
                                    </button>
                                    <button type="button" @click="applyPreset('brevo')" class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.03] hover:bg-white/[0.08] text-xs font-semibold text-slate-300 transition">
                                        Brevo / Sendinblue
                                    </button>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-white/[0.04] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="flex-1">
                                    <h3 class="text-sm font-semibold text-white">Live System Mail Delivery Test</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">Dispatches a live verification test email through the configured system credentials to test SMTP handshake &amp; latency.</p>
                                    <div x-show="testResult" class="mt-2 text-xs font-mono" x-cloak>
                                        <template x-if="testResult?.success">
                                            <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-3 text-emerald-400 font-semibold flex items-center gap-2">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                <span x-text="testResult.message"></span>
                                            </div>
                                        </template>
                                        <template x-if="testResult && !testResult?.success">
                                            <div class="rounded-xl border border-rose-500/20 bg-rose-500/10 p-3 text-rose-400 font-semibold flex items-center gap-2">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                <span x-text="testResult.message || 'SMTP delivery failed'"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="email" x-model="testEmail" placeholder="your-email@domain.com"
                                           class="rounded-xl border-0 bg-white/[0.04] px-3 py-2 text-xs text-white ring-1 ring-white/10 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/60 w-52 font-mono">
                                    <button type="button" @click="
                                        testing = true;
                                        testResult = null;
                                        fetch('{{ route('admin.settings.test-system-mail') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                'Accept': 'application/json'
                                            },
                                            body: JSON.stringify({ email: testEmail })
                                        })
                                        .then(r => r.json().then(data => ({ ok: r.ok, data })))
                                        .then(res => { testResult = res.data; })
                                        .catch(err => { testResult = { success: false, message: err.message }; })
                                        .finally(() => { testing = false; });
                                    " :disabled="testing || !testEmail" class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-500/20 transition-all cursor-pointer disabled:opacity-50">
                                        <svg x-show="testing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                        <span x-show="!testing">⚡ Send Test Email</span>
                                        <span x-show="testing" x-cloak>Testing Handshake...</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($groupKey === 'ai')
                        <div class="mt-6 pt-6 border-t border-white/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" x-data="{ testing: false, testResult: null }">
                            <div>
                                <h3 class="text-sm font-semibold text-white">Live OpenRouter Model Diagnostics</h3>
                                <p class="text-xs text-slate-400 mt-0.5">Discovers available free models (:free), verifies your API key, and benchmarks latency.</p>
                                <div x-show="testResult" class="mt-2 text-xs font-mono" x-cloak>
                                    <template x-if="testResult?.success">
                                        <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-3 text-emerald-400 space-y-1">
                                            <div class="font-semibold flex items-center gap-1.5">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                <span x-text="testResult.message"></span>
                                            </div>
                                            <div class="text-[11px] text-emerald-300/80">
                                                Active Model: <code class="font-bold text-white" x-text="testResult.resolved_model"></code> · <span x-text="testResult.free_models_count + ' free models found'"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="testResult && !testResult?.success">
                                        <div class="rounded-xl border border-rose-500/20 bg-rose-500/10 p-3 text-rose-400 font-semibold flex items-center gap-1.5">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span x-text="testResult.error || 'Connection failed'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <button type="button" @click="
                                testing = true;
                                testResult = null;
                                fetch('{{ route('admin.settings.test-openrouter') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        'Accept': 'application/json'
                                    }
                                })
                                .then(r => r.json())
                                .then(data => { testResult = data; })
                                .catch(err => { testResult = { success: false, error: err.message }; })
                                .finally(() => { testing = false; });
                            " :disabled="testing" class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-500/20 transition-all">
                                <svg x-show="testing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                <span x-show="!testing">✨ Test API & Discover Free Models</span>
                                <span x-show="testing" x-cloak>Querying OpenRouter...</span>
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @endforeach

        {{-- Sticky Bottom Action Bar --}}
        <div class="sticky bottom-6 z-20 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-white/[0.12] bg-[#0c0c16]/95 p-4 shadow-2xl backdrop-blur-xl">
            <p class="text-xs text-slate-400">
                Values left empty automatically inherit the environment variables defined in <code class="rounded bg-white/10 px-1 py-0.5 text-slate-300 font-mono">.env</code>.
            </p>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-2.5 text-sm font-semibold text-slate-950 shadow-md transition hover:bg-amber-400 active:scale-[0.98]">
                <span>Save settings</span>
            </button>
        </div>
    </form>
</x-layouts.admin>
