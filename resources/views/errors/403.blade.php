<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Access Forbidden · EliteSender</title>
    <script data-cfasync="false">(function(){var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark'); document.documentElement.style.backgroundColor = '#050508';}else{document.documentElement.classList.remove('dark'); document.documentElement.style.backgroundColor = '#ffffff';}})();</script>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full font-sans antialiased bg-white dark:bg-[#050508] flex items-center justify-center px-6">
    <div class="text-center max-w-md">
        <div class="w-20 h-20 rounded-3xl bg-rose-50 dark:bg-rose-500/10 flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <p class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-widest mb-3">403 Error</p>
        <h1 class="text-3xl font-black text-slate-900 dark:text-white mb-3">Access forbidden</h1>
        <p class="text-slate-500 dark:text-slate-400 mb-8">You don't have permission to access this resource. This might be due to insufficient privileges or a restricted area.</p>
        <div class="space-y-3">
            <a href="{{ url('/dashboard') }}" class="btn-gradient py-3 px-6 inline-flex w-full justify-center">Back to Dashboard &rarr;</a>
            <a href="{{ url('/') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline block">Go to Homepage</a>
        </div>
        <div class="mt-8 pt-6 border-t border-slate-200 dark:border-white/10">
            <p class="text-xs text-slate-400 dark:text-slate-500">
                Need access? <a href="{{ route('contact') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Contact support</a>
            </p>
        </div>
    </div>
</body>
</html>