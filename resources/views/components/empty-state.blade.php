@props([
    'type' => 'default', // default, no-data, no-results, error, coming-soon
    'title',
    'description' => null,
    'actionLabel' => null,
    'actionUrl' => null,
    'actionCallback' => null,
    'icon' => null,
    'illustration' => null,
])

<div class="flex flex-col items-center justify-center py-12 px-6 text-center">
    {{-- Illustration --}}
    @if($illustration)
        <div class="mb-6">
            {!! $illustration !!}
        </div>
    @else
        {{-- Default Illustrations by Type --}}
        @switch($type)
            @case('no-data')
                <div class="mb-6">
                    <svg class="w-32 h-32 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                </div>
                @break

            @case('no-results')
                <div class="mb-6">
                    <svg class="w-32 h-32 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                @break

            @case('error')
                <div class="mb-6">
                    <svg class="w-32 h-32 text-rose-300 dark:text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                @break

            @case('coming-soon')
                <div class="mb-6">
                    <svg class="w-32 h-32 text-indigo-300 dark:text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                @break

            @default
                <div class="mb-6">
                    <svg class="w-32 h-32 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                @break
        @endswitch
    @endif

    {{-- Custom Icon (overrides illustration if provided) --}}
    @if($icon)
        <div class="mb-6">
            {!! $icon !!}
        </div>
    @endif

    {{-- Title --}}
    <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-2">
        {{ $title }}
    </h3>

    {{-- Description --}}
    @if($description)
        <p class="text-slate-600 dark:text-slate-400 max-w-md mb-6">
            {{ $description }}
        </p>
    @endif

    {{-- Action Button --}}
    @if($actionLabel && ($actionUrl || $actionCallback))
        @if($actionUrl)
            <a href="{{ $actionUrl }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 transition-colors shadow-lg hover:shadow-xl">
                {{ $actionLabel }}
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        @elseif($actionCallback)
            <button
                onclick="{{ $actionCallback }}"
                class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 transition-colors shadow-lg hover:shadow-xl"
            >
                {{ $actionLabel }}
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </button>
        @endif
    @endif

    {{-- Secondary Actions Slot --}}
    @isset($actions)
        <div class="mt-6 flex items-center gap-3">
            {{ $actions }}
        </div>
    @endisset

    {{-- Help Text Slot --}}
    @isset($help)
        <div class="mt-6 text-sm text-slate-500 dark:text-slate-400">
            {{ $help }}
        </div>
    @endisset
</div>