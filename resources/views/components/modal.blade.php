@props([
    'id',
    'title' => null,
    'size' => 'md', // sm, md, lg, xl, full
    'persistent' => false,
])

<div x-data="{ open: false }" x-cloak>
    {{-- Trigger --}}
    {{ $trigger ?? '' }}

    {{-- Modal Overlay --}}
    <div
        x-show="open"
        @keydown.escape.window="open = false"
        @click.away="{{ $persistent ? '' : 'open = false' }}"
        class="fixed inset-0 z-[100] overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $id }}-title"
    >
        {{-- Modal Content --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            @click.stop
            class="bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-white/10 rounded-3xl w-full {{ ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl', 'full' => 'max-w-full'][\$size] ?? 'max-w-md' }} shadow-2xl relative overflow-hidden my-8"
        >
            {{-- Header --}}
            @if($title)
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-white/[0.06]">
                    <h3 id="{{ $id }}-title" class="text-lg font-bold text-slate-900 dark:text-white">{{ $title }}</h3>
                    <button
                        type="button"
                        @click="open = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition-colors"
                        aria-label="Close modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            {{-- Body --}}
            <div class="px-6 py-5">
                {{ $slot }}
            </div>

            {{-- Footer --}}
            @isset($footer)
                <div class="px-6 py-4 border-t border-slate-100 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02]">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>

    {{-- Open Modal Script --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('{{ $id }}');
            const trigger = modal?.querySelector('[data-modal-trigger]');
            const closeButtons = modal?.querySelectorAll('[data-modal-close]');

            if (trigger) {
                trigger.addEventListener('click', () => {
                    modal.$data.open = true;
                });
            }

            closeButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    modal.$data.open = false;
                });
            });

            // Expose open/close methods
            window.openModal = (id) => {
                const m = document.getElementById(id);
                if (m) m.$data.open = true;
            };
            window.closeModal = (id) => {
                const m = document.getElementById(id);
                if (m) m.$data.open = false;
            };
        });
    </script>
</div>