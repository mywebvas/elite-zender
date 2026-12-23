<x-layouts.app header="Lead Capture Forms">

<div class="max-w-7xl mx-auto space-y-6" x-data="{
    embedModal: false,
    selectedForm: null,
    copiedHtml: false,
    copiedJs: false,
    openEmbed(form) {
        this.selectedForm = form;
        this.embedModal = true;
    },
    copy(text, type) {
        navigator.clipboard.writeText(text);
        if (type === 'html') {
            this.copiedHtml = true;
            setTimeout(() => this.copiedHtml = false, 2000);
        } else {
            this.copiedJs = true;
            setTimeout(() => this.copiedJs = false, 2000);
        }
    }
}">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Audience Growth</span>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">Lead Capture Forms</h1>
                <span class="text-[11px] font-semibold font-mono bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2 py-0.5 rounded-full">
                    {{ $forms->total() }} Embeds
                </span>
            </div>
            <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Turn website visitors into subscribers with high-converting, embeddable signup forms.</p>
        </div>
        <a href="{{ route('lead-forms.create') }}" class="bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] border border-indigo-500/30 active:scale-[0.985] font-semibold text-xs sm:text-sm px-4 py-2 rounded-xl inline-flex items-center gap-1.5 self-start sm:self-auto shrink-0 transition-all">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Create Lead Form &rarr;
        </a>
    </div>

    {{-- Forms List --}}
    @if($forms->isEmpty())
        <x-empty-state
            icon="form"
            eyebrow="Continuous Growth"
            title="Turn visitors into subscribers automatically"
            description="Create embeddable signup forms to capture leads directly from your landing pages, blogs, and external websites into targeted lists."
            actionText="Create Lead Form &rarr;"
            :actionUrl="route('lead-forms.create')"
        />
    @else
        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl divide-y divide-slate-100 dark:divide-white/[0.04] overflow-hidden">
            @foreach($forms as $form)
                <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50/50 dark:hover:bg-white/[0.015] transition">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 mb-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white truncate">{{ $form->name }}</h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $form->is_active ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400 border-slate-200 dark:border-white/10' }}">
                                {{ $form->is_active ? 'ACTIVE' : 'DISABLED' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Target List: <span class="font-medium text-slate-800 dark:text-slate-200">{{ $form->list?->name ?? 'No list assigned' }}</span>
                            · Public Key: <code class="font-mono text-[11px] bg-slate-100 dark:bg-white/10 px-1.5 py-0.5 rounded text-slate-700 dark:text-slate-300 font-medium">{{ Str::mask($form->public_key, '*', 6, -4) }}</code>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="openEmbed({{ Js::from([
                            'name' => $form->name,
                            'public_key' => $form->public_key,
                            'endpoint' => route('api.leads.capture'),
                            'referral_url' => url('/r/'.(auth()->user()?->tenant?->referral_code ?? '')),
                        ]) }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-xs font-semibold active:scale-[0.985] transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                            Get Embed Code &rarr;
                        </button>
                        <a href="{{ route('lead-forms.edit', $form->id) }}"
                           class="p-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-500 hover:text-slate-900 dark:hover:text-white shadow-xs active:scale-[0.985] transition-all"
                           title="Edit Form">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <form action="{{ route('lead-forms.destroy', $form->id) }}" method="POST"
                              onsubmit="return confirm('Permanently delete this form? Submissions from existing embeds will fail.');">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="p-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] hover:bg-rose-50 dark:hover:bg-rose-500/10 text-slate-400 hover:text-rose-600 hover:border-rose-300 dark:hover:border-rose-500/30 shadow-xs active:scale-[0.985] transition-all"
                                    title="Delete Form">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $forms->links() }}</div>
    @endif

    {{-- Embed Modal / Responsive Bottom Drawer --}}
    <div x-show="embedModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="embedModal = false"
             class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_20px_48px_-12px_rgba(0,0,0,0.4)] max-w-xl w-full p-6 rounded-2xl relative max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:rounded-t-3xl max-sm:rounded-b-none max-sm:max-h-[85vh] max-sm:overflow-y-auto">
            
            {{-- Mobile drag bar --}}
            <div class="sm:hidden w-12 h-1.5 bg-slate-200 dark:bg-white/20 rounded-full mx-auto mb-4 cursor-pointer"
                 @click="embedModal = false"></div>

            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-white/[0.06] mb-4">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white" x-text="selectedForm?.name"></h3>
                    <p class="text-xs text-slate-400">Copy standalone HTML snippet or JavaScript AJAX integration.</p>
                </div>
                <button type="button" @click="embedModal = false" class="p-1.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-500 hover:text-slate-900 dark:hover:text-white shadow-xs active:scale-[0.985]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-4">
                {{-- HTML Form Snippet --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">HTML Form Snippet</label>
                        <button type="button" @click="copy(`<!-- EliteSender Lead Form -->\n<form action='${selectedForm.endpoint}' method='POST'>\n  <input type='hidden' name='public_key' value='${selectedForm.public_key}'>\n  <input type='email' name='email' placeholder='you@example.com' required>\n  <input type='text' name='first_name' placeholder='First Name'>\n  <button type='submit'>Subscribe</button>\n  <p style='margin-top:8px;font-size:11px;color:#64748b;text-align:center;'>⚡ Delivered by <a href='${selectedForm.referral_url}' target='_blank' rel='noopener' style='color:#6366f1;font-weight:600;text-decoration:none;'>EliteSender</a></p>\n</form>`, 'html')"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-xs font-semibold active:scale-[0.985] transition-all">
                            <span x-text="copiedHtml ? 'Copied!' : 'Copy HTML &rarr;'"></span>
                        </button>
                    </div>
                    <pre class="p-3.5 rounded-xl bg-slate-950 text-emerald-400 font-mono text-xs overflow-x-auto leading-relaxed border border-slate-800"><code>&lt;!-- EliteSender Lead Form --&gt;
&lt;form action="<span x-text="selectedForm?.endpoint"></span>" method="POST"&gt;
  &lt;input type="hidden" name="public_key" value="<span x-text="selectedForm?.public_key"></span>"&gt;
  &lt;input type="email" name="email" placeholder="you@example.com" required&gt;
  &lt;input type="text" name="first_name" placeholder="First Name"&gt;
  &lt;button type="submit"&gt;Subscribe&lt;/button&gt;
  &lt;p style="margin-top:8px;font-size:11px;color:#64748b;text-align:center;"&gt;⚡ Delivered by &lt;a href="<span x-text="selectedForm?.referral_url"></span>" target="_blank" rel="noopener" style="color:#6366f1;font-weight:600;text-decoration:none;"&gt;EliteSender&lt;/a&gt;&lt;/p&gt;
&lt;/form&gt;</code></pre>
                </div>

                {{-- JSON/AJAX Example --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">JavaScript / AJAX API</label>
                        <button type="button" @click="copy(`fetch('${selectedForm.endpoint}', {\n  method: 'POST',\n  headers: { 'Content-Type': 'application/json' },\n  body: JSON.stringify({\n    public_key: '${selectedForm.public_key}',\n    email: 'user@example.com',\n    first_name: 'John'\n  })\n});`, 'js')"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-xs font-semibold active:scale-[0.985] transition-all">
                            <span x-text="copiedJs ? 'Copied!' : 'Copy JS &rarr;'"></span>
                        </button>
                    </div>
                    <pre class="p-3.5 rounded-xl bg-slate-950 text-amber-300 font-mono text-xs overflow-x-auto leading-relaxed border border-slate-800"><code>fetch('<span x-text="selectedForm?.endpoint"></span>', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    public_key: '<span x-text="selectedForm?.public_key"></span>',
    email: 'user@example.com',
    first_name: 'John'
  })
});</code></pre>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" @click="embedModal = false" class="px-5 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-semibold text-xs shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all">Done</button>
            </div>
        </div>
    </div>
</div>
</x-layouts.app>
