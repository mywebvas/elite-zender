{{--
    Deliverability Executive Dashboard.
    All figures come from App\Services\DashboardMetrics via DashboardController.
    Option B: Neo-Elevated Dark / Obsidian Tactile Architecture.
--}}
<x-layouts.app header="Dashboard">

<div class="max-w-7xl mx-auto space-y-6" x-data="{
    timeframe: '7d',
    series: @js($activitySeries),
    hovered: null,
    get current() {
        return this.series[this.timeframe] || this.series['7d'];
    }
}">

    {{-- 1. Executive Welcoming Header (Neo-Elevated Obsidian) --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Welcome back, {{ Str::of(auth()->user()->name)->explode(' ')->first() }}
                </h1>
                @php $activeRelaysCount = $smtpAccounts->where('status', 'active')->count(); @endphp
                @if($activeRelaysCount > 0)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 text-xs font-semibold border border-emerald-200 dark:border-emerald-500/20 shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ $activeRelaysCount }} {{ Str::plural('relay', $activeRelaysCount) }} operational</span>
                    </span>
                @endif
            </div>
            <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">
                Real-time inbox placement, audience engagement, and relay health at a glance.
            </p>
        </div>
        <div class="flex items-center gap-3 flex-wrap sm:flex-nowrap">
            <div class="inline-flex p-1 rounded-xl bg-white dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 shadow-xs text-xs font-semibold">
                <button type="button" @click="timeframe = '24h'"
                        :class="timeframe === '24h' ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="px-2.5 sm:px-3 py-1 rounded-lg transition-all min-h-[32px]">
                    24h
                </button>
                <button type="button" @click="timeframe = '7d'"
                        :class="timeframe === '7d' ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="px-2.5 sm:px-3 py-1 rounded-lg transition-all min-h-[32px]">
                    7 days
                </button>
                <button type="button" @click="timeframe = '30d'"
                        :class="timeframe === '30d' ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="px-2.5 sm:px-3 py-1 rounded-lg transition-all min-h-[32px]">
                    30 days
                </button>
            </div>
            <a href="{{ route('campaigns.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold flex-shrink-0 text-xs min-h-[40px] px-4 py-2 rounded-xl shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] flex items-center gap-1.5 transition-all active:scale-[0.985]">
                <svg class="w-4 h-4 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Create Campaign &rarr;
            </a>
        </div>
    </div>

    {{-- 2. Activation Checklist Card (Royal Blue Signature Tactile) --}}
    @if(! $activation['complete'])
        <section class="bg-gradient-to-br from-[#0E3E96] via-[#12409A] to-[#0A255E] border border-blue-400/35 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_12px_36px_-8px_rgba(14,62,150,0.5)] rounded-2xl overflow-hidden text-white relative">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-gradient-to-br from-blue-400/25 to-cyan-400/0 blur-2xl"></div>
            <div class="pointer-events-none absolute -left-20 -bottom-20 h-64 w-64 rounded-full bg-gradient-to-tr from-cyan-400/20 to-transparent blur-2xl"></div>

            <div class="relative flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between border-b border-white/10">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-[10px] font-semibold tracking-wider uppercase bg-white/15 text-white border border-white/25 px-2.5 py-0.5 rounded-full">Setup Guide</span>
                        <h3 class="text-base font-bold text-white">Finish setting up</h3>
                        <span class="rounded-full bg-white/20 text-white px-2.5 py-0.5 text-xs font-bold font-mono tabular-nums">
                            {{ $activation['completed'] }}/{{ $activation['total'] }}
                        </span>
                        <span class="text-xs font-mono font-semibold text-cyan-200">({{ $activation['percent'] }}% Complete)</span>
                    </div>

                    @if($activation['next'])
                        <p class="mt-1.5 text-xs text-blue-100/90">
                            Next: <span class="font-bold text-white underline decoration-cyan-300 underline-offset-2">{{ $activation['next']['label'] }}</span>
                            <span class="text-blue-100/80 ml-1">— {{ $activation['next']['help'] }}</span>
                        </p>
                    @endif
                </div>

                <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
                    @if($activation['next'])
                        <a href="{{ $activation['next']['url'] }}"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-white hover:bg-blue-50 text-[#0E3E96] px-4 py-2 text-xs font-bold shadow-lg shadow-black/20 transition active:scale-[0.985]">
                            {{ $activation['next']['cta'] }} &rarr;
                        </a>
                    @endif
                    <a href="{{ route('onboarding') }}"
                       class="inline-flex items-center rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 px-3.5 py-2 text-xs font-semibold shadow-xs transition">
                        All steps
                    </a>
                </div>
            </div>

            <div class="relative h-2 bg-black/35" role="progressbar"
                 aria-valuenow="{{ $activation['percent'] }}" aria-valuemin="0" aria-valuemax="100"
                 aria-label="Setup progress">
                <div class="h-full bg-gradient-to-r from-cyan-400 via-teal-300 to-emerald-400 transition-all duration-500 rounded-r-full shadow-[0_0_12px_rgba(0,246,197,0.6)]"
                     style="width: {{ $activation['percent'] }}%"></div>
            </div>

            {{-- 3-Step Milestone Action Cards --}}
            @php
                $hasRelay = $smtpAccounts->isNotEmpty();
                $hasContacts = ($kpis['contacts'] ?? 0) > 0;
                $hasSent = ($kpis['sent'] ?? 0) > 0;
                $activeRelaysCount = $smtpAccounts->where('status', 'active')->count();
            @endphp
            <div class="relative p-4 bg-black/25 grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-white/10">
                <div class="p-3.5 rounded-xl border {{ $hasRelay ? 'border-cyan-400/35 bg-white/[0.08]' : 'border-white/15 bg-white/[0.04] hover:bg-white/[0.08]' }} backdrop-blur-xs flex items-center justify-between transition">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-bold {{ $hasRelay ? 'bg-cyan-400 text-[#0E3E96] shadow-xs' : 'bg-white/15 text-white border border-white/20' }}">
                            {{ $hasRelay ? '✓' : '1' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate text-white">1. Connect SMTP Relay</p>
                            <p class="text-[10px] text-blue-200/90 truncate">{{ $hasRelay ? ($activeRelaysCount.' relay operational') : 'SendGrid, SES, Postmark' }}</p>
                        </div>
                    </div>
                    @if(! $hasRelay)
                        <a href="{{ route('smtp-accounts.index') }}" class="text-[11px] font-semibold text-cyan-300 hover:text-white hover:underline shrink-0">Connect &rarr;</a>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl border {{ $hasContacts ? 'border-cyan-400/35 bg-white/[0.08]' : 'border-white/15 bg-white/[0.04] hover:bg-white/[0.08]' }} backdrop-blur-xs flex items-center justify-between transition">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-bold {{ $hasContacts ? 'bg-cyan-400 text-[#0E3E96] shadow-xs' : 'bg-white/15 text-white border border-white/20' }}">
                            {{ $hasContacts ? '✓' : '2' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate text-white">2. Import Audience</p>
                            <p class="text-[10px] text-blue-200/90 truncate">{{ $hasContacts ? (number_format($kpis['contacts']).' subscribers') : 'Upload CSV audience' }}</p>
                        </div>
                    </div>
                    @if(! $hasContacts)
                        <a href="{{ route('contacts.index') }}" class="text-[11px] font-semibold text-cyan-300 hover:text-white hover:underline shrink-0">Import &rarr;</a>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl border {{ $hasSent ? 'border-cyan-400/35 bg-white/[0.08]' : 'border-white/15 bg-white/[0.04] hover:bg-white/[0.08]' }} backdrop-blur-xs flex items-center justify-between transition">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-bold {{ $hasSent ? 'bg-cyan-400 text-[#0E3E96] shadow-xs' : 'bg-white/15 text-white border border-white/20' }}">
                            {{ $hasSent ? '✓' : '3' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate text-white">3. Send First Campaign</p>
                            <p class="text-[10px] text-blue-200/90 truncate">{{ $hasSent ? 'First broadcast dispatched' : 'Reach your subscribers' }}</p>
                        </div>
                    </div>
                    @if(! $hasSent)
                        <a href="{{ route('campaigns.create') }}" class="text-[11px] font-semibold text-cyan-300 hover:text-white hover:underline shrink-0">Compose &rarr;</a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Executive KPI Cards (Obsidian Hero Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Emails Sent --}}
        <x-stat
            label="Dispatched emails"
            :value="number_format($kpis['sent'])"
            :hint="number_format($kpis['contacts']).' subscribers reachable'"
            tone="brand"
            icon="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
            <x-slot:sparkline>
                <div class="h-6 w-full">
                    <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 24">
                        <defs>
                            <linearGradient id="spkSent" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#6366f1" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#6366f1" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $sparklines['sent']['area'] ?? 'M 0,22 L 100,22 L 100,24 L 0,24 Z' }}" fill="url(#spkSent)"/>
                        <path d="{{ $sparklines['sent']['path'] ?? 'M 0,22 L 100,22' }}" fill="none" stroke="#6366f1" stroke-width="2"/>
                    </svg>
                </div>
            </x-slot:sparkline>
        </x-stat>

        {{-- Open Rate --}}
        <x-stat
            label="Human open rate"
            :value="$kpis['open_rate'].'%'"
            :hint="number_format($kpis['opens']).' genuine opens (bot-protected)'"
            tone="success"
            icon="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
            <x-slot:sparkline>
                <div class="h-6 w-full">
                    <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 24">
                        <defs>
                            <linearGradient id="spkOpen" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $sparklines['open']['area'] ?? 'M 0,22 L 100,22 L 100,24 L 0,24 Z' }}" fill="url(#spkOpen)"/>
                        <path d="{{ $sparklines['open']['path'] ?? 'M 0,22 L 100,22' }}" fill="none" stroke="#10b981" stroke-width="2"/>
                    </svg>
                </div>
            </x-slot:sparkline>
        </x-stat>

        {{-- Click Rate --}}
        <x-stat
            label="Click engagement"
            :value="$kpis['click_rate'].'%'"
            :hint="number_format($kpis['clicks']).' subscriber interactions'"
            tone="accent"
            icon="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5">
            <x-slot:sparkline>
                <div class="h-6 w-full">
                    <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 24">
                        <defs>
                            <linearGradient id="spkClick" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#8b5cf6" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#8b5cf6" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $sparklines['click']['area'] ?? 'M 0,22 L 100,22 L 100,24 L 0,24 Z' }}" fill="url(#spkClick)"/>
                        <path d="{{ $sparklines['click']['path'] ?? 'M 0,22 L 100,22' }}" fill="none" stroke="#8b5cf6" stroke-width="2"/>
                    </svg>
                </div>
            </x-slot:sparkline>
        </x-stat>

        {{-- Bounce Rate --}}
        <x-stat
            label="Bounce rate"
            :value="$kpis['bounce_rate'].'%'"
            :hint="$kpis['bounce_rate'] < 2 ? 'Healthy — under 2%' : 'Above 2% puts delivery at risk'"
            :tone="$kpis['bounce_rate'] < 2 ? 'success' : ($kpis['bounce_rate'] < 5 ? 'warning' : 'danger')"
            icon="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6">
            <x-slot:sparkline>
                <div class="h-6 w-full">
                    <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 24">
                        <defs>
                            <linearGradient id="spkBounce" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="{{ $kpis['bounce_rate'] < 2 ? '#10b981' : '#f43f5e' }}" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="{{ $kpis['bounce_rate'] < 2 ? '#10b981' : '#f43f5e' }}" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $sparklines['bounce']['area'] ?? 'M 0,22 L 100,22 L 100,24 L 0,24 Z' }}" fill="url(#spkBounce)"/>
                        <path d="{{ $sparklines['bounce']['path'] ?? 'M 0,22 L 100,22' }}" fill="none" stroke="{{ $kpis['bounce_rate'] < 2 ? '#10b981' : '#f43f5e' }}" stroke-width="2"/>
                    </svg>
                </div>
            </x-slot:sparkline>
        </x-stat>
    </div>

    {{-- 4. Main Body: Activity Curve & Relay Infrastructure (12 cols) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Left 8 cols: Sending Activity + Recent Campaigns --}}
        <div class="lg:col-span-8 space-y-6">

            {{-- Broadcast & Delivery Activity (Neo-Elevated Obsidian) --}}
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-xs dark:shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-6px_rgba(0,0,0,0.5)] rounded-2xl p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100 dark:border-white/[0.06] flex-wrap gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-semibold tracking-wider uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/20 px-2 py-0.5 rounded-full">Velocity</span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Broadcast & Delivery Activity</h3>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dispatched messages and recipient engagement over time</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 dark:bg-white/[0.05] dark:text-slate-300 border border-slate-200 dark:border-white/10">
                            <span class="w-2 h-2 rounded-full bg-indigo-600"></span> Dispatched
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Opened
                        </span>
                    </div>
                </div>

                {{-- Smooth Dynamic Activity Curve with Obsidian Floating Tooltip --}}
                <div class="relative w-full h-48 pt-2" @mouseleave="hovered = null">
                    {{-- Floating Tooltip --}}
                    <div x-show="hovered" x-cloak
                         class="pointer-events-none absolute z-20 -top-3 transition-all duration-75 px-3 py-2 rounded-xl bg-slate-900 text-white dark:bg-[#141A29] border border-slate-700 dark:border-white/15 shadow-xl text-xs font-semibold"
                         :style="`left: clamp(10px, calc(${hovered ? hovered.x / 600 * 100 : 0}% - 60px), calc(100% - 140px));`">
                        <div class="font-bold text-[11px] border-b border-white/10 pb-1 text-slate-300" x-text="hovered ? hovered.label : ''"></div>
                        <div class="flex items-center gap-3 pt-1 text-[11px]">
                            <span class="flex items-center gap-1 text-indigo-400 font-semibold">
                                <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                                <span x-text="(hovered ? hovered.dispatched : 0) + ' sent'"></span>
                            </span>
                            <span class="flex items-center gap-1 text-emerald-400 font-semibold">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span x-text="(hovered ? hovered.opened : 0) + ' opens'"></span>
                            </span>
                        </div>
                    </div>

                    <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 600 160">
                        <defs>
                            <linearGradient id="chartSentGrad" x1="0%" x2="0%" y1="0%" y2="100%">
                                <stop offset="0%" stop-color="#6366f1" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#6366f1" stop-opacity="0.0"/>
                            </linearGradient>
                            <linearGradient id="chartOpenGrad" x1="0%" x2="0%" y1="0%" y2="100%">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.2"/>
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        {{-- Light reference grid lines --}}
                        <line x1="0" y1="40" x2="600" y2="40" stroke="currentColor" class="text-slate-200 dark:text-white/[0.04]" stroke-width="1" stroke-dasharray="4"/>
                        <line x1="0" y1="90" x2="600" y2="90" stroke="currentColor" class="text-slate-200 dark:text-white/[0.04]" stroke-width="1" stroke-dasharray="4"/>
                        <line x1="0" y1="140" x2="600" y2="140" stroke="currentColor" class="text-slate-200 dark:text-white/[0.08]" stroke-width="1"/>

                        {{-- Dispatched Dynamic Area & Curve --}}
                        <path :d="current.dispatchedArea" fill="url(#chartSentGrad)"/>
                        <path :d="current.dispatchedPath" fill="none" stroke="#6366f1" stroke-width="2.5" stroke-linecap="round"/>

                        {{-- Opens Dynamic Area & Curve --}}
                        <path :d="current.openedArea" fill="url(#chartOpenGrad)"/>
                        <path :d="current.openedPath" fill="none" stroke="#10b981" stroke-width="2" stroke-dasharray="3 3"/>

                        {{-- Hover vertical cursor line --}}
                        <template x-if="hovered">
                            <line :x1="hovered.x" y1="0" :x2="hovered.x" y2="160" stroke="#6366f1" stroke-width="1.5" stroke-dasharray="3 3" opacity="0.6"/>
                        </template>

                        {{-- Hover indicator dots --}}
                        <template x-if="hovered">
                            <g>
                                <circle :cx="hovered.x" :cy="hovered.yDispatched" r="5" fill="#6366f1" stroke="#FFFFFF" stroke-width="2"/>
                                <circle :cx="hovered.x" :cy="hovered.yOpened" r="4" fill="#10b981" stroke="#FFFFFF" stroke-width="2"/>
                            </g>
                        </template>

                        {{-- Invisible hover interactive capture targets for each point --}}
                        <template x-for="(pt, idx) in current.points" :key="idx">
                            <rect :x="Math.max(0, pt.x - (600 / current.points.length / 2))"
                                  y="0"
                                  :width="Math.max(16, 600 / current.points.length)"
                                  height="160"
                                  fill="transparent"
                                  class="cursor-pointer"
                                  @mouseenter="hovered = pt" />
                        </template>
                    </svg>
                </div>

                {{-- Summary row --}}
                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/[0.06] grid grid-cols-3 gap-3 sm:gap-4 text-center">
                    <div class="bg-slate-50 dark:bg-white/[0.02] p-2.5 rounded-xl border border-slate-200/60 dark:border-white/[0.06]">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Total Dispatched</div>
                        <div class="text-base font-bold text-slate-900 dark:text-white tabular-nums" x-text="timeframe === '7d' ? '{{ number_format($kpis['sent']) }}' : current.totalDispatched.toLocaleString()">{{ number_format($kpis['sent']) }}</div>
                    </div>
                    <div class="bg-emerald-50/50 dark:bg-emerald-500/5 p-2.5 rounded-xl border border-emerald-200/60 dark:border-emerald-500/10">
                        <div class="text-[11px] font-semibold uppercase text-emerald-700 dark:text-emerald-400">Delivery Rate</div>
                        <div class="text-base font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">
                            {{ $kpis['sent'] > 0 ? number_format(max(0, 100 - $kpis['bounce_rate']), 1) : '100' }}%
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-white/[0.02] p-2.5 rounded-xl border border-slate-200/60 dark:border-white/[0.06]">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Unsubscribes</div>
                        <div class="text-base font-bold text-slate-700 dark:text-slate-300 tabular-nums">{{ number_format($kpis['unsubscribed']) }}</div>
                    </div>
                </div>
            </div>

            {{-- Recent Campaigns Table (Neo-Elevated Obsidian) --}}
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-xs dark:shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-6px_rgba(0,0,0,0.5)] rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-semibold tracking-wider uppercase bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300 px-2 py-0.5 rounded-full">Broadcasts</span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Recent broadcasts</h3>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Latest campaigns dispatched or in progress</p>
                    </div>
                    <a href="{{ route('campaigns.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        View all &rarr;
                    </a>
                </div>

                @php
                    $statusTones = [
                        'draft' => 'bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-400 border-slate-200 dark:border-white/10',
                        'sending' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400 border-amber-200 dark:border-amber-500/20 animate-pulse',
                        'sent' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20',
                        'failed' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400 border-rose-200 dark:border-rose-500/20',
                        'cancelled' => 'bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-400 border-slate-200 dark:border-white/10',
                    ];
                @endphp

                @forelse($recentCampaigns->take(3) as $c)
                    <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-white/[0.04] last:border-0 hover:bg-slate-50/60 dark:hover:bg-white/[0.02] transition-colors flex items-center justify-between gap-3 sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $statusTones[$c->status] ?? $statusTones['draft'] }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                                <span class="text-[11px] text-slate-400">{{ $c->created_at->diffForHumans() }}</span>
                            </div>
                            <a href="{{ route('campaigns.show', $c->id) }}" class="text-sm font-semibold text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors truncate block">
                                {{ $c->name }}
                            </a>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $c->subject }}</p>
                        </div>

                        <div class="flex items-center gap-3 sm:gap-6 text-right flex-shrink-0">
                            <div>
                                <div class="text-[10px] font-semibold uppercase text-slate-400">Delivered</div>
                                <div class="text-xs font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($c->delivered_count ?? 0) }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-semibold uppercase text-slate-400">Open %</div>
                                <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                    {{ ($c->sent_count ?? 0) > 0 ? round((($c->opened_count ?? 0) / $c->sent_count) * 100, 1) : 0 }}%
                                </div>
                            </div>
                            <a href="{{ route('campaigns.show', $c->id) }}" class="p-2 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 text-slate-400 hover:text-slate-600 dark:hover:text-white transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">No campaigns yet</h4>
                        <p class="mx-auto mt-1 mb-4 max-w-xs text-xs text-slate-500 dark:text-slate-400">
                            Your next broadcast starts here. Compose your message, run our pre-flight spam check, and reach your subscribers with confidence.
                        </p>
                        <a href="{{ route('campaigns.create') }}" class="btn-gradient inline-flex px-4 py-2 text-xs font-semibold rounded-xl shadow-xs transition active:scale-[0.985]">
                            Draft First Campaign &rarr;
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right 4 cols: Sending Infrastructure & Quota (Neo-Elevated Obsidian) --}}
        <div class="lg:col-span-4 space-y-6">

            <div class="bg-gradient-to-br from-[#0E3E96] via-[#12409A] to-[#0A255E] border border-blue-400/35 shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_12px_36px_-8px_rgba(14,62,150,0.5)] rounded-2xl p-5 text-white relative overflow-hidden">
                <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-blue-400/20 blur-2xl"></div>
                <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-cyan-400/15 blur-2xl"></div>

                <div class="relative flex items-center justify-between mb-3 pb-2 border-b border-white/10">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-semibold tracking-wider uppercase bg-white/15 text-white border border-white/20 px-2 py-0.5 rounded-full">Security</span>
                        <h3 class="text-sm font-bold text-white">Deliverability Health</h3>
                    </div>
                    <a href="{{ route('bounces.index') }}" class="text-xs font-semibold text-cyan-200 hover:text-white hover:underline transition">Shield &rarr;</a>
                </div>

                {{-- Deliverability Gauge & Score --}}
                <div class="relative flex items-center gap-4 py-3.5 px-3.5 rounded-xl bg-white/[0.08] border border-white/15 backdrop-blur-xs mb-4">
                    <div class="relative flex items-center justify-center shrink-0">
                        <svg class="w-14 h-14 transform -rotate-90" viewBox="0 0 36 36">
                            <path class="text-white/20" stroke-width="3.5" stroke="currentColor" fill="none"
                                  d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            <path class="{{ $deliverability['color'] === 'emerald' ? 'text-emerald-300' : ($deliverability['color'] === 'indigo' ? 'text-cyan-300' : ($deliverability['color'] === 'amber' ? 'text-amber-300' : 'text-rose-300')) }}"
                                  stroke-dasharray="{{ $deliverability['score'] }}, 100" stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none"
                                  d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        </svg>
                        <span class="absolute font-mono text-sm font-bold text-white">{{ $deliverability['score'] }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                            <span class="text-xs font-semibold uppercase tracking-wider text-blue-200/80">Reputation</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $deliverability['color'] === 'emerald' ? 'bg-emerald-400/20 text-emerald-200 border-emerald-400/30' : ($deliverability['color'] === 'indigo' ? 'bg-cyan-400/20 text-cyan-200 border-cyan-400/30' : ($deliverability['color'] === 'amber' ? 'bg-amber-400/20 text-amber-200 border-amber-400/30' : 'bg-rose-400/20 text-rose-200 border-rose-400/30')) }}">
                                {{ $deliverability['grade'] }}
                            </span>
                        </div>
                        <p class="text-[11px] font-medium leading-relaxed text-blue-100/90">{{ $deliverability['advice'] }}</p>
                    </div>
                </div>

                @php
                    $activeRelays = $smtpAccounts->where('status', 'active');
                @endphp

                <div class="relative space-y-3 mb-4">
                    <div class="flex items-center justify-between text-xs border-b border-white/10 pb-2">
                        <span class="text-blue-200/80">Active SMTP relays</span>
                        <span class="font-semibold {{ $activeRelays->isNotEmpty() ? 'text-cyan-300' : 'text-rose-300' }}">
                            {{ $activeRelays->isNotEmpty() ? $activeRelays->count().' connected' : 'None configured' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs border-b border-white/10 pb-2">
                        <span class="text-blue-200/80">Bounce rate</span>
                        <span class="font-semibold {{ $deliverability['bounce_rate'] < 2 ? 'text-emerald-300' : ($deliverability['bounce_rate'] < 5 ? 'text-amber-300' : 'text-rose-300') }}">
                            {{ $deliverability['bounce_rate'] }}%
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs border-b border-white/10 pb-2">
                        <span class="text-blue-200/80">Spam complaints</span>
                        <span class="font-semibold {{ $deliverability['complaint_rate'] < 0.1 ? 'text-emerald-300' : 'text-rose-300' }}">
                            {{ $deliverability['complaint_rate'] }}%
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-blue-200/80">Unsubscribed</span>
                        <span class="font-semibold text-white tabular-nums">{{ number_format($kpis['unsubscribed']) }}</span>
                    </div>
                </div>

                @if($activeRelays->isNotEmpty())
                    <div class="relative border-t border-white/10 pt-3">
                        <div class="text-[11px] font-semibold text-blue-200/80 uppercase tracking-wider mb-2">Relay Quotas</div>
                        <ul class="space-y-3">
                            @foreach($activeRelays as $relay)
                                @php $used = $relay->daily_limit > 0 ? min(100, (int) round($relay->sent_today / $relay->daily_limit * 100)) : 0; @endphp
                                <li class="bg-white/[0.08] p-2.5 rounded-xl border border-white/10 backdrop-blur-xs">
                                    <div class="flex items-center justify-between text-xs mb-1.5 font-medium">
                                        <span class="text-white truncate">{{ $relay->name }}</span>
                                        <span class="text-blue-200/80 tabular-nums text-[11px]">{{ number_format($relay->sent_today) }} / {{ number_format($relay->daily_limit) }}</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-black/35 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300 {{ $used > 90 ? 'bg-rose-400' : ($used > 70 ? 'bg-amber-300' : 'bg-cyan-400 shadow-[0_0_8px_rgba(0,246,197,0.5)]') }}" style="width: {{ $used }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="relative border-t border-white/10 pt-3">
                        <a href="{{ route('smtp-accounts.index') }}"
                           class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-white hover:bg-blue-50 text-[#0E3E96] text-xs font-bold shadow-lg transition-colors min-h-[44px]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Connect a sending relay &rarr;
                        </a>
                    </div>
                @endif
            </div>

            {{-- Deliverability Best Practice Card --}}
            <div class="bg-slate-50/50 dark:bg-white/[0.02] border border-slate-200/60 dark:border-white/[0.06] rounded-2xl p-5">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Reputation Guarantee</h4>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 leading-relaxed">
                    Automatic bounce suppression, 2048-bit DKIM signatures, and rate-limited pool rotation keep your sending domain out of spam folders.
                </p>
            </div>

        </div>
    </div>

</div>

</x-layouts.app>
