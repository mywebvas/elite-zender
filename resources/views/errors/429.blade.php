<x-layouts.guest header="Rate Limit Reached">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="w-16 h-16 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Please take a breather</h2>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">You are making requests faster than expected. Please wait a few seconds and try again.</p>
        <div class="mt-6">
            <a href="{{ url('/dashboard') }}" class="btn-gradient py-2.5 px-5 text-xs font-semibold inline-flex items-center gap-1.5">
                Back to Dashboard &rarr;
            </a>
        </div>
    </div>
</x-layouts.guest>
