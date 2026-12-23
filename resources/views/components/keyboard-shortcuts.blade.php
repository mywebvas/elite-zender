@props([
    'enabled' => true,
])

@if($enabled)
<div x-data="keyboardShortcuts()" x-init="init()" x-cloak>
    {{-- Shortcuts Help Modal --}}
    <div
        x-show="showHelp"
        @click.away="showHelp = false"
        @keydown.escape.window="showHelp = false"
        class="fixed inset-0 z-[200] bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="dialog"
        aria-modal="true"
        aria-label="Keyboard shortcuts"
    >
        <div
            @click.stop
            class="w-full max-w-3xl bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
        >
            {{-- Header --}}
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Keyboard Shortcuts</h2>
                <button
                    @click="showHelp = false"
                    class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors"
                    aria-label="Close"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Content --}}
            <div class="p-6 max-h-[70vh] overflow-y-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($shortcuts as $category => $categoryShortcuts)
                        <div>
                            <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-300 mb-3 uppercase tracking-wide">
                                {{ $category }}
                            </h3>
                            <div class="space-y-2">
                                @foreach($categoryShortcuts as $shortcut)
                                    <div class="flex items-center justify-between py-2 px-3 rounded-lg bg-slate-50 dark:bg-slate-800/50">
                                        <span class="text-sm text-slate-700 dark:text-slate-300">
                                            {{ $shortcut['description'] }}
                                        </span>
                                        <div class="flex items-center gap-1">
                                            @foreach(explode('+', $shortcut['keys']) as $key)
                                                <kbd class="px-2 py-1 text-xs font-semibold text-slate-600 dark:text-slate-400 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600 shadow-sm">
                                                    {{ trim($key) }}
                                                </kbd>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 border-t border-slate-200 dark:border-slate-700">
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center">
                    Press <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600 mx-1">?</kbd>
                    or <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-700 rounded border border-slate-300 dark:border-slate-600 mx-1">Ctrl+/</kbd>
                    to toggle this help
                </p>
            </div>
        </div>
    </div>

    <script>
        function keyboardShortcuts() {
            return {
                showHelp: false,

                shortcuts: {
                    'Navigation': [
                        { keys: 'G then D', description: 'Go to Dashboard' },
                        { keys: 'G then C', description: 'Go to Campaigns' },
                        { keys: 'G then O', description: 'Go to Contacts' },
                        { keys: 'G then L', description: 'Go to Lists' },
                        { keys: 'G then S', description: 'Go to Settings' },
                    ],
                    'Actions': [
                        { keys: 'Ctrl+K', description: 'Open command palette' },
                        { keys: 'Ctrl+N', description: 'New campaign' },
                        { keys: 'Ctrl+S', description: 'Save current form' },
                        { keys: 'Ctrl+I', description: 'Import contacts' },
                        { keys: 'Ctrl+E', description: 'Export data' },
                    ],
                    'Editing': [
                        { keys: 'Ctrl+Z', description: 'Undo' },
                        { keys: 'Ctrl+Y', description: 'Redo' },
                        { keys: 'Ctrl+C', description: 'Copy' },
                        { keys: 'Ctrl+V', description: 'Paste' },
                        { keys: 'Ctrl+X', description: 'Cut' },
                    ],
                    'Help': [
                        { keys: '?', description: 'Show keyboard shortcuts' },
                        { keys: 'Ctrl+/', description: 'Show keyboard shortcuts' },
                        { keys: 'ESC', description: 'Close modals/dialogs' },
                    ],
                    'Search': [
                        { keys: 'Ctrl+F', description: 'Find on page' },
                        { keys: 'Ctrl+G', description: 'Find next' },
                        { keys: 'Ctrl+Shift+G', description: 'Find previous' },
                    ]
                },

                init() {
                    // Toggle help with ? or Ctrl+/
                    window.addEventListener('keydown', (e) => {
                        if (e.key === '?' || (e.ctrlKey && e.key === '/')) {
                            e.preventDefault();
                            this.showHelp = !this.showHelp;
                        }
                    });

                    // Navigation shortcuts (G then key)
                    let gPressed = false;
                    let gTimeout;

                    window.addEventListener('keydown', (e) => {
                        // G key pressed
                        if (e.key === 'g' && !e.ctrlKey && !e.metaKey && !e.altKey) {
                            gPressed = true;
                            clearTimeout(gTimeout);
                            gTimeout = setTimeout(() => {
                                gPressed = false;
                            }, 1000);
                            return;
                        }

                        // If G was pressed recently, check for navigation keys
                        if (gPressed) {
                            clearTimeout(gTimeout);
                            gPressed = false;

                            const routes = {
                                'd': '/dashboard',
                                'c': '/campaigns',
                                'o': '/contacts',
                                'l': '/lists',
                                's': '/settings',
                            };

                            if (routes[e.key]) {
                                e.preventDefault();
                                window.location.href = routes[e.key];
                            }
                        }
                    });

                    // Action shortcuts
                    window.addEventListener('keydown', (e) => {
                        // Ctrl+N: New campaign
                        if (e.ctrlKey && e.key === 'n') {
                            e.preventDefault();
                            window.location.href = '/campaigns/create';
                        }

                        // Ctrl+S: Save (prevent browser save)
                        if (e.ctrlKey && e.key === 's') {
                            e.preventDefault();
                            // Trigger form save
                            const form = document.querySelector('form');
                            if (form) {
                                form.dispatchEvent(new Event('submit', { cancelable: true }));
                            }
                        }

                        // Ctrl+I: Import
                        if (e.ctrlKey && e.key === 'i') {
                            e.preventDefault();
                            window.dispatchEvent(new CustomEvent('open-import'));
                        }

                        // Ctrl+E: Export
                        if (e.ctrlKey && e.key === 'e') {
                            e.preventDefault();
                            window.dispatchEvent(new CustomEvent('open-export'));
                        }
                    });
                }
            }
        }
    </script>
</div>
@endif