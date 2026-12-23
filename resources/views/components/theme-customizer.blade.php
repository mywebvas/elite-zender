@props([
    'id' => 'theme-customizer',
])

<div x-data="themeCustomizer()" x-init="init()" x-cloak>
    {{-- Theme Customizer Trigger --}}
    <button
        @click="open = !open"
        class="fixed bottom-4 left-4 z-40 w-12 h-12 rounded-full bg-slate-800 text-white shadow-lg hover:bg-slate-900 transition-colors flex items-center justify-center group"
        aria-label="Open theme customizer"
    >
        <svg class="w-5 h-5 group-hover:rotate-90 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
        </svg>
    </button>

    {{-- Theme Customizer Panel --}}
    <div
        x-show="open"
        @click.away="open = false"
        @keydown.escape.window="open = false"
        class="fixed bottom-20 left-4 z-50 w-80 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        role="dialog"
        aria-label="Theme customizer"
    >
        {{-- Header --}}
        <div class="px-4 py-3 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Theme Customizer</h3>
            <button
                @click="open = false"
                class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors"
                aria-label="Close customizer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Content --}}
        <div class="p-4 space-y-6 max-h-96 overflow-y-auto">
            {{-- Base Theme --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Base Theme
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="theme in baseThemes" :key="theme.id">
                        <button
                            @click="setBaseTheme(theme.id)"
                            :class="baseTheme === theme.id ? 'ring-2 ring-indigo-500 bg-indigo-50 dark:bg-indigo-900/30' : 'bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700'"
                            class="p-3 rounded-lg border border-slate-200 dark:border-slate-700 transition-all text-left"
                        >
                            <div class="text-xs font-medium text-slate-900 dark:text-white" x-text="theme.name"></div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-text="theme.description"></div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Accent Color --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Accent Color
                </label>
                <div class="grid grid-cols-6 gap-2">
                    <template x-for="color in accentColors" :key="color.id">
                        <button
                            @click="setAccentColor(color.id)"
                            :class="accentColor === color.id ? 'ring-2 ring-offset-2 ring-indigo-500' : ''"
                            :style="`background-color: ${color.value}`"
                            class="w-10 h-10 rounded-lg border-2 border-slate-200 dark:border-slate-700 transition-all hover:scale-110"
                            :aria-label="color.name"
                            :title="color.name"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Font Size --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Font Size
                </label>
                <div class="flex items-center gap-3">
                    <input
                        type="range"
                        x-model="fontSize"
                        @input="setFontSize(fontSize)"
                        min="14"
                        max="20"
                        step="1"
                        class="flex-1 h-2 bg-slate-200 dark:bg-slate-700 rounded-lg appearance-none cursor-pointer"
                    />
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 w-12 text-right" x-text="fontSize + 'px'"></span>
                </div>
            </div>

            {{-- Spacing --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Spacing
                </label>
                <div class="flex items-center gap-3">
                    <input
                        type="range"
                        x-model="spacing"
                        @input="setSpacing(spacing)"
                        min="0"
                        max="2"
                        step="0.5"
                        class="flex-1 h-2 bg-slate-200 dark:bg-slate-700 rounded-lg appearance-none cursor-pointer"
                    />
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 w-12 text-right" x-text="spacing + 'x'"></span>
                </div>
            </div>

            {{-- Border Radius --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Border Radius
                </label>
                <div class="flex items-center gap-3">
                    <input
                        type="range"
                        x-model="borderRadius"
                        @input="setBorderRadius(borderRadius)"
                        min="0"
                        max="24"
                        step="2"
                        class="flex-1 h-2 bg-slate-200 dark:bg-slate-700 rounded-lg appearance-none cursor-pointer"
                    />
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 w-12 text-right" x-text="borderRadius + 'px'"></span>
                </div>
            </div>

            {{-- Reset Button --}}
            <button
                @click="resetTheme()"
                class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
            >
                Reset to Defaults
            </button>
        </div>
    </div>

    <script>
        function themeCustomizer() {
            return {
                open: false,
                baseTheme: localStorage.getItem('theme-base') || 'light',
                accentColor: localStorage.getItem('theme-accent') || 'indigo',
                fontSize: parseInt(localStorage.getItem('theme-font-size') || '16'),
                spacing: parseFloat(localStorage.getItem('theme-spacing') || '1'),
                borderRadius: parseInt(localStorage.getItem('theme-border-radius') || '12'),

                baseThemes: [
                    { id: 'light', name: 'Light', description: 'Default light theme' },
                    { id: 'dark', name: 'Dark', description: 'Default dark theme' },
                    { id: 'high-contrast', name: 'High Contrast', description: 'Maximum contrast' },
                    { id: 'sepia', name: 'Sepia', description: 'Warm, reading-friendly' },
                    { id: 'dim', name: 'Dim', description: 'Reduced brightness' },
                ],

                accentColors: [
                    { id: 'indigo', name: 'Indigo', value: '#6366f1' },
                    { id: 'blue', name: 'Blue', value: '#3b82f6' },
                    { id: 'emerald', name: 'Emerald', value: '#10b981' },
                    { id: 'amber', name: 'Amber', value: '#f59e0b' },
                    { id: 'rose', name: 'Rose', value: '#f43f5e' },
                    { id: 'violet', name: 'Violet', value: '#8b5cf6' },
                ],

                init() {
                    this.applyTheme();
                },

                setBaseTheme(theme) {
                    this.baseTheme = theme;
                    localStorage.setItem('theme-base', theme);
                    this.applyTheme();
                },

                setAccentColor(color) {
                    this.accentColor = color;
                    localStorage.setItem('theme-accent', color);
                    this.applyTheme();
                },

                setFontSize(size) {
                    this.fontSize = size;
                    localStorage.setItem('theme-font-size', size);
                    this.applyTheme();
                },

                setSpacing(spacing) {
                    this.spacing = spacing;
                    localStorage.setItem('theme-spacing', spacing);
                    this.applyTheme();
                },

                setBorderRadius(radius) {
                    this.borderRadius = radius;
                    localStorage.setItem('theme-border-radius', radius);
                    this.applyTheme();
                },

                resetTheme() {
                    this.baseTheme = 'light';
                    this.accentColor = 'indigo';
                    this.fontSize = 16;
                    this.spacing = 1;
                    this.borderRadius = 12;

                    localStorage.removeItem('theme-base');
                    localStorage.removeItem('theme-accent');
                    localStorage.removeItem('theme-font-size');
                    localStorage.removeItem('theme-spacing');
                    localStorage.removeItem('theme-border-radius');

                    this.applyTheme();
                },

                applyTheme() {
                    const root = document.documentElement;

                    // Base theme
                    root.setAttribute('data-theme', this.baseTheme);

                    // Accent color
                    const color = this.accentColors.find(c => c.id === this.accentColor);
                    if (color) {
                        root.style.setProperty('--accent-color', color.value);
                    }

                    // Font size
                    root.style.setProperty('--font-size-base', this.fontSize + 'px');

                    // Spacing
                    root.style.setProperty('--spacing-scale', this.spacing);

                    // Border radius
                    root.style.setProperty('--border-radius', this.borderRadius + 'px');
                }
            }
        }
    </script>
</div>