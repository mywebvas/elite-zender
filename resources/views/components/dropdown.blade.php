@props([
    'id',
    'label' => 'Menu',
    'align' => 'right', // left, right
    'width' => 'w-48',
])

<div x-data="{ open: false }" class="relative inline-block text-left" x-cloak>
    {{-- Trigger Button --}}
    <button
        type="button"
        @click="open = !open"
        @keydown.escape.window="open = false"
        class="inline-flex items-center gap-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-all focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        aria-expanded="false"
        aria-haspopup="true"
    >
        <span>{{ $label }}</span>
        <svg
            x-show="open"
            class="w-4 h-4 transition-transform"
            :class="{ 'rotate-180': open }"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
        >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    {{-- Dropdown Menu --}}
    <div
        x-show="open"
        @click.away="open = false"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute z-50 mt-2 {{ $align === 'right' ? 'right-0' : 'left-0' }} {{ $width }} rounded-2xl bg-white dark:bg-[#111624] shadow-xl border border-slate-200 dark:border-white/10 py-1.5 origin-top-right"
        role="menu"
        aria-orientation="vertical"
    >
        {{ $slot }}
    </div>

    {{-- Close on escape --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropdown = document.getElementById('{{ $id }}');
            if (!dropdown) return;

            const button = dropdown.querySelector('button');
            const menu = dropdown.querySelector('[role="menu"]');

            // Keyboard navigation
            button?.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    dropdown.$data.open = true;
                    setTimeout(() => menu?.querySelector('a, button')?.focus(), 100);
                }
            });

            menu?.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    dropdown.$data.open = false;
                    button?.focus();
                }
            });
        });
    </script>
</div>