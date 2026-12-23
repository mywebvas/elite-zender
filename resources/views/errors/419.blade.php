<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>419 — Page Expired · EliteSender</title>
    <script data-cfasync="false">(function(){var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark'); document.documentElement.style.backgroundColor = '#050508';}else{document.documentElement.classList.remove('dark'); document.documentElement.style.backgroundColor = '#ffffff';}})();</script>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full font-sans antialiased bg-white dark:bg-[#050508] flex items-center justify-center px-6">
    <div class="text-center max-w-md">
        <div class="w-20 h-20 rounded-3xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <p class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-widest mb-3">419 Error</p>
        <h1 class="text-3xl font-black text-slate-900 dark:text-white mb-3">Session expired</h1>
        <p class="text-slate-500 dark:text-slate-400 mb-8">Your session has expired for security reasons. This happens after a period of inactivity. Please refresh the page and try again.</p>
        <div class="space-y-3">
            <button onclick="window.location.reload()" class="btn-gradient py-3 px-6 inline-flex w-full justify-center">Refresh Page &rarr;</button>
            <a href="{{ route('login') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline block">Sign in again</a>
        </div>
        <div class="mt-8 pt-6 border-t border-slate-200 dark:border-white/10">
            <p class="text-xs text-slate-400 dark:text-slate-500">
                Tip: Enable "Keep me signed in" to avoid this in the future.
            </p>
        </div>
    </div>
</body>
</html>