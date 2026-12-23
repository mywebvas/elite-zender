@props([
    'variant' => 'primary',
    'type'    => 'button',
    'size'    => 'md',
    'href'    => null,
    'loading' => false,
    'icon'    => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold tracking-[-0.01em] rounded-xl '
        .'focus:outline-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 '
        .'disabled:opacity-50 disabled:pointer-events-none select-none transition-all duration-150 active:scale-[0.985] hover:-translate-y-px ';

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs min-h-[32px]',
        'md' => 'px-4 py-2.5 text-sm min-h-[40px]',
        'lg' => 'px-5 py-3 text-sm min-h-[44px]',
        'xl' => 'px-7 py-4 text-base min-h-[52px]',
    ];

    $variants = [
        'primary'      => 'bg-indigo-600 hover:bg-indigo-500 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/50',
        'gradient'     => 'bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-400/40',
        'secondary'    => 'bg-white dark:bg-white/[0.04] hover:bg-slate-50 dark:hover:bg-white/[0.08] text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 shadow-xs',
        'ghost'        => 'bg-transparent hover:bg-slate-100 dark:hover:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-transparent',
        'danger'       => 'bg-rose-600 hover:bg-rose-500 text-white shadow-[0_1px_0_rgba(255,255,255,0.15)_inset,0_4px_14px_-4px_rgba(225,29,72,0.4)] border border-rose-500/50',
        'danger-ghost' => 'bg-transparent hover:bg-rose-50 dark:hover:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-transparent',
        'success'      => 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_14px_-4px_rgba(16,185,129,0.4)] border border-emerald-500/50',
    ];

    $classes = implode(' ', [$base, $sizes[$size] ?? $sizes['md'], $variants[$variant] ?? $variants['primary']]);
    $tag     = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    @if(!$href) type="{{ $type }}" @endif
    {{ $attributes->merge(['class' => $classes]) }}
    @if($loading) aria-busy="true" disabled @endif
>
    @if($loading)
        <svg class="w-4 h-4 animate-spin flex-shrink-0" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    @elseif($icon)
        {!! $icon !!}
    @endif
    {{ $slot }}
</{{ $tag }}>
