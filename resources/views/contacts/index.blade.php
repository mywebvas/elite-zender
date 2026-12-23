{{--
    Audience & Contacts Directory.
    Option B: Neo-Elevated Dark / Obsidian Tactile Architecture.
--}}
<x-layouts.app header="Audience">
    <div class="space-y-6" x-data="{ importOpen: false, addOpen: false }">

        {{-- Page Header & Actions --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-semibold tracking-widest uppercase bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 px-2.5 py-0.5 rounded-full">Audience</span>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">Subscribers</h1>
                </div>
                <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Manage your audience, create smart segments, and keep your list clean for high inbox placement.</p>
            </div>
            
            <div class="flex items-center gap-2.5 flex-wrap">
                <button type="button" @click="importOpen = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/[0.08] text-xs font-semibold hover:bg-slate-50 dark:hover:bg-white/[0.04] shadow-xs active:scale-[0.985] transition-all">
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Import CSV &rarr;</span>
                </button>

                <button type="button" @click="addOpen = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/30 text-xs font-semibold active:scale-[0.985] transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Add Subscriber &rarr;</span>
                </button>
            </div>
        </div>

        {{-- Smart Deliverability Segment Filter Chips --}}
        <div class="inline-flex p-1 rounded-xl bg-slate-100/90 dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] shadow-xs text-xs font-medium overflow-x-auto max-w-full">
            <a href="{{ route('contacts.index', array_merge(request()->except(['segment', 'page']))) }}"
               class="px-3.5 py-1.5 rounded-lg transition-all whitespace-nowrap {{ !request('segment') ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                All Audience
            </a>
            @foreach($segments as $key => $label)
                @php $isSelected = request('segment') === $key; @endphp
                <a href="{{ route('contacts.index', array_merge(request()->except(['page']), ['segment' => $key])) }}"
                   class="px-3.5 py-1.5 rounded-lg transition-all whitespace-nowrap flex items-center gap-1.5 {{ $isSelected ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </div>

        {{-- Filters & Search Bar --}}
        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_4px_16px_-4px_rgba(0,0,0,0.4)] rounded-2xl p-4">
            <form method="GET" action="{{ route('contacts.index') }}" class="flex flex-col md:flex-row items-center gap-3">
                {{-- Search Bar --}}
                <div class="relative flex-1 w-full">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           @input.debounce.400ms="$el.form.requestSubmit()"
                           placeholder="Search by email, first name, last name…"
                           class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] shadow-xs pl-10 pr-3 py-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition">
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                    {{-- Filter by List --}}
                    <select name="list_id" @change="$el.form.requestSubmit()" class="rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] shadow-xs px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">All Lists</option>
                        @foreach($lists as $list)
                            <option value="{{ $list->id }}" @selected(request('list_id') == $list->id)>
                                {{ $list->name }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Filter by Tag --}}
                    <select name="tag_id" @change="$el.form.requestSubmit()" class="rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] shadow-xs px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">All Tags</option>
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" @selected(request('tag_id') == $tag->id)>
                                {{ $tag->name }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Filter by Status --}}
                    <select name="status" @change="$el.form.requestSubmit()" class="rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] shadow-xs px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Subscribed</option>
                        <option value="unsubscribed" @selected(request('status') === 'unsubscribed')>Unsubscribed</option>
                        <option value="bounced" @selected(request('status') === 'bounced')>Bounced</option>
                        <option value="complained" @selected(request('status') === 'complained')>Complained</option>
                    </select>

                    {{-- Smart Segment Filter --}}
                    <select name="segment" @change="$el.form.requestSubmit()" class="rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] shadow-xs px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">All Smart Segments</option>
                        @foreach($segments as $key => $label)
                            <option value="{{ $key }}" @selected(request('segment') === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    @if(request()->anyFilled(['search', 'list_id', 'tag_id', 'status', 'segment']))
                        <a href="{{ route('contacts.index') }}" class="px-3 py-2 text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 border border-rose-500/20 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors">
                            Reset
                        </a>
                    @else
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white dark:bg-white/10 dark:text-white border border-slate-700 dark:border-white/10 text-xs font-semibold shadow-xs hover:bg-slate-800 transition-colors">
                            Filter
                        </button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Contacts Table Card --}}
        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 dark:divide-white/[0.04]">
                    <thead class="bg-slate-50/75 dark:bg-[#121622]">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Email</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tags</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Added</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04] bg-white dark:bg-[#0E131F]">
                        @forelse($contacts as $contact)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ $contact->email }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs font-medium text-slate-600 dark:text-slate-400">
                                    {{ trim($contact->first_name . ' ' . $contact->last_name) ?: '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs">
                                    @if($contact->status === 'active')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Subscribed
                                        </span>
                                    @elseif($contact->status === 'unsubscribed')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border border-slate-200 dark:border-white/10">
                                            Unsubscribed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            {{ ucfirst($contact->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs">
                                    <div class="flex gap-1.5 flex-wrap">
                                        @forelse($contact->tags as $tag)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                                {{ $tag->name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-400 font-mono">
                                    {{ $contact->created_at->format('M j, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-xs">
                                    <form action="{{ route('contacts.destroy', $contact->id) }}" method="POST"
                                          x-data="{ deleting: false }"
                                          @submit="if(deleting){ $event.preventDefault(); return false; } if(!confirm('Delete this subscriber from your audience?')){ return false; } deleting = true;"
                                          class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="deleting"
                                                :class="{ 'opacity-50 cursor-not-allowed': deleting }"
                                                class="px-2.5 py-1 rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] hover:bg-rose-50 dark:hover:bg-rose-500/10 text-slate-500 hover:text-rose-600 hover:border-rose-300 dark:hover:border-rose-500/30 shadow-xs active:scale-[0.985] transition-colors font-medium">
                                            <span x-text="deleting ? 'Deleting...' : 'Delete'">Delete</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center mx-auto mb-4 text-indigo-600 dark:text-indigo-400">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Start building your audience</h3>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-6 max-w-sm mx-auto leading-relaxed">
                                        Upload a subscriber CSV or add contacts directly. We automatically filter duplicates and invalid syntax to keep your bounce rate near zero.
                                    </p>
                                    <div class="flex items-center justify-center gap-3">
                                        <button type="button" @click="importOpen = true" class="btn-gradient px-4 py-2 rounded-xl text-xs font-semibold shadow-xs active:scale-[0.985] transition-all">
                                            Import CSV List &rarr;
                                        </button>
                                        <button type="button" @click="addOpen = true" class="bg-white dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] shadow-xs active:scale-[0.985] px-4 py-2 rounded-xl text-xs font-semibold transition-all">
                                            Add Single Contact
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($contacts->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 dark:border-white/[0.04] bg-slate-50/50 dark:bg-[#0E131F]">
                    {{ $contacts->links() }}
                </div>
            @endif
        </div>

        {{-- Import CSV Modal --}}
        <script nonce="{{ $cspNonce ?? '' }}" data-cfasync="false">
            window.csvImportModal = () => ({
                loading: false,
                fileName: '',
                rowCountEstimate: 0,
                detectedHeaders: [],
                hasEmailCol: false,
                sampleRows: [],
                parseFile(e) {
                    const file = e.target.files[0];
                    if (!file) return;
                    this.fileName = file.name;
                    const reader = new FileReader();
                    reader.onload = (event) => {
                        const text = event.target.result;
                        const lines = text.split(/\r?\n/).filter(l => l.trim().length > 0);
                        if (lines.length > 0) {
                            this.rowCountEstimate = lines.length - 1;
                            const headers = lines[0].split(',').map(h => h.trim().replace(/^['"]|['"]$/g, ''));
                            this.detectedHeaders = headers;
                            this.hasEmailCol = headers.some(h => /email|e-mail/i.test(h));
                            this.sampleRows = lines.slice(1, 4).map(line => line.split(',').map(c => c.trim().replace(/^['"]|['"]$/g, '')));
                        }
                    };
                    reader.readAsText(file.slice(0, 10240));
                }
            });
        </script>
        <x-modal x-show="importOpen" @close-modal="importOpen = false" title="Import Contacts">
            <form action="{{ route('contacts.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                  x-data="csvImportModal()"
                  @submit="if(loading){ $event.preventDefault(); return false; } loading = true;">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Choose your contact list (.csv)</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required @change="parseFile($event)"
                           class="block w-full text-xs font-medium text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-white/[0.08] rounded-xl p-2 bg-slate-50 dark:bg-white/[0.02] file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 transition">
                    <p class="mt-2 text-[11px] text-slate-400">Select a spreadsheet or CSV export from your previous email tool. Your file just needs an email column. First name, last name, and tags will be imported automatically if present.</p>
                    @error('csv_file')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>

                {{-- Live Client-side Sample Mapper Preview --}}
                <div x-show="fileName && detectedHeaders.length > 0" x-cloak class="p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.08] shadow-xs space-y-3">
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span class="text-slate-900 dark:text-white flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full" :class="hasEmailCol ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                            <span x-text="fileName"></span>
                        </span>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded-full border font-semibold"
                              :class="hasEmailCol ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20'"
                              x-text="hasEmailCol ? '✓ Email column found' : '⚠️ We couldn\'t find an email column'"></span>
                    </div>

                    {{-- Sample preview table --}}
                    <div class="overflow-x-auto rounded-lg border border-slate-200/80 dark:border-white/[0.08]">
                        <table class="min-w-full text-[11px] divide-y divide-slate-100 dark:divide-white/[0.04]">
                            <thead class="bg-slate-100/70 dark:bg-[#121622]">
                                <tr>
                                    <template x-for="(col, idx) in detectedHeaders.slice(0, 4)" :key="idx">
                                        <th class="px-3 py-1.5 text-left font-semibold text-slate-700 dark:text-slate-300 font-mono" x-text="col"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04] bg-white dark:bg-[#0E131F]">
                                <template x-for="(row, rIdx) in sampleRows" :key="rIdx">
                                    <tr>
                                        <template x-for="(val, vIdx) in row.slice(0, 4)" :key="vIdx">
                                            <td class="px-3 py-1 text-slate-600 dark:text-slate-400 font-medium truncate max-w-[120px]" x-text="val"></td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center gap-1.5 text-[10px] font-medium text-slate-500 dark:text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>✓ Duplicate addresses and invalid email formats will be cleaned up automatically.</span>
                    </div>
                </div>
                
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Add to a list (optional)</label>
                    <select name="list_id" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-700 dark:text-slate-300 @error('list_id') ring-rose-400 @enderror">
                        <option value="">None (import to all contacts)</option>
                        @foreach($lists as $list)
                            <option value="{{ $list->id }}">{{ $list->name }}</option>
                        @endforeach
                    </select>
                    @error('list_id')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>

                <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                    <button type="button" @click="importOpen = false" class="px-4 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-300 text-xs font-semibold shadow-xs active:scale-[0.985] hover:bg-slate-50 dark:hover:bg-white/[0.04]">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all" x-bind:disabled="loading">
                        <svg x-show="loading" class="w-4 h-4 animate-spin mr-1.5 inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        <span x-show="!loading">Import Contacts &rarr;</span>
                        <span x-show="loading">Importing…</span>
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Add Single Contact Modal --}}
        <x-modal x-show="addOpen" @close-modal="addOpen = false" title="Add Contact">
            <form action="{{ route('contacts.store') }}" method="POST" class="space-y-4" x-data="{ saving: false }" @submit="if(saving){ $event.preventDefault(); return false; } saving = true;">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="contact-email">Email Address</label>
                    <input id="contact-email" type="email" name="email" required class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="name@domain.com">
                    @error('email')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="contact-first-name">First Name</label>
                        <input id="contact-first-name" type="text" name="first_name" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" value="{{ old('first_name') }}" placeholder="Alex">
                        @error('first_name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="contact-last-name">Last Name</label>
                        <input id="contact-last-name" type="text" name="last_name" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" value="{{ old('last_name') }}" placeholder="Smith">
                        @error('last_name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="contact-list-id">Add to List</label>
                    <select id="contact-list-id" name="list_id" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">No List</option>
                        @foreach($lists as $list)
                            <option value="{{ $list->id }}" {{ request('list_id') == $list->id ? 'selected' : '' }}>{{ $list->name }}</option>
                        @endforeach
                    </select>
                    @error('list_id')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1" for="contact-tags">Tags (comma separated)</label>
                    <input id="contact-tags" type="text" name="tags" placeholder="vip, customer, newsletter" class="w-full rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0E131F] shadow-xs p-2 text-xs font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" value="{{ old('tags') }}">
                    @error('tags')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>
                <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                    <button type="button" @click="addOpen = false" class="px-4 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-300 text-xs font-semibold shadow-xs active:scale-[0.985] hover:bg-slate-50 dark:hover:bg-white/[0.04]">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all" x-bind:disabled="saving">
                        <svg x-show="saving" class="w-4 h-4 animate-spin mr-1.5 inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        <span x-show="!saving">Add Contact &rarr;</span><span x-show="saving">Adding…</span>
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
