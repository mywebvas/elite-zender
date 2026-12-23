<x-layouts.app :header="$form->exists ? 'Edit Lead Form' : 'Create Lead Form'">

<div class="max-w-3xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-semibold tracking-widest uppercase bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Audience Growth</span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ $form->exists ? 'Edit Lead Form' : 'Create Lead Form' }}
                </h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wider bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                    {{ $form->exists ? 'CONFIG' : 'NEW EMBED' }}
                </span>
            </div>
            <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">
                Design your embeddable signup form to route new subscribers directly into your chosen list.
            </p>
        </div>
        <a href="{{ route('lead-forms.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] text-xs font-semibold shadow-xs active:scale-[0.985] inline-flex items-center gap-1.5 transition-all">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Forms
        </a>
    </div>

    {{-- Form --}}
    <form action="{{ $form->exists ? route('lead-forms.update', $form->id) : route('lead-forms.store') }}" method="POST" class="space-y-6">
        @csrf
        @if($form->exists)
            @method('PUT')
        @endif

        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-6 space-y-5">
            {{-- Form Name --}}
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Form Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $form->name) }}"
                    required
                    placeholder="e.g. Website Footer Newsletter, Product Launch Waitlist"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('name') border-rose-500 @enderror"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Target List --}}
            <div>
                <label for="list_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Destination Contact List <span class="text-rose-500">*</span>
                </label>
                <select
                    name="list_id"
                    id="list_id"
                    required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] text-sm font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('list_id') border-rose-500 @enderror"
                >
                <option value="" disabled {{ old('list_id', $form->list_id) ? '' : 'selected' }}>Choose a list...</option>
                @foreach($lists as $list)
                    <option value="{{ $list->id }}" {{ old('list_id', $form->list_id) === $list->id ? 'selected' : '' }}>
                        {{ $list->name }}
                    </option>
                @endforeach
                </select>
                @error('list_id')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-[11px] text-slate-400">
                    Contacts who submit this form will automatically be added or subscribed to this list.
                </p>
            </div>

            {{-- Allowed Origins / CORS --}}
            <div>
                <label for="allowed_origins" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Allowed Domains / Origins (CORS Security)
                </label>
                @php
                    $originsValue = old('allowed_origins');
                    if ($originsValue === null && is_array($form->allowed_origins)) {
                        $originsValue = implode("\n", $form->allowed_origins);
                    }
                @endphp
                <textarea
                    name="allowed_origins"
                    id="allowed_origins"
                    rows="3"
                    placeholder="https://example.com&#10;https://blog.example.com"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.02] font-mono text-xs font-medium text-slate-900 dark:text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('allowed_origins') border-rose-500 @enderror"
                >{{ $originsValue }}</textarea>
                @error('allowed_origins')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-[11px] text-slate-400">
                    Optional. Enter one fully-qualified origin per line (e.g. <code class="font-mono text-slate-700 dark:text-slate-300">https://yoursite.com</code>) to restrict browser AJAX submissions. Leave empty to allow any domain.
                </p>
            </div>

            {{-- Active Status Toggle --}}
            <div class="pt-3 border-t border-slate-100 dark:border-white/[0.04]">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $form->is_active ?? true) ? 'checked' : '' }}
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    >
                    <div>
                        <span class="text-xs font-semibold text-slate-900 dark:text-white uppercase tracking-wider">Active and accepting submissions</span>
                        <p class="text-[11px] text-slate-400">
                            When paused, new submissions are safely declined without losing any existing contacts.
                        </p>
                    </div>
                </label>
                @error('is_active')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('lead-forms.index') }}" class="px-4 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-300 text-xs font-semibold shadow-xs active:scale-[0.985] hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-all">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-semibold text-xs sm:text-sm shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all">
                {{ $form->exists ? 'Save Changes &rarr;' : 'Create Form &rarr;' }}
            </button>
        </div>
    </form>
</div>

</x-layouts.app>
