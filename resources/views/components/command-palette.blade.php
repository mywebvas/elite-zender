@props([
    'commands' => [],
    'recentCommands' => [],
])

<div x-data="commandPalette()" x-cloak>
    {{-- Trigger Button (optional, for mobile) --}}
    <button
        @click="open = true"
        class="lg:hidden fixed bottom-20 right-4 z-40 w-12 h-12 rounded-full bg-indigo-600 text-white shadow-lg hover:bg-indigo-700 transition-colors flex items-center justify-center"
        aria-label="Open command palette"
    >
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
        </svg>
    </button>

    {{-- Command Palette Overlay --}}
    <div
        x-show="open"
        @click.away="open = false"
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[200] bg-slate-950/80 backdrop-blur-sm flex items-start justify-center pt-[20vh]"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div
            @click.stop
            class="w-full max-w-2xl mx-4 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
        >
            {{-- Search Input --}}
            <div class="relative border-b border-slate-200 dark:border-slate-700">
                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                    <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input
                    x-ref="search"
                    x-model="query"
                    @input="filter()"
                    @keydown.down.prevent="navigate(1)"
                    @keydown.up.prevent="navigate(-1)"
                    @keydown.enter.prevent="execute()"
                    type="text"
                    placeholder="Type a command or search..."
                    class="w-full pl-12 pr-4 py-4 bg-transparent text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none text-base"
                    autocomplete="off"
                />
                <div class="absolute inset-y-0 right-0 flex items-center pr-4">
                    <kbd class="px-2 py-1 text-xs font-semibold text-slate-500 bg-slate-100 dark:bg-slate-800 rounded border border-slate-300 dark:border-slate-600">
                        ESC
                    </kbd>
                </div>
            </div>

            {{-- Commands List --}}
            <div class="max-h-96 overflow-y-auto">
                {{-- Recent Commands --}}
                <template x-if="!query && recent.length > 0">
                    <div class="p-2">
                        <div class="px-3 py-2 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide">
                            Recent
                        </div>
                        <template @foreach($recentCommands as $cmd)" x-for="(cmd, index) in recent" :key="cmd.id">
                            <button
                                @click="select(cmd)"
                                @mouseenter="selectedIndex = index"
                                :class="selectedIndex === index ? 'bg-indigo-50 dark:bg-indigo-900/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800'"
                                class="w-full text-left px-3 py-2.5 rounded-lg transition-colors flex items-center gap-3"
                            >
                                <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
                                    {!! $cmd['icon'] ?? '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' !!}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-slate-900 dark:text-white" x-text="cmd.label"></div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400" x-text="cmd.description"></div>
                                </div>
                                <kbd class="flex-shrink-0 px-2 py-1 text-xs text-slate-400 bg-slate-100 dark:bg-slate-800 rounded" x-show="cmd.shortcut" x-text="cmd.shortcut"></kbd>
                            </button>
                        </template>
                    </div>
                </template>

                {{-- All Commands --}}
                <template x-if="filtered.length > 0">
                    <div class="p-2">
                        @foreach($commands as $category => $categoryCommands)
                            <div x-show="filtered.some(c => c.category === '{{ $category }}')">
                                <div class="px-3 py-2 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide">
                                    {{ $category }}
                                </div>
                                <template @foreach($categoryCommands as $cmd)" x-for="(cmd, index) in filtered.filter(c => c.category === '{{ $category }}')" :key="cmd.id">
                                    <button
                                        @click="select(cmd)"
                                        @mouseenter="selectedIndex = filtered.findIndex(c => c.id === cmd.id)"
                                        :class="selectedIndex === filtered.findIndex(c => c.id === cmd.id) ? 'bg-indigo-50 dark:bg-indigo-900/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800'"
                                        class="w-full text-left px-3 py-2.5 rounded-lg transition-colors flex items-center gap-3"
                                    >
                                        <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                                            {!! $cmd['icon'] ?? '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>' !!}
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-medium text-slate-900 dark:text-white" x-text="cmd.label"></div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="cmd.description"></div>
                                        </div>
                                        <kbd class="flex-shrink-0 px-2 py-1 text-xs text-slate-400 bg-slate-100 dark:bg-slate-800 rounded" x-show="cmd.shortcut" x-text="cmd.shortcut"></kbd>
                                    </button>
                                </template>
                            </div>
                        @endforeach
                    </div>
                </template>

                {{-- Empty State --}}
                <template x-if="query && filtered.length === 0">
                    <div class="p-8 text-center">
                        <svg class="w-12 h-12 mx-auto text-slate-300 dark:text-slate-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm text-slate-500 dark:text-slate-400">No commands found</p>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div class="px-4 py-3 bg-slate-50 dark:bg-slate-800/50 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600">↑</kbd>
                        <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600">↓</kbd>
                        to navigate
                    </span>
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600">↵</kbd>
                        to select
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <span>Press</span>
                    <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600">Ctrl+K</kbd>
                    <span>to toggle</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        function commandPalette() {
            return {
                open: false,
                query: '',
                selectedIndex: 0,
                recent: JSON.parse(localStorage.getItem('command-palette-recent') || '[]'),

                allCommands: @json($commands),

                get filtered() {
                    if (!this.query) return this.allCommands;

                    const q = this.query.toLowerCase();
                    return this.allCommands.filter(cmd =>
                        cmd.label.toLowerCase().includes(q) ||
                        cmd.description.toLowerCase().includes(q) ||
                        cmd.category.toLowerCase().includes(q)
                    );
                },

                init() {
                    // Global keyboard shortcut
                    window.addEventListener('keydown', (e) => {
                        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                            e.preventDefault();
                            this.toggle();
                        }
                    });
                },

                toggle() {
                    this.open = !this.open;
                    if (this.open) {
                        this.$nextTick(() => {
                            this.$refs.search?.focus();
                            this.selectedIndex = 0;
                        });
                    }
                },

                filter() {
                    this.selectedIndex = 0;
                },

                navigate(direction) {
                    const max = this.filtered.length;
                    this.selectedIndex = (this.selectedIndex + direction + max) % max;
                },

                execute() {
                    const cmd = this.filtered[this.selectedIndex];
                    if (cmd) {
                        this.select(cmd);
                    }
                },

                select(cmd) {
                    // Add to recent
                    this.recent = [cmd, ...this.recent.filter(c => c.id !== cmd.id)].slice(0, 5);
                    localStorage.setItem('command-palette-recent', JSON.stringify(this.recent));

                    // Execute command
                    if (cmd.action) {
                        if (typeof cmd.action === 'function') {
                            cmd.action();
                        } else {
                            window.location.href = cmd.action;
                        }
                    }

                    // Close palette
                    this.open = false;
                    this.query = '';
                }
            }
        }
    </script>
</div>