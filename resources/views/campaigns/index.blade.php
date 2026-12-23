{{--
    Campaigns Management Index.
    Option B: Neo-Elevated Dark / Obsidian Tactile Architecture.
--}}
<x-layouts.app header="Campaigns">

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/[0.08] mb-6">
    <div>
        <div class="flex items-center gap-2">
            <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Broadcasts</span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Campaigns</h1>
        </div>
        <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Compose, schedule, and track broadcasts with built-in deliverability protection.</p>
    </div>
    <a href="{{ route('campaigns.create') }}" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white border border-indigo-500/30 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] flex-shrink-0 text-xs font-semibold min-h-[40px] px-4 py-2 rounded-xl inline-flex items-center gap-1.5 transition-all">
        <svg class="w-4 h-4 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        New Campaign &rarr;
    </a>
</div>

<div x-data="{ filter: 'all', search: '' }">

{{-- Filter chips & Search --}}
<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-6">
    <div class="inline-flex p-1 rounded-xl bg-slate-100/90 dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] shadow-xs text-xs font-semibold overflow-x-auto">
        @foreach(['all','draft','sending','completed','paused'] as $f)
        <button type="button" @click="filter = '{{ $f }}'"
                :class="filter === '{{ $f }}' ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                :aria-pressed="filter === '{{ $f }}'"
                class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap">
            {{ ucfirst($f === 'all' ? 'All campaigns' : $f) }}
        </button>
        @endforeach
    </div>

    <div class="relative w-full sm:w-64">
        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input type="text" x-model="search" placeholder="Search campaigns…"
               class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs pl-9 pr-3 py-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
    </div>
</div>

{{-- Campaign Cards --}}
<div class="space-y-4">
@forelse($campaigns as $campaign)
@php
    $sentCount = (int) $campaign->sent_count;
    $opens = $campaign->opens_count ?? 0;
    $clicks = $campaign->clicks_count ?? 0;
    $openPct = $sentCount > 0 ? round(($opens / $sentCount) * 100, 1) : 0;
    $clickPct = $sentCount > 0 ? round(($clicks / $sentCount) * 100, 1) : 0;
    $statusMeta = match($campaign->status) {
        'completed' => ['label'=>'Completed', 'cls'=>'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'],
        'sending'   => ['label'=>'Sending',   'cls'=>'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 animate-pulse'],
        'paused'    => ['label'=>'Paused',    'cls'=>'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20'],
        default     => ['label'=>'Draft',     'cls'=>'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border border-slate-200 dark:border-white/10'],
    };
@endphp
<div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:border-slate-300 dark:hover:border-white/20 transition-all duration-150"
     x-show="(filter === 'all' || filter === '{{ $campaign->status }}') && (!search || '{{ strtolower(addslashes($campaign->name)) }}'.includes(search.toLowerCase()))">

    {{-- Left: Icon + Title + Meta --}}
    <div class="flex items-start sm:items-center gap-3.5 min-w-0 flex-1">
        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('campaigns.show', $campaign->id) }}" class="text-base font-semibold text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors truncate">
                    {{ $campaign->name }}
                </a>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $statusMeta['cls'] }}">{{ $statusMeta['label'] }}</span>
            </div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 truncate">
                {{ $campaign->updated_at->format('M d, Y') }}
                @if($campaign->list) · <span class="text-slate-700 dark:text-slate-300">{{ $campaign->list->name }}</span> @endif
            </p>
        </div>
    </div>

    {{-- Middle & Right: Stats + Actions --}}
    <div class="flex items-center justify-between md:justify-end gap-6 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 dark:border-white/[0.04]">
        {{-- Stats --}}
        <div class="grid grid-cols-3 gap-2.5 sm:gap-4 text-left sm:text-center">
            <div class="bg-slate-50 dark:bg-white/[0.02] p-2.5 rounded-xl border border-slate-100 dark:border-white/[0.04] text-center min-w-[68px]">
                <p class="text-[9px] text-slate-400 uppercase tracking-wider font-semibold">Sent</p>
                <p class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white font-mono">{{ number_format($sentCount) }}</p>
            </div>
            <div class="bg-emerald-500/5 dark:bg-emerald-500/10 p-2.5 rounded-xl border border-emerald-500/15 text-center min-w-[68px]">
                <p class="text-[9px] text-emerald-600 dark:text-emerald-400 uppercase tracking-wider font-semibold">Opens</p>
                <p class="text-xs sm:text-sm font-bold font-mono {{ $openPct > 20 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white' }}">{{ $openPct }}%</p>
            </div>
            <div class="bg-slate-50 dark:bg-white/[0.02] p-2.5 rounded-xl border border-slate-100 dark:border-white/[0.04] text-center min-w-[68px]">
                <p class="text-[9px] text-slate-400 uppercase tracking-wider font-semibold">Clicks</p>
                <p class="text-xs sm:text-sm font-bold font-mono text-slate-900 dark:text-white">{{ $clickPct }}%</p>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-2 shrink-0">
            @if($campaign->status === 'draft')
            <form action="{{ route('campaigns.dispatch', $campaign) }}" method="POST"
                  x-data="{ sending: false }"
                  @submit="if(sending){ $event.preventDefault(); return false; } if(!confirm('Send this campaign to all contacts in the selected list?')){ return false; } sending = true;">
                @csrf
                <button type="submit" :disabled="sending"
                        :class="{ 'opacity-60 cursor-not-allowed': sending }"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_12px_-2px_rgba(16,185,129,0.4)] active:scale-[0.985] transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span x-text="sending ? 'Sending...' : 'Send'">Send</span>
                </button>
            </form>
            @endif

            @if(in_array($campaign->status, ['sending', 'queued']))
            <form action="{{ route('campaigns.pause', $campaign) }}" method="POST"
                  x-data="{ pausing: false }"
                  @submit="if(pausing){ $event.preventDefault(); return false; } pausing = true;">
                @csrf
                <button type="submit" :disabled="pausing"
                        :class="{ 'opacity-60 cursor-not-allowed': pausing }"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 border border-amber-500/30 text-xs font-semibold active:scale-[0.985] transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-text="pausing ? 'Pausing...' : 'Pause'">Pause</span>
                </button>
            </form>
            @endif

            @if($campaign->status === 'paused')
            <form action="{{ route('campaigns.resume', $campaign) }}" method="POST"
                  x-data="{ resuming: false }"
                  @submit="if(resuming){ $event.preventDefault(); return false; } resuming = true;">
                @csrf
                <button type="submit" :disabled="resuming"
                        :class="{ 'opacity-60 cursor-not-allowed': resuming }"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-semibold active:scale-[0.985] transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-text="resuming ? 'Resuming...' : 'Resume'">Resume</span>
                </button>
            </form>
            @endif

            <a href="{{ route('campaigns.show', $campaign->id) }}"
               class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/[0.08] hover:bg-slate-50 dark:hover:bg-white/[0.04] text-xs font-semibold shadow-xs active:scale-[0.985] transition-all">
                View &rarr;
            </a>

            <form action="{{ route('campaigns.destroy', $campaign) }}" method="POST"
                  x-data="{ deleting: false }"
                  @submit="if(deleting){ $event.preventDefault(); return false; } if(!confirm('Permanently delete this campaign?')){ return false; } deleting = true;">
                @csrf @method('DELETE')
                <button type="submit" :disabled="deleting" aria-label="Delete campaign"
                        :class="{ 'opacity-50 cursor-not-allowed': deleting }"
                        class="inline-flex items-center p-2 rounded-xl bg-white dark:bg-[#121622] text-slate-400 hover:text-rose-600 border border-slate-200/80 dark:border-white/[0.08] hover:border-rose-300 dark:hover:border-rose-900/50 shadow-xs active:scale-[0.985] transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>
@empty
<div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-16 text-center">
    <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center mx-auto mb-5 text-indigo-600 dark:text-indigo-400">
        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
    </div>
    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Draft your first campaign</h3>
    <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-2 mb-6 max-w-sm mx-auto leading-relaxed">
        Compose engaging newsletters and announcements with automated spam checking and real-time deliverability scores.
    </p>
    <a href="{{ route('campaigns.create') }}" class="btn-gradient inline-flex py-3 px-6 rounded-xl font-semibold text-sm items-center gap-2 transition-all active:scale-[0.985] shadow-md hover:shadow-indigo-500/25">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Draft First Campaign &rarr;
    </a>
</div>
@endforelse
</div>

@if($campaigns->hasPages())
    <div class="mt-6">
        {{ $campaigns->links() }}
    </div>
@endif

</div>

</x-layouts.app>
