@props([])

<template x-teleport="body">
    <div x-show="enterpriseModalOpen" x-cloak
         @keydown.escape.window="enterpriseModalOpen = false"
         class="fixed inset-0 z-[100] overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.outside="enterpriseModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative w-full max-w-xl rounded-3xl bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-white/10 p-6 sm:p-8 shadow-2xl"
             x-data="{
                 loading: false,
                 sent: false,
                 errorMsg: '',
                 form: {
                     name: '{{ auth()->user()?->name ?? '' }}',
                     email: '{{ auth()->user()?->email ?? '' }}',
                     company: '{{ auth()->user()?->tenant?->name ?? '' }}',
                     phone: '',
                     estimated_volume: '500k-2m',
                     primary_need: 'relay_architecture',
                     message: '',
                     website: ''
                 },
                 async submitInquiry() {
                     if (!this.form.name || !this.form.email || !this.form.estimated_volume) {
                         this.errorMsg = 'Please provide your name, work email, and volume requirements.';
                         return;
                     }
                     this.loading = true;
                     this.errorMsg = '';
                     try {
                         const res = await fetch('{{ route('enterprise.inquire') }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
                             },
                             body: JSON.stringify(this.form)
                         });
                         const data = await res.json();
                         if (!res.ok) {
                             this.errorMsg = data.message || 'Unable to submit inquiry. Please try again.';
                         } else {
                             this.sent = true;
                         }
                     } catch (err) {
                         this.errorMsg = 'Network error. Please try again or email sales@elitesender.app directly.';
                     } finally {
                         this.loading = false;
                     }
                 }
             }">

            {{-- Header --}}
            <div class="flex items-start justify-between pb-4 border-b border-slate-100 dark:border-white/[0.06] mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-200 dark:border-indigo-500/20">
                        🏢
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Enterprise &amp; Custom Architecture</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">High-throughput pools, multi-relay routing &amp; custom deliverability SLAs</p>
                    </div>
                </div>
                <button type="button" @click="enterpriseModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- State: Submitted --}}
            <div x-show="sent" class="py-8 text-center space-y-4" x-cloak>
                <div class="w-14 h-14 rounded-full bg-emerald-500/10 text-emerald-500 mx-auto flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h4 class="text-lg font-bold text-slate-900 dark:text-white">Inquiry Received</h4>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                    Thank you! Your requirements have been routed directly to our senior deliverability solutions team. We will review your relay requirements and reply to <strong class="text-slate-800 dark:text-slate-200" x-text="form.email"></strong> within 2 business hours.
                </p>
                <button type="button" @click="enterpriseModalOpen = false; sent = false;"
                        class="mt-4 px-6 py-2.5 rounded-xl bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-800 dark:text-white hover:bg-slate-200 dark:hover:bg-white/20 transition cursor-pointer">
                    Done
                </button>
            </div>

            {{-- State: Form --}}
            <form x-show="!sent" @submit.prevent="submitInquiry" class="space-y-4">
                {{-- Honeypot --}}
                <div style="display:none !important;" aria-hidden="true">
                    <input type="text" name="website" x-model="form.website" tabindex="-1" autocomplete="off">
                </div>

                <div x-show="errorMsg" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-rose-700 dark:text-rose-400 text-xs" x-text="errorMsg" x-cloak></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Your Name <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="form.name" required placeholder="Alex Rivera"
                               class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] p-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Work Email <span class="text-rose-500">*</span></label>
                        <input type="email" x-model="form.email" required placeholder="alex@company.com"
                               class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] p-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Company / Brand</label>
                        <input type="text" x-model="form.company" placeholder="Acme Inc."
                               class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] p-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Monthly Send Volume <span class="text-rose-500">*</span></label>
                        <select x-model="form.estimated_volume"
                                class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-[#121622] p-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                            <option value="500k-2m">500,000 – 2,000,000 emails/mo</option>
                            <option value="2m-10m">2,000,000 – 10,000,000 emails/mo</option>
                            <option value="10m-50m">10,000,000 – 50,000,000 emails/mo</option>
                            <option value="50m+">50,000,000+ emails/mo (Hyper-scale)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Primary Objective</label>
                    <select x-model="form.primary_need"
                            class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-[#121622] p-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                        <option value="relay_architecture">Custom Multi-Relay Load-Balancing &amp; Warmup</option>
                        <option value="competitor_migration">Migration from Klaviyo / Mailchimp (Zero Downtime)</option>
                        <option value="deliverability_sla">Dedicated IP Pools &amp; 99.9% Deliverability SLA</option>
                        <option value="byok_custom_ai">Custom Enterprise AI Deliverability Models (BYOK)</option>
                        <option value="custom_contract">Annual Invoicing &amp; Custom Security / DPA Agreement</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Specific Requirements (Optional)</label>
                    <textarea x-model="form.message" rows="3" placeholder="Tell us about your current sending infrastructure, active email providers, or key timeline milestones..."
                              class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] p-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition"></textarea>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                    <a href="mailto:sales@elitesender.app?subject=Enterprise%20Inquiry" class="text-[11px] text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition underline">
                        Or email sales@elitesender.app
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="enterpriseModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" :disabled="loading"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-bold shadow-md disabled:opacity-50 transition flex items-center gap-1.5 cursor-pointer">
                            <span x-show="!loading">Submit Requirements &rarr;</span>
                            <span x-show="loading" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
