@props([
    'padding' => true,
    'variant' => 'default',
    'class'   => '',
])
@php
$variants = [
    'default'  => 'neo-box',
    'elevated' => 'neo-box-lg',
    'bordered' => 'neo-box-sm',
];
$base = $variants[$variant] ?? 'neo-box';
@endphp
<div {{ $attributes->merge(['class' => 'card ' . $base . ($padding ? ' p-6' : '') . ' ' . $class]) }}>
    {{ $slot }}
</div>
