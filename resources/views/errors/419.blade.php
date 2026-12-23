<x-layouts.guest header="Session Timeout">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Your session timed out</h2>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">For security, form sessions expire after inactivity. Please refresh or sign back in to continue.</p>
        <div class="mt-6 flex items-center justify-center gap-3">
            <a href="javascript:location.reload()" class="btn-gradient py-2.5 px-5 text-xs font-semibold inline-flex items-center gap-1.5">
                Refresh Page &rarr;
            </a>
            <a href="{{ route('login') }}" class="py-2.5 px-4 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                Sign In
            </a>
        </div>
    </div>
</x-layouts.guest>
