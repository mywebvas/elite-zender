@props([
    'count' => 3,
])

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6']) }}>
    @for($i = 0; $i < $count; $i++)
        <div class="card p-6 space-y-4">
            {{-- Header --}}
            <div class="flex items-center gap-3">
                <x-skeleton variant="avatar" />
                <div class="flex-1 space-y-2">
                    <x-skeleton variant="title" />
                    <x-skeleton variant="text" width="half" />
                </div>
            </div>

            {{-- Content --}}
            <div class="space-y-2">
                <x-skeleton variant="text" />
                <x-skeleton variant="text" />
                <x-skeleton variant="text" width="three-quarter" />
            </div>

            {{-- Footer --}}
            <div class="flex gap-2">
                <x-skeleton variant="button" width="small" />
                <x-skeleton variant="button" width="small" />
            </div>
        </div>
    @endfor
</div>