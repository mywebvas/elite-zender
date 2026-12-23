@props([
    'variant' => 'text',
    'count' => 1,
    'width' => 'full',
    'height' => 'default',
])

@php
$baseClasses = 'animate-pulse bg-slate-200 dark:bg-white/10 rounded';

$variants = [
    'text' => 'h-4 w-full',
    'title' => 'h-6 w-3/4',
    'avatar' => 'h-10 w-10 rounded-full',
    'button' => 'h-10 w-24 rounded-xl',
    'card' => 'h-32 w-full rounded-xl',
    'image' => 'h-48 w-full rounded-xl',
    'table-row' => 'h-12 w-full',
];

$widths = [
    'full' => 'w-full',
    'half' => 'w-1/2',
    'third' => 'w-1/3',
    'quarter' => 'w-1/4',
    'small' => 'w-24',
    'medium' => 'w-48',
    'large' => 'w-64',
];

$heights = [
    'default' => 'h-4',
    'sm' => 'h-2',
    'md' => 'h-6',
    'lg' => 'h-8',
    'xl' => 'h-12',
];

$classes = $baseClasses . ' ' . ($variants[$variant] ?? $variants['text']);
@endphp

@if($count === 1)
    <div {{ $attributes->merge(['class' => $classes]) }}></div>
@else
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>
        @for($i = 0; $i < $count; $i++)
            <div class="{{ $classes }}"></div>
        @endfor
    </div>
@endif