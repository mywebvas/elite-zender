<x-layouts.app header="Automations">

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
    <div>
        <div class="flex items-center gap-2">
            <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Automations</span>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">Workflow Automations</h1>
            <span class="text-[11px] font-semibold font-mono bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2 py-0.5 rounded-full">
                {{ $automations->total() }} Flows
            </span>
        </div>
        <p class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Nurture subscribers, onboard new customers, and re-engage dormant contacts on autopilot.</p>
    </div>
    <a href="{{ route('automations.create') }}" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/30 active:scale-[0.985] font-semibold text-xs sm:text-sm px-4 py-2 rounded-xl self-start sm:self-auto inline-flex items-center gap-1.5 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        New Automation &rarr;
    </a>
</div>

{{-- Turn-Key Automation Blueprints (6 Battle-Tested Customer Journeys) --}}
<div class="mb-8 p-5 bg-gradient-to-br from-indigo-50/50 via-white to-slate-50 dark:from-white/[0.03] dark:via-[#0E131F] dark:to-transparent border border-slate-200/80 dark:border-white/[0.08] rounded-3xl shadow-xs">
    <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <span>⚡ 6 Turn-Key Automation Blueprints</span>
                <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">Zero Blank Canvas</span>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Deploy proven customer journeys designed for maximum engagement, high conversion, and inbox placement.</p>
        </div>
        <span class="text-[11px] font-mono font-medium text-slate-400">1-Click Instant Deploy</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($templates as $tpl)
            <div class="p-4 rounded-2xl bg-white dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] shadow-xs flex flex-col justify-between hover:border-indigo-500/40 hover:shadow-md transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xl">{{ $tpl['icon'] }}</span>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] font-mono uppercase font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-500/10 px-2 py-0.5 rounded-md">
                                {{ count($tpl['steps']) }} Steps
                            </span>
                            <span class="text-[9px] uppercase font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-white/5 px-2 py-0.5 rounded-md">
                                {{ $tpl['badge'] }}
                            </span>
                        </div>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white">{{ $tpl['name'] }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">{{ $tpl['description'] }}</p>
                </div>
                <a href="{{ route('automations.create', ['blueprint' => $tpl['id']]) }}"
                   class="mt-4 w-full py-2 px-3 text-center rounded-xl bg-indigo-50 hover:bg-indigo-600 hover:text-white dark:bg-indigo-500/10 dark:hover:bg-indigo-600 dark:text-indigo-300 dark:hover:text-white text-indigo-600 text-xs font-bold transition flex items-center justify-center gap-1">
                    <span>Use Blueprint</span>
                    <span>&rarr;</span>
                </a>
            </div>
        @endforeach
    </div>
</div>

@if($automations->isEmpty())
<x-empty-state
    icon="automation"
    eyebrow="Hands-Free Growth"
    title="Put your subscriber engagement on autopilot"
    description="Set up automated sequences that welcome new subscribers, deliver lead magnets, or follow up when contacts take key actions."
    actionText="Create Your First Flow &rarr;"
    :actionUrl="route('automations.create')"
/>
@else
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @foreach($automations as $auto)
    <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-slate-300 dark:hover:border-white/20 transition-all duration-150">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $auto->is_active ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border border-slate-200 dark:border-white/10' }}">
                    @if($auto->is_active)
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    @endif
                    {{ $auto->is_active ? 'LIVE ACTIVE' : 'DRAFT' }}
                </span>
            </div>

            <div class="mt-4">
                <h3 class="font-semibold text-base text-slate-900 dark:text-white tracking-tight truncate">{{ $auto->name }}</h3>
                <div class="flex items-center gap-2 mt-2 flex-wrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-medium font-mono bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                        ⚡ {{ ucwords(str_replace('_', ' ', $auto->trigger_type)) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-400 tabular-nums">
                        {{ $auto->steps_count }} {{ Str::plural('step', $auto->steps_count) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 pt-3 border-t border-slate-100 dark:border-white/[0.04]">
            <a href="{{ route('automations.edit', $auto->id) }}"
               class="flex-1 text-center py-2 px-3 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] hover:bg-slate-50 dark:hover:bg-white/[0.04] shadow-xs active:scale-[0.985] transition-all">
                Edit Flow &rarr;
            </a>
            <form action="{{ route('automations.destroy', $auto->id) }}" method="POST"
                  onsubmit="return confirm('Delete this automation? Any contacts currently in this sequence will stop receiving steps.')" class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-medium text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 border border-transparent hover:border-rose-300 dark:hover:border-rose-900/50 hover:bg-rose-50 dark:hover:bg-rose-950/30 active:scale-[0.985] transition-all">
                    Delete
                </button>
            </form>
        </div>
    </div>
    @endforeach
</div>
@if($automations->hasPages())
<div class="mt-6">{{ $automations->links() }}</div>
@endif
@endif

</x-layouts.app>
