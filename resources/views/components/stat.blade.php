@props([
    'label',
    'value',
    'hint' => null,
    'trend' => null,      // signed percentage, e.g. 12.4 or -3.1
    'tone' => 'brand',
    'icon' => null,
])

{{--
    Option B: Neo-Elevated Dark / Obsidian Tactile Stat Card.
    Hairline border, specular highlight, clean micro-label, and tabular numerals.
--}}
@php
    $tones = [
        'brand' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400 border-indigo-200/80 dark:border-indigo-500/20',
        'success' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400 border-emerald-200/80 dark:border-emerald-500/20',
        'warning' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400 border-amber-200/80 dark:border-amber-500/20',
        'danger' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400 border-rose-200/80 dark:border-rose-500/20',
        'accent' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400 border-violet-200/80 dark:border-violet-500/20',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-xs dark:shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-6px_rgba(0,0,0,0.5)] rounded-2xl flex flex-col justify-between gap-3 p-5 transition-all duration-200 hover:border-slate-300 dark:hover:border-white/15 hover:-translate-y-0.5']) }}>
    <div>
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $label }}</p>
            @if($icon)
                <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl border {{ $tones[$tone] ?? $tones['brand'] }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                    </svg>
                </div>
            @endif
        </div>

        <div class="mt-2.5">
            <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white tabular-nums">{{ $value }}</p>

            <div class="mt-2 flex items-center gap-2">
                @if($trend !== null)
                    <span @class([
                        'inline-flex items-center gap-1 text-xs font-semibold tabular-nums px-2 py-0.5 rounded-full border',
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20' => $trend > 0,
                        'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400 border-rose-200 dark:border-rose-500/20' => $trend < 0,
                        'bg-slate-100 text-slate-600 dark:bg-white/[0.05] dark:text-slate-400 border-slate-200 dark:border-white/10' => $trend == 0,
                    ])>
                        @if($trend != 0)
                            <svg class="h-3 w-3 {{ $trend < 0 ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                            </svg>
                        @endif
                        {{ abs($trend) }}%
                    </span>
                @endif

                @if($hint)
                    <p class="truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $hint }}</p>
                @endif
            </div>
        </div>
    </div>

    @isset($sparkline)
        <div class="pt-3 border-t border-slate-100 dark:border-white/[0.06]">
            {{ $sparkline }}
        </div>
    @endisset
</div>
