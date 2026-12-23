@props([
    'id',
    'default' => null,
])

<div x-data="{ activeTab: '{{ $default ?? '' }}' }" x-init="if (!activeTab) activeTab = '{{ $default ?? $slot ?? '' }}'">
    {{-- Tab List --}}
    <div class="border-b border-slate-200 dark:border-white/10" role="tablist">
        <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Tabs">
            {{ $tabs ?? '' }}
        </nav>
    </div>

    {{-- Tab Panels --}}
    <div class="mt-6">
        {{ $slot }}
    </div>

    {{-- Tab Switching Script --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabsContainer = document.getElementById('{{ $id }}');
            if (!tabsContainer) return;

            const tabButtons = tabsContainer.querySelectorAll('[role="tab"]');
            const tabPanels = tabsContainer.querySelectorAll('[role="tabpanel"]');

            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.tab;

                    // Update button states
                    tabButtons.forEach(btn => {
                        btn.setAttribute('aria-selected', 'false');
                        btn.classList.remove('border-indigo-500', 'text-indigo-600', 'dark:text-indigo-400');
                        btn.classList.add('border-transparent', 'text-slate-500', 'dark:text-slate-400');
                    });

                    button.setAttribute('aria-selected', 'true');
                    button.classList.remove('border-transparent', 'text-slate-500', 'dark:text-slate-400');
                    button.classList.add('border-indigo-500', 'text-indigo-600', 'dark:text-indigo-400');

                    // Show/hide panels
                    tabPanels.forEach(panel => {
                        panel.classList.add('hidden');
                    });

                    const targetPanel = tabsContainer.querySelector(`#${targetId}`);
                    if (targetPanel) {
                        targetPanel.classList.remove('hidden');
                    }

                    // Update Alpine state
                    tabsContainer.$data.activeTab = targetId;
                });
            });
        });
    </script>
</div>