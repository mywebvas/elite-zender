{{--
    Contact Lists Management.
    Option B: Neo-Elevated Dark / Obsidian Tactile Architecture.
--}}
<x-layouts.app header="Lists">

<div class="max-w-7xl mx-auto space-y-6" x-data="{ open: false, saving: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Segments</span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Contact Lists</h1>
            </div>
            <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Segment your audience into targeted lists for focused broadcasts and automated sequences.</p>
        </div>
        <div>
            <button type="button" @click="open = true" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/30 active:scale-[0.985] flex-shrink-0 text-xs font-semibold min-h-[40px] px-4 py-2 rounded-xl inline-flex items-center gap-1.5 transition-all">
                <svg class="w-4 h-4 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                New List &rarr;
            </button>

            <x-modal x-show="open" @close-modal="open = false" title="Create New List">
                <form action="{{ route('lists.store') }}" method="POST" @submit="if(saving){ $event.preventDefault(); return false; } saving = true;" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="list-name">List Name</label>
                        <input id="list-name" type="text" name="name" required class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2.5 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="e.g. Newsletter Subscribers">
                        @error('name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="list-description">Description <span class="text-slate-400 font-normal">(optional)</span></label>
                        <textarea id="list-description" name="description" rows="3" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2.5 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 resize-none" placeholder="What is this list for?"></textarea>
                    </div>
                    <div class="flex gap-3 pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                        <button type="button" @click="open = false" class="px-4 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-300 text-xs font-semibold shadow-xs active:scale-[0.985] hover:bg-slate-50 dark:hover:bg-white/[0.04]">Cancel</button>
                        <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all" x-bind:disabled="saving">
                            <svg x-show="saving" class="w-4 h-4 animate-spin mr-1.5 inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <span x-show="!saving">Create List &rarr;</span><span x-show="saving">Creating…</span>
                        </button>
                    </div>
                </form>
            </x-modal>
        </div>
    </div>

    @if($lists->isEmpty())
        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-16 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center mx-auto mb-4 text-indigo-600 dark:text-indigo-400">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h3 class="text-xl font-bold text-slate-900 dark:text-white">Segment your audience with lists</h3>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-6 max-w-sm mx-auto leading-relaxed">
                Create targeted subscriber groups based on interests, signup sources, or engagement to send more relevant emails.
            </p>
            <button type="button" @click="open = true" class="btn-gradient inline-flex py-3 px-6 rounded-xl font-semibold text-sm items-center gap-2 transition-all active:scale-[0.985] shadow-md hover:shadow-indigo-500/25">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Create Your First List &rarr;
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($lists as $list)
            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-6 flex flex-col justify-between gap-4 hover:border-slate-300 dark:hover:border-white/20 transition-all duration-150">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center flex-shrink-0 text-indigo-600 dark:text-indigo-400">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <form action="{{ route('lists.destroy', $list->id) }}" method="POST"
                          x-data="{ deleting: false }"
                          @submit="if(deleting){ $event.preventDefault(); return false; } if(!confirm('Delete this list? Subscribers in this list will remain safely in your contacts directory.')){ return false; } deleting = true;" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" :disabled="deleting" title="Delete list"
                                :class="{ 'opacity-50 cursor-not-allowed': deleting }"
                                class="p-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-400 hover:text-rose-600 hover:border-rose-300 dark:hover:border-rose-500/30 shadow-xs active:scale-[0.985] transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="flex-1 min-w-0">
                    <a href="{{ route('contacts.index', ['list_id' => $list->id]) }}"
                       class="text-lg font-semibold text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors truncate block">
                        {{ $list->name }}
                    </a>
                    @if($list->description)
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 leading-relaxed">{{ $list->description }}</p>
                    @else
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1 italic">No description provided</p>
                    @endif
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-white/[0.04]">
                    <div>
                        <p class="text-2xl font-bold font-mono tracking-tight text-slate-900 dark:text-white tabular-nums">{{ number_format($list->contacts_count) }}</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">subscribers</p>
                    </div>
                    <a href="{{ route('contacts.index', ['list_id' => $list->id]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 hover:bg-indigo-500/20 text-xs font-semibold active:scale-[0.985] transition-colors">
                        View contacts &rarr;
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>

</x-layouts.app>
