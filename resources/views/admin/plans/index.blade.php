<x-layouts.admin title="Plans & Pricing" subtitle="Configure subscription tiers, minor-unit billing prices, and workspace resource quotas.">
    {{-- Top Guidance & Currency Notice --}}
    <div class="mb-6 rounded-2xl border border-amber-500/25 bg-gradient-to-r from-amber-500/[0.08] via-[#0E131F] to-[#0A0D14] p-5 shadow-[0_4px_24px_-4px_rgba(245,158,11,0.08)]">
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-amber-400/30 bg-amber-500/15 text-amber-400 shadow-xs">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-white uppercase tracking-wider">Minor Units Billing Engine</h3>
                    <span class="neo-chip text-[10px] font-mono font-bold bg-amber-400/15 text-amber-300 border border-amber-400/30">
                        ZERO-FLOAT PRECISION
                    </span>
                </div>
                <p class="mt-1 text-xs leading-relaxed text-slate-300">
                    Prices are stored in integer <strong>minor units</strong> (kobo for NGN, cents for USD) to guarantee zero floating-point rounding errors across gateways.
                    For example, <code class="rounded bg-black/40 border border-amber-500/30 px-1.5 py-0.5 font-mono text-amber-300 font-bold">1200000</code> represents <strong>₦12,000.00</strong>, and <code class="rounded bg-black/40 border border-amber-500/30 px-1.5 py-0.5 font-mono text-amber-300 font-bold">1500</code> represents <strong>$15.00</strong>.
                    Leave price empty for custom/quote-only plans. Leave quota limits empty for unlimited access.
                </p>
            </div>
        </div>
    </div>

    {{-- Create Plan Accordion Drawer --}}
    <div x-data="{ creating: false, ngn: '', usd: '' }" class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <button type="button" @click="creating = !creating"
                    class="neo-btn bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-bold text-xs sm:text-sm py-2.5 px-5 shadow-[0_1px_0_rgba(255,255,255,0.3)_inset,0_4px_16px_rgba(245,158,11,0.25)] border border-amber-300/40 inline-flex items-center gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4 transition-transform duration-200" :class="{ 'rotate-45': creating }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span x-text="creating ? 'Cancel New Plan Form' : 'Create New Subscription Tier &rarr;'">Create New Subscription Tier &rarr;</span>
            </button>
            <span class="neo-chip text-xs text-amber-300 font-mono font-bold bg-amber-950/40 border-amber-500/30 self-start sm:self-auto">
                {{ $plans->count() }} REGISTERED {{ Str::plural('TIER', $plans->count()) }}
            </span>
        </div>

        <form x-show="creating" x-cloak x-collapse method="POST" action="{{ route('admin.plans.store') }}"
              class="mt-5 rounded-2xl border border-amber-500/30 bg-[#0E131F] p-6 shadow-[0_12px_36px_-8px_rgba(0,0,0,0.5)]">
            @csrf
            <div class="border-b border-white/[0.08] pb-4">
                <h2 class="text-base font-bold text-white uppercase tracking-tight">Create a Subscription Tier</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-400">
                    New tiers start hidden (private) by default so you can verify rates before publishing to customer workspaces.
                </p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Code --}}
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Plan Code (Identifier)</label>
                    <input name="code" required pattern="[a-z0-9_-]+" placeholder="e.g. agency_tier"
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    <p class="mt-1 text-[11px] text-slate-500">Lowercase letters, numbers, dashes, underscores.</p>
                </div>

                {{-- Name --}}
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Display Name</label>
                    <input name="name" required maxlength="60" placeholder="e.g. Agency Pro"
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 text-sm font-semibold text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                </div>

                {{-- Price NGN --}}
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Price NGN (kobo)</label>
                    <input name="price_ngn" type="number" min="0" x-model="ngn" placeholder="e.g. 1200000"
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    <div class="mt-1.5 text-[11px] font-mono text-amber-300 font-medium">
                        <template x-if="ngn && ngn > 0">
                            <span>Preview: ₦<span x-text="(parseFloat(ngn)/100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
                        </template>
                        <template x-if="!ngn || ngn === ''">
                            <span class="text-slate-500">Quote-only / Custom</span>
                        </template>
                    </div>
                </div>

                {{-- Price USD --}}
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Price USD (cents)</label>
                    <input name="price_usd" type="number" min="0" x-model="usd" placeholder="e.g. 1500"
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    <div class="mt-1.5 text-[11px] font-mono text-emerald-400 font-medium">
                        <template x-if="usd && usd > 0">
                            <span>Preview: $<span x-text="(parseFloat(usd)/100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
                        </template>
                        <template x-if="!usd || usd === ''">
                            <span class="text-slate-500">Quote-only / Custom</span>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Annual Billing & Discount Configuration --}}
            <div class="mt-6 border-t border-white/[0.08] pt-4" x-data="{ discountPercent: 20, customAnnualUsd: '', customAnnualNgn: '' }">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Annual Billing &amp; Discount Configuration</span>
                        <p class="text-[11px] text-slate-400 mt-0.5">Automate 12-month billing with custom discounts or set exact minor-unit annual prices.</p>
                    </div>
                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                        12-MONTH ENGINE
                    </span>
                </div>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Annual Discount %</label>
                        <input name="features[annual_discount_percent]" type="number" min="0" max="90" x-model="discountPercent"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        <p class="mt-1 text-[10px] text-slate-500">Default: 20%. Automatically computes annual price from monthly rate.</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Override Annual USD (cents)</label>
                        <input name="features[annual_price_usd]" type="number" min="0" x-model="customAnnualUsd" placeholder="Leave empty for auto-discount"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        <p class="mt-1 text-[10px] text-slate-500">Optional exact price. E.g. 29000 = $290.00/yr.</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Override Annual NGN (kobo)</label>
                        <input name="features[annual_price_ngn]" type="number" min="0" x-model="customAnnualNgn" placeholder="Leave empty for auto-discount"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        <p class="mt-1 text-[10px] text-slate-500">Optional exact price. E.g. 24000000 = ₦240,000.00/yr.</p>
                    </div>
                </div>
            </div>

            {{-- Limits Grid --}}
            <div class="mt-6 border-t border-white/[0.08] pt-4">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Core Resource Quota Limits</span>
                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach(['contacts' => 'Contacts Quota', 'emails_per_month' => 'Emails / Month', 'smtp_accounts' => 'SMTP Relays', 'users' => 'Team Seats'] as $key => $label)
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-400">{{ $label }}</label>
                            <input name="limits[{{ $key }}]" type="number" min="0" placeholder="Unlimited"
                                   class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        </div>
                    @endforeach
                </div>

                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mt-4 block">Advanced Automation &amp; Integration Quotas</span>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Automations</label>
                        <input name="limits[automations_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Steps / Auto</label>
                        <input name="limits[automation_steps_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Webhooks</label>
                        <input name="limits[webhooks_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Lead Forms</label>
                        <input name="limits[lead_forms_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">API Tokens</label>
                        <input name="limits[api_tokens_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">CSV Max Rows</label>
                        <input name="limits[csv_max_rows]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Tracking Domains</label>
                        <input name="limits[tracking_domains_max]" type="number" min="0" placeholder="Unlimited"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>
                </div>
            </div>

            {{-- Feature Entitlements & AI Configuration --}}
            <div class="mt-6 border-t border-white/[0.08] pt-4" x-data="{ aiEnabled: true, byokEnabled: false, aiTier: 'low' }">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Feature Entitlements & AI Tiers</span>
                <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[ai_deliverability]" value="1" x-model="aiEnabled"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">✨ AI Deliverability Copilot</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Unlocks Grade A+ spam scorer, auto-scrubber, and subject A/B generation.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[ai_byok]" value="1" x-model="byokEnabled"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">🔑 BYOK Included</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Subscribers can use their own OpenRouter API key without an add-on.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="mb-1 block text-xs font-bold uppercase text-slate-300">AI Tier / Quota Level</label>
                        <select name="features[ai_level]" x-model="aiTier"
                                class="w-full rounded-xl border border-white/[0.1] bg-[#141B2D] px-3.5 py-2 text-xs font-medium text-white shadow-xs focus:outline-none focus:border-amber-400/60">
                            <option value="none" class="bg-slate-900 text-white">None (AI Disabled)</option>
                            <option value="low" class="bg-slate-900 text-white">Low Tier (10/mo · 1/draft)</option>
                            <option value="medium" class="bg-slate-900 text-white">Medium Tier (50/mo · 3/draft)</option>
                            <option value="high" class="bg-slate-900 text-white">High Tier (200/mo · 10/draft)</option>
                            <option value="extra_high" class="bg-slate-900 text-white">Extra High Tier (1,000/mo · 50/draft)</option>
                            <option value="unlimited" class="bg-slate-900 text-white">Unlimited Runs</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 rounded-xl bg-white/[0.02] p-3 border border-white/[0.08]" x-show="aiEnabled && aiTier !== 'none'">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Custom Monthly AI Limit (runs / mo)</label>
                        <input name="limits[ai_optimizations_monthly]" type="number" min="0" placeholder="Default for selected tier"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-xs text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        <p class="mt-1 text-[10px] text-slate-500">Overrides tier default. Leave blank to inherit tier default.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-400">Custom Per-Campaign Limit (runs / campaign)</label>
                        <input name="limits[ai_optimizations_per_campaign]" type="number" min="0" placeholder="Default for selected tier"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-xs text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        <p class="mt-1 text-[10px] text-slate-500">Overrides tier default. Leave blank to inherit tier default.</p>
                    </div>
                </div>

                {{-- Additional Competitive Capabilities --}}
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mt-4 block">Advanced Deliverability &amp; Infrastructure Switches</span>
                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[automation_webhooks]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">⚡ Outgoing Automation Webhooks</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Allow webhook action steps inside visual automations.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[white_label_forms]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">🏷️ White-Label Forms</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Remove EliteSender branding badges from lead capture forms.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[smtp_smart_routing]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">🔀 Smart Relay Routing</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Route sends dynamically across multiple SMTP relays based on health.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[smtp_warmup_schedules]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">📈 Automated Warmup Schedules</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Gradual send-volume ramping schedules for brand-new domains and relays.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[imap_bounce_listener]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">📬 IMAP Bounce &amp; FBL Listener</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Direct IMAP mailbox polling for asynchronous bounce and complaint parsing.</p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="features[mpp_filtering]" value="1"
                                   class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                            <span class="text-xs font-bold text-white">🛡️ Apple MPP Privacy Filter</span>
                        </label>
                        <p class="text-[11px] font-medium text-slate-400 mt-1">Separate Apple Mail Privacy Protection fake opens from authentic human reads.</p>
                    </div>
                </div>
            </div>

            {{-- Description & Sort Order --}}
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div class="sm:col-span-3">
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Plan Description</label>
                    <input name="description" maxlength="255" placeholder="Summary of who this tier is designed for..."
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Sort Order</label>
                    <input name="sort_order" type="number" min="0" max="999" value="0"
                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 text-sm text-white font-mono focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-white/[0.08] pt-4">
                <button type="button" @click="creating = false"
                        class="neo-btn bg-white/[0.05] hover:bg-white/[0.08] text-slate-300 border border-white/[0.1] px-4 py-2 text-xs font-semibold shadow-xs">
                    Cancel
                </button>
                <button type="submit" class="neo-btn bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-bold px-6 py-2 text-sm shadow-[0_1px_0_rgba(255,255,255,0.3)_inset,0_4px_16px_rgba(245,158,11,0.25)] border border-amber-300/40">
                    Create Plan Tier &rarr;
                </button>
            </div>
        </form>
    </div>

    {{-- Plans List --}}
    <div class="space-y-6">
        @foreach($plans as $plan)
            <div x-data="{
                ngn: '{{ $plan->price_ngn }}',
                usd: '{{ $plan->price_usd }}',
                aiEnabled: {{ ($plan->features['ai_deliverability'] ?? false) ? 'true' : 'false' }},
                byokEnabled: {{ ($plan->features['ai_byok'] ?? false) ? 'true' : 'false' }},
                aiTier: '{{ $plan->aiLevel() }}',
                discountPercent: {{ $plan->annualDiscountPercent() }},
                customAnnualUsd: '{{ ($plan->features['annual_price_usd'] ?? '') }}',
                customAnnualNgn: '{{ ($plan->features['annual_price_ngn'] ?? '') }}'
            }"
                 class="rounded-2xl border border-white/[0.08] bg-[#0E131F] p-6 shadow-[0_4px_20px_rgba(0,0,0,0.3)] transition hover:border-amber-500/30">
                <form method="POST" action="{{ route('admin.plans.update', $plan->id) }}">
                    @csrf
                    @method('PUT')

                    {{-- Plan Header --}}
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-white/[0.08] pb-4">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-xl font-bold text-white tracking-tight">{{ $plan->name }}</h2>
                                <code class="neo-chip rounded-lg bg-amber-400/15 border-amber-400/30 px-2 py-0.5 text-xs font-mono font-bold text-amber-300">{{ $plan->code }}</code>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                <span class="font-medium text-slate-200 tabular-nums">{{ $plan->subscriptions_count }} active subscription(s)</span>
                                <span>·</span>
                                @if(! $plan->is_active)
                                    <span class="neo-chip bg-rose-500/15 text-rose-300 border-rose-500/30 text-[10px] font-bold uppercase tracking-wider">Archived</span>
                                @elseif(! $plan->is_public)
                                    <span class="neo-chip bg-amber-500/15 text-amber-300 border-amber-500/30 text-[10px] font-bold uppercase tracking-wider">Hidden from customers</span>
                                @else
                                    <span class="neo-chip bg-emerald-500/15 text-emerald-300 border-emerald-500/30 text-[10px] font-bold uppercase tracking-wider">Live in catalog</span>
                                @endif
                            </div>
                        </div>

                        {{-- Status Toggles --}}
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="is_active" value="1" @checked($plan->is_active)
                                       class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                <span class="text-xs font-bold uppercase text-slate-300">Active</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="is_public" value="1" @checked($plan->is_public)
                                       class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                <span class="text-xs font-bold uppercase text-slate-300">Public</span>
                            </label>
                        </div>
                    </div>

                    {{-- Form Fields --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {{-- Name --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Display Name</label>
                            <input type="text" name="name" value="{{ $plan->name }}" required maxlength="60"
                                   class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 text-sm font-semibold text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        </div>

                        {{-- Price NGN with Live Minor Unit Preview --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Price NGN (kobo)</label>
                            <input type="number" name="price_ngn" value="{{ $plan->price_ngn }}" min="0" x-model="ngn"
                                   class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            <div class="mt-1.5 text-[11px] font-mono text-amber-300 font-medium">
                                <template x-if="ngn && ngn > 0">
                                    <span>Preview: ₦<span x-text="(parseFloat(ngn)/100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
                                </template>
                                <template x-if="!ngn || ngn === ''">
                                    <span class="text-slate-500">Quote-only / Custom</span>
                                </template>
                            </div>
                        </div>

                        {{-- Price USD with Live Minor Unit Preview --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Price USD (cents)</label>
                            <input type="number" name="price_usd" value="{{ $plan->price_usd }}" min="0" x-model="usd"
                                   class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            <div class="mt-1.5 text-[11px] font-mono text-emerald-400 font-medium">
                                <template x-if="usd && usd > 0">
                                    <span>Preview: $<span x-text="(parseFloat(usd)/100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
                                </template>
                                <template x-if="!usd || usd === ''">
                                    <span class="text-slate-500">Quote-only / Custom</span>
                                </template>
                            </div>
                        </div>

                        {{-- Sort Order --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Catalog Sort Order</label>
                            <input type="number" name="sort_order" value="{{ $plan->sort_order }}" min="0" max="999"
                                   class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 font-mono text-sm text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                        </div>
                    </div>

                    {{-- Annual Billing & Discount Configuration --}}
                    <div class="mt-6 border-t border-white/[0.08] pt-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Annual Billing &amp; Discount Configuration</span>
                                <p class="text-[11px] text-slate-400 mt-0.5">Automate 12-month billing with custom discounts or set exact minor-unit annual prices.</p>
                            </div>
                            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                12-MONTH ENGINE
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Annual Discount %</label>
                                <input name="features[annual_discount_percent]" type="number" min="0" max="90" x-model="discountPercent"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                <div class="mt-1.5 text-[11px] font-mono text-slate-400">
                                    <template x-if="usd && usd > 0 && (!customAnnualUsd || customAnnualUsd === '')">
                                        <span class="text-emerald-400">
                                            Calculated USD: $<span x-text="((parseFloat(usd) * 12 * (1 - (discountPercent || 20) / 100)) / 100).toFixed(2)"></span>/yr
                                            ($<span x-text="((parseFloat(usd) * (1 - (discountPercent || 20) / 100)) / 100).toFixed(2)"></span>/mo)
                                        </span>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Override Annual USD (cents)</label>
                                <input name="features[annual_price_usd]" type="number" min="0" x-model="customAnnualUsd" placeholder="Leave empty for auto-discount"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                <div class="mt-1.5 text-[11px] font-mono text-slate-400">
                                    <template x-if="customAnnualUsd && customAnnualUsd > 0">
                                        <span class="text-emerald-400">Fixed: $<span x-text="(parseFloat(customAnnualUsd)/100).toFixed(2)"></span>/yr</span>
                                    </template>
                                    <template x-if="!customAnnualUsd || customAnnualUsd === ''">
                                        <span>Using {{ $plan->annualDiscountPercent() }}% discount</span>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Override Annual NGN (kobo)</label>
                                <input name="features[annual_price_ngn]" type="number" min="0" x-model="customAnnualNgn" placeholder="Leave empty for auto-discount"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 font-mono text-sm text-white placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                <div class="mt-1.5 text-[11px] font-mono text-slate-400">
                                    <template x-if="customAnnualNgn && customAnnualNgn > 0">
                                        <span class="text-amber-300">Fixed: ₦<span x-text="(parseFloat(customAnnualNgn)/100).toLocaleString('en-US')"></span>/yr</span>
                                    </template>
                                    <template x-if="!customAnnualNgn || customAnnualNgn === ''">
                                        <span>Using {{ $plan->annualDiscountPercent() }}% discount</span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Limits Grid --}}
                    <div class="mt-6 border-t border-white/[0.08] pt-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Core Resource Quota Limits</span>
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach(['contacts' => 'Contacts Quota', 'emails_per_month' => 'Emails / Month', 'smtp_accounts' => 'SMTP Relays', 'users' => 'Team Seats'] as $key => $label)
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-400">{{ $label }}</label>
                                    <input type="number" name="limits[{{ $key }}]" value="{{ $plan->limit($key) }}" min="0" placeholder="Unlimited"
                                           class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                </div>
                            @endforeach
                        </div>

                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mt-4 block">Advanced Automation &amp; Integration Quotas</span>
                        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Automations</label>
                                <input type="number" name="limits[automations_max]" value="{{ $plan->limit('automations_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Steps / Auto</label>
                                <input type="number" name="limits[automation_steps_max]" value="{{ $plan->limit('automation_steps_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Webhooks</label>
                                <input type="number" name="limits[webhooks_max]" value="{{ $plan->limit('webhooks_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Lead Forms</label>
                                <input type="number" name="limits[lead_forms_max]" value="{{ $plan->limit('lead_forms_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">API Tokens</label>
                                <input type="number" name="limits[api_tokens_max]" value="{{ $plan->limit('api_tokens_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">CSV Max Rows</label>
                                <input type="number" name="limits[csv_max_rows]" value="{{ $plan->limit('csv_max_rows') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Tracking Domains</label>
                                <input type="number" name="limits[tracking_domains_max]" value="{{ $plan->limit('tracking_domains_max') }}" min="0" placeholder="Unlimited"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-sm text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                            </div>
                        </div>
                    </div>

                    {{-- Feature Entitlements & AI Configuration --}}
                    <div class="mt-6 border-t border-white/[0.08] pt-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Feature Entitlements & AI Tiers</span>
                        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[ai_deliverability]" value="1" x-model="aiEnabled"
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">✨ AI Deliverability Copilot</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Unlocks Grade A+ spam scorer, auto-scrubber, and subject A/B generation.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[ai_byok]" value="1" x-model="byokEnabled"
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">🔑 BYOK Included</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Subscribers can use their own OpenRouter API key without an add-on.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="mb-1 block text-xs font-bold uppercase text-slate-300">AI Tier / Quota Level</label>
                                <select name="features[ai_level]" x-model="aiTier"
                                        class="w-full rounded-xl border border-white/[0.1] bg-[#141B2D] px-3.5 py-2 text-xs font-medium text-white shadow-xs focus:outline-none focus:border-amber-400/60">
                                    <option value="none" class="bg-slate-900 text-white">None (AI Disabled)</option>
                                    <option value="low" class="bg-slate-900 text-white">Low Tier (10/mo · 1/draft)</option>
                                    <option value="medium" class="bg-slate-900 text-white">Medium Tier (50/mo · 3/draft)</option>
                                    <option value="high" class="bg-slate-900 text-white">High Tier (200/mo · 10/draft)</option>
                                    <option value="extra_high" class="bg-slate-900 text-white">Extra High Tier (1,000/mo · 50/draft)</option>
                                    <option value="unlimited" class="bg-slate-900 text-white">Unlimited Runs</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 rounded-xl bg-white/[0.02] p-3 border border-white/[0.08]" x-show="aiEnabled && aiTier !== 'none'">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Custom Monthly AI Limit (runs / mo)</label>
                                <input name="limits[ai_optimizations_monthly]" type="number" min="0"
                                       value="{{ $plan->limit('ai_optimizations_monthly') }}"
                                       placeholder="Default for selected tier"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-xs text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                <p class="mt-1 text-[10px] text-slate-500">Leave blank to inherit tier default.</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-400">Custom Per-Campaign Limit (runs / campaign)</label>
                                <input name="limits[ai_optimizations_per_campaign]" type="number" min="0"
                                       value="{{ $plan->limit('ai_optimizations_per_campaign') }}"
                                       placeholder="Default for selected tier"
                                       class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2 text-xs text-white font-mono placeholder:text-slate-500 focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                                <p class="mt-1 text-[10px] text-slate-500">Leave blank to inherit tier default.</p>
                            </div>
                        </div>

                        {{-- Additional Competitive Capabilities --}}
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mt-4 block">Advanced Deliverability &amp; Infrastructure Switches</span>
                        <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[automation_webhooks]" value="1" @checked($plan->hasFeature('automation_webhooks'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">⚡ Outgoing Automation Webhooks</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Allow webhook action steps inside visual automations.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[white_label_forms]" value="1" @checked($plan->hasFeature('white_label_forms'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">🏷️ White-Label Forms</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Remove EliteSender branding badges from lead capture forms.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[smtp_smart_routing]" value="1" @checked($plan->hasFeature('smtp_smart_routing'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">🔀 Smart Relay Routing</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Route sends dynamically across multiple SMTP relays based on health.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[smtp_warmup_schedules]" value="1" @checked($plan->hasFeature('smtp_warmup_schedules'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">📈 Automated Warmup Schedules</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Gradual send-volume ramping schedules for brand-new domains and relays.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[imap_bounce_listener]" value="1" @checked($plan->hasFeature('imap_bounce_listener'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">📬 IMAP Bounce &amp; FBL Listener</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Direct IMAP mailbox polling for asynchronous bounce and complaint parsing.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-white/[0.08] bg-white/[0.02]">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" name="features[mpp_filtering]" value="1" @checked($plan->hasFeature('mpp_filtering'))
                                           class="h-4 w-4 rounded border-amber-400/40 bg-slate-900 text-amber-500 focus:ring-amber-500 focus:ring-offset-0">
                                    <span class="text-xs font-bold text-white">🛡️ Apple MPP Privacy Filter</span>
                                </label>
                                <p class="text-[11px] font-medium text-slate-400 mt-1">Separate Apple Mail Privacy Protection fake opens from authentic human reads.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-bold uppercase text-slate-300">Description</label>
                        <input type="text" name="description" value="{{ $plan->description }}" maxlength="255"
                               class="w-full rounded-xl border border-white/[0.1] bg-white/[0.03] px-3.5 py-2.5 text-sm font-semibold text-white focus:bg-white/[0.06] focus:outline-none focus:border-amber-400/60 shadow-xs">
                    </div>

                    {{-- Actions Bar --}}
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-white/[0.08] pt-4">
                        <button type="submit" form="archive-{{ $plan->id }}"
                                class="neo-btn bg-white/[0.04] border border-rose-500/30 px-3.5 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-950/30 hover:border-rose-500/50 shadow-xs">
                            {{ $plan->subscriptions_count > 0 ? 'Archive Plan Tier' : 'Delete Plan Tier' }}
                        </button>

                        <button type="submit" class="neo-btn bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-bold px-6 py-2 text-sm shadow-[0_1px_0_rgba(255,255,255,0.3)_inset,0_4px_16px_rgba(245,158,11,0.25)] border border-amber-300/40">
                            Save {{ $plan->name }} &rarr;
                        </button>
                    </div>
                </form>

                {{-- Separate form for Archive/Delete to avoid invalid nested <form> --}}
                <form id="archive-{{ $plan->id }}" method="POST" action="{{ route('admin.plans.destroy', $plan->id) }}" class="hidden"
                      x-data="{ archiving: false }"
                      @submit="if(archiving){ $event.preventDefault(); return false; } if(!confirm('{{ $plan->subscriptions_count > 0
                          ? 'Archive '.$plan->name.'? Existing subscribers keep it; nobody new can choose it.'
                          : 'Delete '.$plan->name.' permanently?' }}')){ return false; } archiving = true;">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="reason" value="Archived from the plans page">
                </form>
            </div>
        @endforeach
    </div>
</x-layouts.admin>