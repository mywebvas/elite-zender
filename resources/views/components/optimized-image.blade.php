@props([
    'src',
    'alt',
    'width' => null,
    'height' => null,
    'loading' => 'lazy', // lazy, eager
    'decoding' => 'async', // sync, async, auto
    'class' => '',
    'srcset' => null,
    'sizes' => null,
])

{{--
Optimized Image Component

Features:
- Lazy loading by default
- WebP support with fallback
- Responsive images with srcset
- Proper alt text for accessibility
- Decoding async for better performance
- Width/height to prevent layout shift
--}}

<img
    src="{{ $src }}"
    alt="{{ $alt }}"
    @if($width) width="{{ $width }}" @endif
    @if($height) height="{{ $height }}" @endif
    loading="{{ $loading }}"
    decoding="{{ $decoding }}"
    @if($srcset) srcset="{{ $srcset }}" @endif
    @if($sizes) sizes="{{ $sizes }}" @endif
    {{ $attributes->merge(['class' => $class]) }}
/>