@props([
    'id',
    'steps' => [],
    'autoSave' => true,
    'autoSaveInterval' => 30000, // 30 seconds
])

<div x-data="multiStepForm({
    steps: @json($steps),
    autoSave: {{ $autoSave ? 'true' : 'false' }},
    autoSaveInterval: {{ $autoSaveInterval }}
})" x-init="init()">
    {{-- Progress Bar --}}
    @if(count($steps) > 1)
        <div class="mb-8">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-slate-700 dark:text-slate-300">
                    Step <span x-text="currentStep + 1"></span> of <span x-text="steps.length"></span>
                </span>
                <span class="text-sm text-slate-500 dark:text-slate-400" x-text="progress + '%'"></span>
            </div>
            <div class="h-2 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                <div
                    class="h-full bg-gradient-to-r from-indigo-500 to-indigo-600 transition-all duration-300"
                    :style="`width: ${progress}%`"
                ></div>
            </div>

            {{-- Step Indicators --}}
            <div class="flex items-center justify-between mt-4">
                @foreach($steps as $index => $step)
                    <button
                        type="button"
                        @click="goToStep({{ $index }})"
                        :disabled="{{ $index }} > 0 && !canGoToStep({{ $index }})"
                        :class="{
                            'cursor-pointer': {{ $index }} === 0 || canGoToStep({{ $index }}),
                            'cursor-not-allowed opacity-50': {{ $index }} > 0 && !canGoToStep({{ $index }})
                        }"
                        class="flex flex-col items-center gap-2 group"
                    >
                        <div
                            :class="{
                                'bg-indigo-600 text-white': currentStep >= {{ $index }},
                                'bg-slate-200 dark:bg-slate-700 text-slate-400': currentStep < {{ $index }}
                            }"
                            class="w-10 h-10 rounded-full flex items-center justify-center font-semibold transition-all"
                        >
                            <span x-show="currentStep > {{ $index }}">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                            </span>
                            <span x-show="currentStep <= {{ $index }}" x-text="{{ $index + 1 }}"></span>
                        </div>
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400 text-center max-w-[100px]">
                            {{ $step['title'] ?? 'Step ' . ($index + 1) }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Form Steps --}}
    <form method="POST" action="{{ $action ?? '' }}" @submit="handleSubmit($event)" x-ref="form">
        @csrf

        {{-- Step Content --}}
        <template x-for="(step, index) in steps" :key="index">
            <div
                x-show="currentStep === index"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 -translate-x-4"
                class="space-y-6"
            >
                {!! $step['content'] ?? '' !!}
            </div>
        </template>

        {{-- Auto-save Indicator --}}
        @if($autoSave)
            <div class="fixed bottom-4 right-4 z-50" x-show="autoSaveStatus">
                <div
                    :class="{
                        'bg-emerald-100 text-emerald-800 border-emerald-200': autoSaveStatus === 'saved',
                        'bg-amber-100 text-amber-800 border-amber-200': autoSaveStatus === 'saving',
                        'bg-rose-100 text-rose-800 border-rose-200': autoSaveStatus === 'error'
                    }"
                    class="px-4 py-2 rounded-lg border shadow-lg flex items-center gap-2 text-sm font-medium"
                    x-transition
                >
                    <svg x-show="autoSaveStatus === 'saved'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <svg x-show="autoSaveStatus === 'saving'" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="autoSaveMessage"></span>
                </div>
            </div>
        @endif

        {{-- Navigation Buttons --}}
        <div class="flex items-center justify-between pt-6 border-t border-slate-200 dark:border-slate-700">
            <button
                type="button"
                @click="prevStep()"
                x-show="currentStep > 0"
                class="px-6 py-3 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
            >
                ← Previous
            </button>

            <div class="flex-1"></div>

            <button
                type="button"
                @click="nextStep()"
                x-show="currentStep < steps.length - 1"
                class="px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 transition-colors"
            >
                Next →
            </button>

            <button
                type="submit"
                x-show="currentStep === steps.length - 1"
                class="px-6 py-3 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 text-white font-semibold hover:from-indigo-600 hover:to-indigo-700 transition-all shadow-lg"
            >
                {{ $submitLabel ?? 'Submit' }}
            </button>
        </div>
    </form>

    <script>
        function multiStepForm(config) {
            return {
                currentStep: 0,
                steps: config.steps,
                autoSave: config.autoSave,
                autoSaveInterval: config.autoSaveInterval,
                autoSaveStatus: null,
                autoSaveMessage: '',
                autoSaveTimer: null,

                get progress() {
                    return Math.round(((this.currentStep + 1) / this.steps.length) * 100);
                },

                init() {
                    // Load saved progress
                    this.loadProgress();

                    // Start auto-save
                    if (this.autoSave) {
                        this.startAutoSave();
                    }

                    // Save on unload
                    window.addEventListener('beforeunload', () => {
                        this.saveProgress();
                    });
                },

                startAutoSave() {
                    this.autoSaveTimer = setInterval(() => {
                        this.saveProgress();
                    }, this.autoSaveInterval);
                },

                stopAutoSave() {
                    if (this.autoSaveTimer) {
                        clearInterval(this.autoSaveTimer);
                        this.autoSaveTimer = null;
                    }
                },

                saveProgress() {
                    if (!this.autoSave) return;

                    this.autoSaveStatus = 'saving';
                    this.autoSaveMessage = 'Saving...';

                    const data = {
                        step: this.currentStep,
                        formData: this.getFormData(),
                        timestamp: Date.now()
                    };

                    // Save to localStorage (or send to server)
                    try {
                        localStorage.setItem(`form-progress-{{ $id }}`, JSON.stringify(data));

                        setTimeout(() => {
                            this.autoSaveStatus = 'saved';
                            this.autoSaveMessage = 'Saved';
                            setTimeout(() => {
                                this.autoSaveStatus = null;
                            }, 2000);
                        }, 500);
                    } catch (e) {
                        this.autoSaveStatus = 'error';
                        this.autoSaveMessage = 'Save failed';
                    }
                },

                loadProgress() {
                    try {
                        const saved = localStorage.getItem(`form-progress-{{ $id }}`);
                        if (saved) {
                            const data = JSON.parse(saved);

                            // Only restore if less than 24 hours old
                            if (Date.now() - data.timestamp < 86400000) {
                                this.currentStep = data.step || 0;
                                this.restoreFormData(data.formData);
                            }
                        }
                    } catch (e) {
                        console.error('Failed to load progress:', e);
                    }
                },

                clearProgress() {
                    try {
                        localStorage.removeItem(`form-progress-{{ $id }}`);
                    } catch (e) {
                        console.error('Failed to clear progress:', e);
                    }
                },

                getFormData() {
                    const form = this.$refs.form;
                    const data = {};

                    form.querySelectorAll('input, textarea, select').forEach(field => {
                        if (field.name) {
                            data[field.name] = field.value;
                        }
                    });

                    return data;
                },

                restoreFormData(data) {
                    if (!data) return;

                    const form = this.$refs.form;

                    Object.keys(data).forEach(name => {
                        const field = form.querySelector(`[name="${name}"]`);
                        if (field) {
                            field.value = data[name];
                        }
                    });
                },

                canGoToStep(step) {
                    // Allow going back to any completed step
                    // Allow going forward only to next step
                    return step <= this.currentStep + 1;
                },

                goToStep(step) {
                    if (step >= 0 && step < this.steps.length) {
                        this.currentStep = step;
                        this.saveProgress();
                    }
                },

                nextStep() {
                    if (this.currentStep < this.steps.length - 1) {
                        this.currentStep++;
                        this.saveProgress();
                    }
                },

                prevStep() {
                    if (this.currentStep > 0) {
                        this.currentStep--;
                        this.saveProgress();
                    }
                },

                handleSubmit(event) {
                    // Clear saved progress on successful submission
                    this.clearProgress();
                    this.stopAutoSave();
                }
            }
        }
    </script>
</div>