@props([
    'heading' => 'Your next step starts here',
    'body'    => '',
    'badge'   => null,
])

{{--
    x-empty-state — "An invitation, never a dead end"
    Slots: $slot (CTA area), $illustration (optional custom SVG override)
--}}

<div class="flex flex-col items-center justify-center py-14 px-6 text-center">

    {{-- Illustration / Icon --}}
    @isset($illustration)
        {{ $illustration }}
    @else
        <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-5 shadow-xs">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
        </div>
    @endisset

    {{-- Optional Eyebrow Badge --}}
    @if($badge)
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/20 mb-3 shadow-xs">
            {{ $badge }}
        </span>
    @endif

    {{-- Heading --}}
    <h3 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white mb-2">
        {{ $heading }}
    </h3>

    {{-- Body / Context --}}
    @if($body)
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400 max-w-md leading-relaxed mb-6">
            {{ $body }}
        </p>
    @endif

    {{-- CTA Slot --}}
    @if($slot->isNotEmpty())
        <div class="{{ $body ? 'mt-0' : 'mt-4' }} flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
