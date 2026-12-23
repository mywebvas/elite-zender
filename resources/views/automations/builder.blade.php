{{--
    Automation Flow Studio & Journey Builder.
    Option B: Neo-Elevated Dark / Obsidian Tactile Architecture.

    The trigger and step dropdowns are rendered from the server's own
    allow-lists ($triggerTypes / $stepTypes, sourced from Automation::TRIGGERS
    and AutomationStep::TYPES).
--}}
<x-layouts.app :header="$automation->exists ? 'Edit Automation' : 'New Automation'">

    {{-- Script placed at top so window.automationBuilder is synchronously available on initial load --}}
    <script nonce="{{ $cspNonce ?? '' }}" data-cfasync="false">
        window.automationBuilderData = () => ({
            saving: false,
            name: @json(old('name', $automation->name ?? '')),
            triggerType: @json(old('trigger_type', $automation->trigger_type ?? '')),
            triggerConfig: Object.assign(
                { tag: '', list_id: '', campaign_id: '' },
                @json(old('trigger_config', $automation->trigger_config ?? [])) || {}
            ),
            isActive: @json((bool) old('is_active', $automation->is_active ?? false)),
            steps: [],
            blueprintModalOpen: false,
            blueprintConfirmModalOpen: false,
            previewingBlueprint: null,
            pendingBlueprint: null,
            templates: @json($templates ?? []),

            init() {
                const existing = @json(old('steps')) ?? @json(
                    $automation->exists
                        ? $automation->steps->map(fn ($step) => ['id' => $step->id, 'type' => $step->type, 'config' => $step->config ?? []])->values()
                        : []
                );

                this.steps = (existing || []).map((step, i) => ({
                    key: `k${i}-${Math.random().toString(36).slice(2)}`,
                    id: step.id ?? null,
                    type: step.type ?? '',
                    config: this.defaults(step.config ?? {}),
                }));

                const urlParams = new URLSearchParams(window.location.search);
                const requestedBlueprint = urlParams.get('blueprint') || urlParams.get('recipe');

                if (requestedBlueprint && (!existing || existing.length === 0)) {
                    const match = this.templates.find(t => t.id === requestedBlueprint)
                        || (requestedBlueprint === 'welcome' ? this.templates.find(t => t.id === 'welcome_sequence') : null)
                        || (requestedBlueprint === 'followup' ? this.templates.find(t => t.id === 'broadcast_followup') : null)
                        || (requestedBlueprint === 'sunset' ? this.templates.find(t => t.id === 'sunset_reputation_shield') : null);

                    if (match) {
                        this.applyBlueprint(match, false);
                    }
                }

                if (this.steps.length === 0) {
                    this.addStep();
                }
            },

            defaults(config) {
                return Object.assign(
                    { amount: 1, unit: 'days', campaign_id: '', tag_name: '', field: 'first_name', value: '', url: '', subject: 'tag' },
                    typeof config === 'string' ? JSON.parse(config || '{}') : (config || {})
                );
            },

            selectBlueprint(blueprint) {
                const hasExistingData = (this.name && this.name.trim().length > 0) || this.steps.some(s => s.type !== '');
                if (hasExistingData) {
                    this.pendingBlueprint = blueprint;
                    this.blueprintConfirmModalOpen = true;
                } else {
                    this.applyBlueprint(blueprint);
                }
            },

            confirmApplyBlueprint() {
                if (this.pendingBlueprint) {
                    this.applyBlueprint(this.pendingBlueprint);
                }
                this.blueprintConfirmModalOpen = false;
                this.pendingBlueprint = null;
            },

            applyBlueprint(blueprint, showToast = true) {
                this.name = blueprint.name;
                this.triggerType = blueprint.trigger_type;
                this.triggerConfig = Object.assign(
                    { tag: '', list_id: '', campaign_id: '' },
                    blueprint.trigger_config || {}
                );

                this.steps = (blueprint.steps || []).map((s, idx) => ({
                    key: `bp-${blueprint.id}-${idx}-${Math.random().toString(36).slice(2)}`,
                    id: null,
                    type: s.type,
                    config: this.defaults(s.config || {}),
                }));

                this.blueprintModalOpen = false;
                this.previewingBlueprint = null;

                if (showToast && typeof window.$toast === 'function') {
                    window.$toast(`Applied "${blueprint.name}" blueprint successfully!`, 'success');
                }
            },

            addStep() {
                this.steps.push({
                    key: `k-new-${Date.now()}-${Math.random().toString(36).slice(2)}`,
                    id: null,
                    type: '',
                    config: this.defaults({}),
                });
            },

            removeStep(index) {
                this.steps.splice(index, 1);
            },

            move(index, delta) {
                const target = index + delta;
                if (target < 0 || target >= this.steps.length) return;
                const [step] = this.steps.splice(index, 1);
                this.steps.splice(target, 0, step);
            },

            prepareSubmit(event) {
                const form = event.target;
                form.querySelectorAll('.dynamic-step-input').forEach((el) => el.remove());

                const relevant = {
                    wait: ['amount', 'unit'],
                    send_email: ['campaign_id'],
                    add_tag: ['tag_name'],
                    remove_tag: ['tag_name'],
                    update_field: ['field', 'value'],
                    webhook: ['url'],
                    condition: ['subject', 'value'],
                };

                const append = (name, value) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value ?? '';
                    input.className = 'dynamic-step-input';
                    form.appendChild(input);
                };

                this.steps
                    .filter((step) => step.type)
                    .forEach((step, index) => {
                        if (step.id) append(`steps[${index}][id]`, step.id);
                        append(`steps[${index}][type]`, step.type);

                        (relevant[step.type] ?? []).forEach((key) => {
                            append(`steps[${index}][config][${key}]`, step.config[key]);
                        });
                    });

                this.saving = true;
                return true;
            },
        });

        window.automationBuilder = window.automationBuilderData;
        if (window.Alpine) {
            window.Alpine.data('automationBuilder', window.automationBuilderData);
        }
    </script>

    <form method="POST"
          action="{{ $automation->exists ? route('automations.update', $automation->id) : route('automations.store') }}"
          x-data="automationBuilder()"
          @submit="prepareSubmit">
        @csrf
        @if($automation->exists)
            @method('PUT')
        @endif

        {{-- Top Studio Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
            <div class="flex items-center gap-3">
                <a href="{{ route('automations.index') }}"
                   class="w-9 h-9 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] shadow-xs active:scale-[0.985] transition-all"
                   title="Back to Automations">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                            {{ $automation->exists ? 'Flow Studio: ' . $automation->name : 'New Automation Journey' }}
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border"
                              :class="isActive ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border-slate-200 dark:border-white/10'">
                            <span x-text="isActive ? '● LIVE' : '○ DRAFT'"></span>
                        </span>
                    </div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Design sequential journeys that welcome, nurture, and guide contacts automatically.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
                <a href="{{ route('automations.index') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-xs active:scale-[0.985] hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-all">
                    Discard
                </a>
                <button type="submit" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all cursor-pointer" :disabled="saving">
                    <span x-show="!saving">{{ $automation->exists ? 'Save Changes &rarr;' : 'Deploy Automation &rarr;' }}</span>
                    <span x-show="saving">Saving Flow…</span>
                </button>
            </div>
        </div>

        <div class="flex flex-col gap-6 xl:flex-row">

            <div class="flex-1 space-y-6">

                {{-- Turn-Key Blueprint Selector Bar --}}
                <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-[#0B0F19] via-[#0E1528] to-[#0A0D16] border border-indigo-500/25 shadow-[0_1px_0_rgba(255,255,255,0.08)_inset,0_4px_20px_-4px_rgba(0,0,0,0.5)] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center text-sm text-indigo-300 shrink-0">
                            ⚡
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-white tracking-tight">Need a proven workflow architecture?</span>
                                <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">6 Tested Blueprints</span>
                            </div>
                            <p class="text-[11px] text-slate-300 truncate mt-0.5">Welcome Sequences, Lead Magnet Drips, Broadcast Follow-ups, Sunset Shields, and more.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="blueprintModalOpen = true"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all cursor-pointer">
                            <span>Browse 6 Blueprints</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Trigger Card --}}
                <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-6">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.06]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 font-bold text-xs flex items-center justify-center">
                                ⚡
                            </span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">
                                When This Happens (Trigger)
                            </h3>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-mono font-medium bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                            TRIGGER EVENT
                        </span>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-900/20" role="alert">
                            <p class="text-xs font-semibold uppercase text-rose-800 dark:text-rose-200">Please correct the following:</p>
                            <ul class="mt-2 list-disc pl-5 text-xs font-medium text-rose-700 dark:text-rose-400 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="automation-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Automation Name</label>
                            <input id="automation-name" type="text" name="name" x-model="name" required maxlength="255"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('name') border-rose-500 @enderror"
                                   placeholder="e.g. VIP Welcome & Onboarding sequence">
                            @error('name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="automation-trigger" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Trigger Event</label>
                            <select id="automation-trigger" name="trigger_type" x-model="triggerType" required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('trigger_type') border-rose-500 @enderror">
                                <option value="">Select a trigger event…</option>
                                @foreach($triggerTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('trigger_type')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Trigger-specific configuration --}}
                    <div class="mt-4" x-show="triggerType === 'tag_added'" x-cloak>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Tag that starts this automation</label>
                        <input type="text" name="trigger_config[tag]" x-model="triggerConfig.tag"
                               class="w-full max-w-md px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="e.g. vip, activated, lead">
                    </div>

                    <div class="mt-4" x-show="triggerType === 'list_joined'" x-cloak>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">List that starts this automation</label>
                        <select name="trigger_config[list_id]" x-model="triggerConfig.list_id"
                                class="w-full max-w-md px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="">Any list</option>
                            @foreach($lists ?? [] as $list)
                                <option value="{{ $list->id }}">{{ $list->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-4" x-show="triggerType === 'campaign_opened' || triggerType === 'campaign_clicked'" x-cloak>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Campaign to watch</label>
                        <select name="trigger_config[campaign_id]" x-model="triggerConfig.campaign_id"
                                class="w-full max-w-md px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="">Any campaign</option>
                            @foreach($campaigns ?? [] as $campaign)
                                <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Steps Flow Canvas --}}
                <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-6">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.06]">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">Sequence Steps</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Steps execute from top to bottom. Drag or re-order using the arrows.</p>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-mono font-medium bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400">
                            <span x-text="steps.length"></span> <span class="ml-1">STEPS</span>
                        </span>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(step, index) in steps" :key="step.key">
                            <div class="relative pl-10">
                                {{-- Connector Line --}}
                                <div class="absolute left-4 top-8 bottom-[-24px] w-0.5 bg-slate-200 dark:bg-white/10"
                                     x-show="index < steps.length - 1"></div>

                                {{-- Node Icon Badge --}}
                                <div class="absolute left-0 top-3 w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-md">
                                    <span x-text="index + 1"></span>
                                </div>

                                <div class="p-4 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02] hover:border-slate-300 dark:hover:border-white/20 transition-all">
                                    <div class="flex items-center justify-between gap-3 mb-3">
                                        <div class="flex-1 max-w-xs">
                                            <select x-model="step.type"
                                                    class="w-full px-3 py-1.5 rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-xs font-semibold text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                                <option value="">Select action…</option>
                                                @foreach($stepTypes as $value => $label)
                                                    <option value="{{ $value }}">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="move(index, -1)" :disabled="index === 0"
                                                    class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button type="button" @click="move(index, 1)" :disabled="index === steps.length - 1"
                                                    class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <button type="button" @click="removeStep(index)"
                                                    class="p-1 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-500/10 cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Step Configurations --}}
                                    <div class="pt-2 border-t border-slate-100 dark:border-white/[0.04]">
                                        {{-- 1. Wait --}}
                                        <div x-show="step.type === 'wait'" class="flex items-center gap-2">
                                            <span class="text-xs text-slate-500">Wait for</span>
                                            <input type="number" min="1" max="365" x-model.number="step.config.amount"
                                                   class="w-20 px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                            <select x-model="step.config.unit"
                                                    class="px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                                <option value="minutes">Minutes</option>
                                                <option value="hours">Hours</option>
                                                <option value="days">Days</option>
                                            </select>
                                        </div>

                                        {{-- 2. Send Email --}}
                                        <div x-show="step.type === 'send_email'" class="space-y-1">
                                            <label class="block text-[11px] font-medium text-slate-500">Campaign / Broadcast</label>
                                            <select x-model="step.config.campaign_id"
                                                    class="w-full max-w-md px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                                <option value="">Select campaign template to send…</option>
                                                @foreach($campaigns ?? [] as $campaign)
                                                    <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        {{-- 3. Add Tag --}}
                                        <div x-show="step.type === 'add_tag'" class="space-y-1">
                                            <label class="block text-[11px] font-medium text-slate-500">Tag name to attach</label>
                                            <input type="text" x-model="step.config.tag_name" placeholder="e.g. onboarded, activated"
                                                   class="w-full max-w-sm px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                        </div>

                                        {{-- 4. Remove Tag --}}
                                        <div x-show="step.type === 'remove_tag'" class="space-y-1">
                                            <label class="block text-[11px] font-medium text-slate-500">Tag name to detach</label>
                                            <input type="text" x-model="step.config.tag_name" placeholder="e.g. pending_verification"
                                                   class="w-full max-w-sm px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                        </div>

                                        {{-- 5. Update Field --}}
                                        <div x-show="step.type === 'update_field'" class="flex items-center gap-2">
                                            <select x-model="step.config.field"
                                                    class="px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                                <option value="first_name">First Name</option>
                                                <option value="last_name">Last Name</option>
                                                <option value="status">Status</option>
                                            </select>
                                            <span class="text-xs text-slate-400">=</span>
                                            <input type="text" x-model="step.config.value" placeholder="New value"
                                                   class="w-48 px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                        </div>

                                        {{-- 6. Webhook --}}
                                        <div x-show="step.type === 'webhook'" class="space-y-1">
                                            <label class="block text-[11px] font-medium text-slate-500">Target Webhook URL (POST)</label>
                                            <input type="url" x-model="step.config.url" placeholder="https://api.example.com/webhook"
                                                   class="w-full max-w-md px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                        </div>

                                        {{-- 7. Condition --}}
                                        <div x-show="step.type === 'condition'" class="flex items-center gap-2">
                                            <span class="text-xs text-slate-500">Contact has</span>
                                            <select x-model="step.config.subject"
                                                    class="px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                                <option value="tag">Tag</option>
                                                <option value="status">Status</option>
                                            </select>
                                            <span class="text-xs text-slate-400">equals</span>
                                            <input type="text" x-model="step.config.value" placeholder="e.g. clicked, active"
                                                   class="w-36 px-2.5 py-1 text-xs rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-900 dark:text-white">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div class="pl-10 pt-2">
                            <button type="button" @click="addStep()"
                                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-xs sm:text-sm font-semibold shadow-xs active:scale-[0.985] transition-all cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                <span>Add Sequence Step</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Right Sidebar: Status & Summary --}}
            <div class="w-full xl:w-80 flex-shrink-0 space-y-6">
                <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-6 space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-white/[0.06]">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Publishing</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-mono font-medium bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                            STATUS
                        </span>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02]">
                        <div>
                            <span class="text-xs font-semibold text-slate-900 dark:text-white">Active Journey</span>
                            <p class="text-[11px] font-medium text-slate-400">Enroll contacts automatically</p>
                        </div>
                        <label class="relative inline-flex cursor-pointer items-center">
                            <span class="sr-only">Activate this automation</span>
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="isActive" class="peer sr-only">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>

                    <div class="p-3 rounded-xl border border-amber-500/20 bg-amber-500/5 text-amber-700 dark:text-amber-400 text-xs font-medium" x-show="!isActive" x-cloak>
                        ⚠️ Draft mode — contacts will not enter this sequence until you toggle it live.
                    </div>

                    <div class="space-y-3 pt-2">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs sm:text-sm font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all justify-center inline-flex items-center cursor-pointer" :disabled="saving">
                            <span x-show="!saving">{{ $automation->exists ? 'Save Changes' : 'Deploy Automation' }}</span>
                            <span x-show="saving">Saving Automation…</span>
                        </button>
                        <a href="{{ route('automations.index') }}" class="w-full py-2 px-4 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] text-xs font-semibold shadow-xs active:scale-[0.985] transition-all justify-center inline-flex items-center">
                            Cancel & Return
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Blueprint Browser Modal (Teleported to body for zero clipping) --}}
        <template x-teleport="body">
            <div x-show="blueprintModalOpen" x-cloak
                 @keydown.escape.window="blueprintModalOpen = false"
                 class="fixed inset-0 z-[100] overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div @click.outside="blueprintModalOpen = false"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                     class="bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-white/10 rounded-3xl max-w-4xl w-full p-6 sm:p-7 shadow-2xl text-left relative overflow-hidden my-8 max-h-[90vh] flex flex-col">

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-white/[0.06] mb-5 shrink-0">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold text-sm">
                                ⚡
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Workflow Automation Blueprints</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Battle-tested sequential customer journeys designed for maximum delivery and engagement</p>
                            </div>
                        </div>
                        <button type="button" @click="blueprintModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="overflow-y-auto pr-1 space-y-4 flex-1">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <template x-for="bp in templates" :key="bp.id">
                                <div class="p-4 rounded-2xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02] hover:border-indigo-500/40 hover:bg-indigo-500/[0.02] flex flex-col justify-between gap-3 transition-all">
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-xl" x-text="bp.icon"></span>
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400" x-text="bp.steps.length + ' Steps'"></span>
                                                <span class="text-[9px] uppercase font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-white/5 px-2 py-0.5 rounded" x-text="bp.badge"></span>
                                            </div>
                                        </div>
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white" x-text="bp.name"></h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2" x-text="bp.description"></p>

                                        {{-- Step Pills Preview --}}
                                        <div class="mt-3 pt-3 border-t border-slate-200/60 dark:border-white/[0.04] flex flex-wrap gap-1.5">
                                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20" x-text="'Trigger: ' + bp.trigger_type"></span>
                                            <template x-for="(st, idx) in bp.steps" :key="idx">
                                                <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-slate-200/60 dark:bg-white/5 text-slate-600 dark:text-slate-300" x-text="(idx+1) + '. ' + st.type.replace('_', ' ')"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-200/60 dark:border-white/[0.04]">
                                        <button type="button" @click="selectBlueprint(bp)"
                                                class="w-full py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-1 cursor-pointer">
                                            <span>Use This Blueprint</span>
                                            <span>&rarr;</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-white/[0.06] mt-4 flex items-center justify-between shrink-0">
                        <span class="text-xs text-slate-500 dark:text-slate-400">All blueprints automatically configure trigger events, delays, condition checks, and tag updates.</span>
                        <button type="button" @click="blueprintModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                            Close
                        </button>
                    </div>

                </div>
            </div>
        </template>

        {{-- Confirmation Overwrite Modal (Teleported to body) --}}
        <template x-teleport="body">
            <div x-show="blueprintConfirmModalOpen" x-cloak
                 @keydown.escape.window="blueprintConfirmModalOpen = false"
                 class="fixed inset-0 z-[110] overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div @click.outside="blueprintConfirmModalOpen = false"
                     class="bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-white/10 rounded-3xl max-w-md w-full p-6 shadow-2xl text-left relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg">
                            ⚠️
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Replace Current Sequence?</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">You already have journey steps configured</p>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed mb-6">
                        Applying <strong class="text-indigo-600 dark:text-indigo-400" x-text="pendingBlueprint?.name"></strong> will overwrite your current trigger and steps with this blueprint's architecture.
                    </p>
                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" @click="blueprintConfirmModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                            Keep Existing Steps
                        </button>
                        <button type="button" @click="confirmApplyBlueprint()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-md transition">
                            Yes, Load Blueprint &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </form>
</x-layouts.app>
