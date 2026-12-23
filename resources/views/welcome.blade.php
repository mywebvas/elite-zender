<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{ darkMode: localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches) }"
    x-init="$watch('darkMode', v => { document.documentElement.classList.toggle('dark', v); localStorage.setItem('theme', v ? 'dark' : 'light'); })"
    :class="{ 'dark': darkMode }"
    class="scroll-smooth"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Offers come from the plan catalogue, not from a copy of it. A search
         result quoting a price the checkout will not honour is a trust
         problem and, in several jurisdictions, a legal one. --}}
    <x-seo
        :schema="[
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/#organization'),
                    'name' => config('platform.name', 'EliteSender'),
                    'url' => url('/'),
                    'logo' => url('/icons/icon-512.png'),
                    'sameAs' => [
                        'https://twitter.com/EliteSenderApp',
                        'https://github.com/elitesender',
                    ],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/#website'),
                    'url' => url('/'),
                    'name' => config('platform.name', 'EliteSender'),
                    'publisher' => ['@id' => url('/#organization')],
                ],
                [
                    '@type' => 'SoftwareApplication',
                    '@id' => url('/#software'),
                    'name' => config('platform.name', 'EliteSender'),
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'description' => 'Multi-tenant email marketing platform with BYO-SMTP pool rotation, AI deliverability auditing and automated workflows.',
                    'url' => url('/'),
                    'offers' => $schemaOffers,
                    'featureList' => [
                        'BYO-SMTP Relay Pool Rotation',
                        'Automated Multi-Step Workflows',
                        'AI Deliverability Copilot & Spam Checker',
                        'Zero Contact List Tax',
                        'Native Lead Capture Forms',
                        'Outgoing Webhooks & REST API',
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => url('/#faq'),
                    'mainEntity' => [
                        [
                            '@type' => 'Question',
                            'name' => 'How does EliteSender save me money compared to Mailchimp or Klaviyo?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Traditional tools charge you based on how many contacts sit in your database, meaning your bill 10x-es even when you only email a small fraction of them. EliteSender prices plans on sending volume, not list size. You connect your own low-cost sending relays (like Amazon SES at $0.10 per 1,000 emails) and save up to 80% every month.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'How does relay rotation protect my deliverability?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Major mailbox providers like Gmail and Yahoo monitor sending velocity and IP reputation closely. By automatically rotating dispatches across your healthy connected relays and pacing dispatches with warmup curves, EliteSender ensures no single IP or relay gets throttled, keeping your inbox placement near 100%.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'How does the AI Deliverability Copilot work?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Before you hit send, our AI deliverability engine evaluates your subject line, copy, link structure, and preheader against current anti-spam heuristics. It detects spam-trigger phrases, verifies sender authentication (SPF/DKIM/DMARC), and suggests high-converting subject alternatives to maximize open rates.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'What happens if I change plans or decide to pause?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'You have complete freedom. You can upgrade, downgrade, or cancel your subscription at any time with zero lock-in. We never delete your contacts, campaign drafts, or delivery history when you downgrade — your data remains yours permanently.',
                            ],
                        ],
                    ],
                ],
            ],
        ]"
    />

    {{-- Theme applied before first paint to avoid a flash of the wrong palette.
         The nonce is required: the CSP allows inline scripts only when they
         carry the per-request nonce, so without it this was silently blocked
         and every visitor on dark mode saw a white flash. --}}
    <script nonce="{{ $cspNonce ?? '' }}" data-cfasync="false">(function(){var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark'); document.documentElement.style.backgroundColor = '#050508';}else{document.documentElement.classList.remove('dark'); document.documentElement.style.backgroundColor = '#ffffff';}})();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-white dark:bg-[#050508] text-slate-900 dark:text-white overflow-x-hidden">

<a href="#main"
   class="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:top-4 focus:left-4 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
    Skip to main content
</a>

{{-- --------------------------- NAV --------------------------- --}}
<nav class="fixed top-0 inset-x-0 z-50 glass border-b border-white/10 dark:border-white/[0.05]">
    <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:linear-gradient(135deg,#4f46e5,#7c3aed)">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <span class="font-black text-lg tracking-tight">EliteSender</span>
        </div>
        <div class="hidden md:flex items-center gap-6">
            <a href="#features" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Features</a>
            <a href="#pricing" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Pricing</a>
            <a href="#faq" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">FAQ</a>
        </div>
        <div class="flex items-center gap-3">
            <button @click="darkMode = !darkMode" class="p-2 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                <svg x-show="!darkMode" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/></svg>
                <svg x-show="darkMode"  class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
            </button>
            @auth
            <a href="{{ url('/dashboard') }}" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-indigo-600 dark:hover:text-indigo-400">Dashboard &rarr;</a>
            @else
            <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors">Log in</a>
            <a href="{{ route('register') }}" class="btn-gradient text-sm py-2 px-4">Get started free</a>
            @endauth
        </div>
    </div>
</nav>

<main id="main">

{{-- --------------------------- HERO --------------------------- --}}
<section class="relative min-h-screen flex items-center justify-center pt-[calc(64px+90px)] pb-24 overflow-hidden"
         style="background:linear-gradient(180deg, #000008 0%, #050518 60%, #080520 100%)">
    <div class="absolute inset-0 grid-overlay opacity-40"></div>
    <div class="absolute top-0 left-0 w-[800px] h-[800px] opacity-25" style="background:radial-gradient(circle,#4f46e5 0%,transparent 65%);transform:translate(-25%,-30%)"></div>
    <div class="absolute bottom-0 right-0 w-[600px] h-[600px] opacity-20" style="background:radial-gradient(circle,#7c3aed 0%,transparent 65%);transform:translate(25%,30%)"></div>

    <div class="relative z-10 max-w-5xl mx-auto px-6 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-indigo-500/30 bg-indigo-500/10 text-indigo-300 text-xs font-bold uppercase tracking-widest mb-8 shadow-xs">
            <div class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></div>
            Reliable Email Infrastructure · Zero Per-Subscriber Tax
        </div>

        <h1 class="text-5xl sm:text-7xl lg:text-[5.5rem] font-black text-white leading-[1.08] tracking-tight mb-6">
            Send emails your audience<br>
            <span style="background:linear-gradient(135deg,#818cf8 0%,#a78bfa 40%,#c084fc 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">actually receives.</span>
        </h1>

        <p class="text-lg sm:text-xl text-slate-300 max-w-2xl mx-auto leading-relaxed mb-4">
            Connect your own SMTP relays (Amazon SES, SendGrid, Postmark, or private servers). Scale from 1,000 to 1,000,000 subscribers with automated relay rotation, built-in warmup curves, and AI spam defense.
        </p>
        <p class="text-sm sm:text-base text-slate-400 mb-10">Priced on what you send, not how big your contact list is. Your audience. Your domain reputation. Your data.</p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="{{ route('register') }}" class="btn-gradient py-4 px-8 text-base font-bold shadow-lg hover:shadow-indigo-500/25 active:scale-[0.985] transition-all">
                {{ $headlineCta }}
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
            <a href="#pricing" class="px-8 py-4 text-base font-semibold text-slate-300 hover:text-white border border-white/20 hover:border-white/40 rounded-xl transition-all">
                Calculate Relay Savings
            </a>
        </div>

        <p class="mt-6 text-sm text-slate-400">Forever Free tier included · {{ $trialDays ?? 14 }}-day trial on paid plans · No credit card required</p>

                <div class="mt-20 relative mx-auto max-w-5xl" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 ease-out opacity-0 translate-y-8">
            <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-[2rem] blur-2xl opacity-20"></div>
            <div class="relative rounded-[2rem] border border-white/10 bg-[#080810]/90 backdrop-blur-3xl shadow-2xl overflow-hidden aspect-[16/9] flex flex-col">
                <div class="h-14 border-b border-white/5 flex items-center px-6 gap-4">
                    <div class="flex gap-2"><div class="w-3 h-3 rounded-full bg-slate-700"></div><div class="w-3 h-3 rounded-full bg-slate-700"></div><div class="w-3 h-3 rounded-full bg-slate-700"></div></div>
                    <div class="h-6 w-64 bg-white/5 rounded-full mx-auto"></div>
                </div>
                <div class="flex-1 flex p-6 gap-6">
                    <div class="w-48 hidden sm:flex flex-col gap-4">
                        <div class="h-8 bg-white/5 rounded-lg w-full"></div>
                        <div class="h-8 bg-white/5 rounded-lg w-3/4"></div>
                        <div class="h-8 bg-white/5 rounded-lg w-5/6"></div>
                        <div class="h-8 bg-white/5 rounded-lg w-4/5 mt-auto"></div>
                    </div>
                    <div class="flex-1 flex flex-col gap-6">
                        <div class="flex gap-6">
                            <div class="h-24 bg-white/5 rounded-2xl flex-1 border border-white/5"></div>
                            <div class="h-24 bg-white/5 rounded-2xl flex-1 border border-white/5"></div>
                            <div class="h-24 bg-white/5 rounded-2xl flex-1 border border-white/5"></div>
                        </div>
                        <div class="flex-1 bg-white/5 rounded-2xl border border-white/5"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Social proof strip --}}
        <div class="mt-12 flex flex-wrap items-center justify-center gap-6 text-slate-600 text-sm">
            <span>Replacing:</span>
            @foreach(['Mailchimp','Instantly','ActiveCampaign','Klaviyo','SendGrid'] as $brand)
            <span class="px-3 py-1 rounded-full border border-white/10 bg-white/5 text-slate-400 line-through">{{ $brand }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- --------------------------- STATS --------------------------- --}}
<section class="py-16 border-y border-slate-200 dark:border-white/[0.05] bg-slate-50 dark:bg-[#080810]">
    <div class="max-w-5xl mx-auto px-6 grid grid-cols-2 lg:grid-cols-4 gap-8">
        {{-- Claims a visitor can hold us to. "8 SMTP accounts supported" and
             "$79 one-time" were both untrue: relays are limited by plan, and
             there has never been a lifetime price. --}}
        @foreach([
            ['100k', 'Emails / hour throughput'],
            [$plans->max(fn ($p) => $p->limit('smtp_accounts')) === null ? 'Unlimited' : number_format((int) $plans->max(fn ($p) => $p->limit('smtp_accounts'))), 'SMTP relays on the top tier'],
            [config('billing.trial_days').'-day', 'Free trial, no card needed'],
            ['0', 'Contracts, setup fees or lock-in'],
        ] as $s)
        <div class="text-center">
            <p class="text-4xl font-black gradient-text">{{ $s[0] }}</p>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">{{ $s[1] }}</p>
        </div>
        @endforeach
    </div>
</section>

{{-- --------------------------- FEATURES --------------------------- --}}
<section id="features" class="py-32 bg-white dark:bg-[#050508]">
    <div class="max-w-6xl mx-auto px-6">
        <div class="text-center mb-20" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 ease-out opacity-0 translate-y-8">
            <h2 class="text-4xl md:text-5xl font-black text-slate-900 dark:text-white tracking-tight">Engineered for high inbox placement.</h2>
            <p class="mt-4 text-lg text-slate-500 dark:text-slate-400 max-w-2xl mx-auto">Every feature is built to protect your sender reputation, maximize open rates, and keep sending costs predictable.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 auto-rows-[24rem]">
            {{-- Bento 1: Spans 2 cols --}}
            <div class="md:col-span-2 relative rounded-3xl p-10 overflow-hidden bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.08] group hover:border-indigo-500/50 transition-colors" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 delay-100 ease-out opacity-0 translate-y-8">
                <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/10 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                <div class="relative z-10 h-full flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500 text-white flex items-center justify-center shadow-lg mb-6 shadow-indigo-500/30">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-3">Lightning-Fast Delivery Velocity</h3>
                        <p class="text-slate-600 dark:text-slate-300 max-w-lg text-base sm:text-lg leading-relaxed">Dispatch time-sensitive newsletters and major product launches in minutes. Smooth automated pacing prevents mailbox providers from throttling your emails.</p>
                    </div>
                </div>
            </div>

            {{-- Bento 2: 1 col --}}
            <div class="md:col-span-1 relative rounded-3xl p-10 overflow-hidden bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.08] group hover:border-violet-500/50 transition-colors" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 delay-200 ease-out opacity-0 translate-y-8">
                <div class="absolute inset-0 bg-gradient-to-bl from-violet-500/10 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                <div class="relative z-10 h-full flex flex-col">
                    <div class="w-12 h-12 rounded-2xl bg-violet-500 text-white flex items-center justify-center shadow-lg mb-6 shadow-violet-500/30">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-3">Multi-Relay Load Balancing</h3>
                    <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed">Never let one sluggish server stall your broadcast. Automatically route sends across healthy relays so every email arrives on time.</p>
                </div>
            </div>

            {{-- Bento 3: 1 col --}}
            <div class="md:col-span-1 relative rounded-3xl p-10 overflow-hidden bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.08] group hover:border-emerald-500/50 transition-colors" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 delay-100 ease-out opacity-0 translate-y-8">
                <div class="absolute inset-0 bg-gradient-to-tr from-emerald-500/10 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                <div class="relative z-10 h-full flex flex-col">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-white flex items-center justify-center shadow-lg mb-6 shadow-emerald-500/30">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-3">24/7 Reputation Shield</h3>
                    <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed">Real-time bounce handling and spam complaint suppression to keep your domain off blocklists automatically.</p>
                </div>
            </div>

            {{-- Bento 4: Spans 2 cols --}}
            <div class="md:col-span-2 relative rounded-3xl p-10 overflow-hidden bg-slate-50 dark:bg-white/[0.02] border border-slate-200/80 dark:border-white/[0.08] group hover:border-sky-500/50 transition-colors" x-intersect="$el.classList.add('opacity-100', 'translate-y-0'); $el.classList.remove('opacity-0', 'translate-y-8')" class="transition-all duration-1000 delay-200 ease-out opacity-0 translate-y-8">
                <div class="absolute inset-0 bg-gradient-to-tl from-sky-500/10 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                <div class="relative z-10 h-full flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-sky-500 text-white flex items-center justify-center shadow-lg mb-6 shadow-sky-500/30">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"/></svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-3">1-Click Smart Re-Engagement</h3>
                        <p class="text-slate-600 dark:text-slate-300 max-w-lg text-base sm:text-lg leading-relaxed">Reach non-openers with a fresh subject line in a single click. Lift campaign open rates by up to 35% without emailing the same subscriber twice.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- --------------------------- COMPETITOR COMPARISON & MIGRATION PROOF --------------------------- --}}
<section class="py-20 bg-slate-50 dark:bg-[#080810] border-t border-slate-200/80 dark:border-white/[0.05]"
         x-data="{
             activeCompetitor: 'mailchimp',
             competitors: {
                 mailchimp: {
                     name: 'Mailchimp',
                     tagline: 'Stop paying ghost billing taxes for unsubscribed contacts',
                     flaws: [
                         { title: 'The Ghost Contact Tax', desc: 'Charges you for unsubscribed, inactive, and non-subscribed contacts. Up to 40% of your bill is dead contacts.' },
                         { title: 'Duplicate Audience Penalties', desc: 'Stores contacts in separate lists and bills you twice for the same person.' },
                         { title: 'Automatic Tier Traps', desc: 'A temporary seasonal spike automatically bumps you to a higher permanent monthly tier.' },
                         { title: 'Shared IP Pool Dilution', desc: 'Your deliverability is pooled with spammy senders sharing the same IP subnet.' }
                     ],
                     solutions: [
                         { title: 'Never Pay for Dead Contacts', desc: 'Unsubscribed contacts are suppressed automatically and NEVER count against your billing limits.' },
                         { title: 'Unified Global Audience', desc: 'Contacts exist once across lists and tags with zero duplicate charges.' },
                         { title: 'Predictable Software Pricing', desc: 'Predictable flat workspaces. No surprise tier bumps when you grow.' },
                         { title: 'Dedicated SMTP Isolation', desc: 'Route dispatches through your own verified relays (SES, Postmark, SendGrid) for 100% isolated reputation.' }
                     ],
                     math: '50,000 contacts: Mailchimp charges ~$350/mo. On EliteSender, your software plan is a flat fraction of that and AWS SES costs just $5 per 50,000 dispatches.'
                 },
                 instantly: {
                     name: 'Instantly.ai',
                     tagline: 'Graduate from cold outreach into full lifecycle customer marketing',
                     flaws: [
                         { title: 'Cold-Only Dead End', desc: 'Built strictly for cold email snippets. Cannot handle rich newsletters, product launches, or full marketing broadcasts.' },
                         { title: 'Hidden Inbox Upsells', desc: 'Lower tiers lock you out of replying directly to leads in the unibox without expensive plan upgrades.' },
                         { title: 'Domain Hostage Lock-In', desc: 'Purchased domains are locked into their platform, making migrations painful when you cancel.' },
                         { title: 'Contaminated Shared Warmup', desc: 'Shared warmup pools frequently get flagged by Google and Yahoo, tanking sending reputation.' }
                     ],
                     solutions: [
                         { title: 'Full Lifecycle Broadcast Suite', desc: 'Run cold outreach, rich product broadcasts, automated workflows, and transactional notices in one platform.' },
                         { title: 'No Hidden Feature Gating', desc: 'Complete campaign composer, pre-flight spam analysis, and full analytics included on every tier.' },
                         { title: 'Complete Domain Ownership', desc: 'You own your domains and DNS records 100%. Zero platform lock-in.' },
                         { title: 'Custom Relay Rotation', desc: 'Rotate across independent SMTP relays with automated rate-limiting to protect domain health.' }
                     ],
                     math: 'Eliminates the need for 3 separate tools: combine cold outreach, marketing newsletters, and automation in one unified platform.'
                 },
                 activecampaign: {
                     name: 'ActiveCampaign',
                     tagline: 'Escape sluggish automation bloat and unpredictable annual price hikes',
                     flaws: [
                         { title: 'Unpredictable Price Escalations', desc: 'Steep compounding price spikes as your contact list scales, often doubling annual renewals.' },
                         { title: 'Sluggish, Clunky Builder', desc: 'Heavy legacy interface that takes seconds to load and requires specialized consultants to operate.' },
                         { title: 'Essential Features Gated', desc: 'Advanced segmentation, split testing, and high-frequency dispatch restricted to enterprise tiers.' },
                         { title: 'Complex Learning Curve', desc: 'Dozens of confusing nested menus designed for enterprise CRM rather than high-performance email delivery.' }
                     ],
                     solutions: [
                         { title: 'Transparent Flat Workspace Tiers', desc: 'Straightforward plans without exponential contact creep fees.' },
                         { title: '50ms Ultra-Fast Visual Studio', desc: 'Lightweight distraction-free composer with real-time pre-flight spam checks.' },
                         { title: 'Enterprise Deliverability Built-in', desc: '2048-bit DKIM signatures, automated bounce suppression, and relay load balancing on every plan.' },
                         { title: 'Novice-Friendly Simplicity', desc: 'Designed so any founder or marketer can launch a Grade A+ broadcast in under 3 minutes.' }
                     ],
                     math: 'Save up to 70% annually while gaining a 10x faster workflow and full infrastructure control.'
                 },
                 klaviyo: {
                     name: 'Klaviyo',
                     tagline: 'Keep your gross margins instead of surrendering them to an email bill',
                     flaws: [
                         { title: 'Exorbitant Per-Profile Pricing', desc: 'Rapidly escalates to $500–$2,000+/mo for modest audience sizes, eating directly into profit margins.' },
                         { title: 'Billing for Non-Purchasers', desc: 'Forces you to aggressively prune your list every month or pay heavy fees for casual window-shoppers.' },
                         { title: 'Shopify-Heavy Lock-in', desc: 'Rigid workflows tailored only for specific e-commerce setups with punishing overage penalties.' },
                         { title: 'Opaque Delivery Pools', desc: 'Black-box deliverability with no relay-level insight or ability to switch outbound providers.' }
                     ],
                     solutions: [
                         { title: 'Fraction-of-a-Cent Delivery', desc: 'Send millions of messages via Amazon SES ($0.10 per 1,000) or Postmark while maintaining a predictable software fee.' },
                         { title: 'Universal Integration & Webhooks', desc: 'Connects seamlessly with any store, SaaS backend, or custom stack via webhooks and REST API.' },
                         { title: 'Pre-flight Spam Score Analyzer', desc: 'Know your inbox placement score before sending, without paying premium agency retainers.' },
                         { title: 'Multi-Relay Redundancy', desc: 'Balance dispatches across multiple SMTP providers so your store never goes dark during peak sales.' }
                     ],
                     math: 'A 100,000 subscriber broadcast costs ~$1,200/mo on Klaviyo. On EliteSender with AWS SES, the same broadcast costs under $50.'
                 },
                 sendgrid: {
                     name: 'SendGrid',
                     tagline: 'The visual executive suite, failover pool, and deliverability shield SendGrid never built',
                     flaws: [
                         { title: 'Automated Account Bans', desc: 'Cold algorithmic suspensions with zero human support if an unexpected bounce spike occurs.' },
                         { title: 'Developer-Only API Focus', desc: 'Lacks a modern visual studio for non-technical team members, requiring custom internal tools.' },
                         { title: 'Shared IP Contamination', desc: 'Low-tier plans route through heavily abused shared IP subnets with degraded inbox rates.' },
                         { title: 'Single Point of Failure', desc: 'If SendGrid suffers an outage or review pause, your entire outbound pipeline shuts down.' }
                     ],
                     solutions: [
                         { title: 'Multi-Relay Automated Failover', desc: 'Rotate across SendGrid, SES, Mailgun, and Postmark. If one relay hiccups, traffic routes seamlessly to another.' },
                         { title: 'Executive Visual Studio', desc: 'Distraction-free WYSIWYG editor with live preview, 15 niche templates, and mobile inspection.' },
                         { title: 'Real-time Deliverability Shield', desc: 'Automated bounce classification filters hard failures on millisecond timers before ISP flags are raised.' },
                         { title: 'Human Deliverability Guidance', desc: 'Actionable real-time advice tailored to your domain and sending reputation.' }
                     ],
                     math: 'Turn raw SMTP accounts into an enterprise-grade delivery machine with redundancy and human clarity.'
                 }
             }
         }">
    <div class="max-w-6xl mx-auto px-6">
        
        {{-- Section Heading --}}
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400 border border-indigo-500/25">
                The Ownership Difference
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white mt-3 tracking-tight">
                Built for Senders Who Outgrew Legacy Pricing Traps
            </h2>
            <p class="mt-3 text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
                Why teams migrating from Mailchimp, Instantly, ActiveCampaign, Klaviyo, and SendGrid never look back.
            </p>
        </div>

        {{-- Competitor Selector Tabs --}}
        <div class="flex items-center justify-center gap-2 flex-wrap mb-10">
            <template x-for="(comp, key) in competitors" :key="key">
                <button type="button" @click="activeCompetitor = key"
                        :class="activeCompetitor === key 
                            ? 'bg-indigo-600 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] font-bold' 
                            : 'bg-white dark:bg-[#0E131F] text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-white/10 font-semibold'"
                        class="px-4 py-2 rounded-2xl text-xs sm:text-sm transition-all active:scale-[0.985] flex items-center gap-2">
                    <span class="text-xs" :class="activeCompetitor === key ? 'text-white' : 'text-slate-400'">Vs</span>
                    <span x-text="comp.name"></span>
                </button>
            </template>
        </div>

        {{-- Active Competitor Comparison Cards --}}
        <div class="space-y-6">
            <div class="text-center mb-6">
                <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400" x-text="competitors[activeCompetitor].tagline"></p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Left: Legacy Competitor Flaws --}}
                <div class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-[#0E131F] border border-rose-200/80 dark:border-rose-500/20 shadow-xs relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-rose-100 dark:border-rose-500/10">
                        <span class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 flex items-center justify-center font-bold text-sm shrink-0">✕</span>
                        <div>
                            <h3 class="font-bold text-slate-900 dark:text-white text-base" x-text="competitors[activeCompetitor].name + ' Hidden Traps'"></h3>
                            <p class="text-xs text-rose-600 dark:text-rose-400">Common frustrations driving customer migrations</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(flaw, fIdx) in competitors[activeCompetitor].flaws" :key="fIdx">
                            <div class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-rose-50 dark:bg-rose-500/10 text-rose-500 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">✕</span>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white" x-text="flaw.title"></h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed" x-text="flaw.desc"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Right: The EliteSender Standard --}}
                <div class="p-6 sm:p-8 rounded-3xl bg-gradient-to-br from-[#0B0F19] via-[#0E1528] to-[#0A0D16] border border-indigo-500/25 shadow-[0_1px_0_rgba(255,255,255,0.08)_inset,0_8px_32px_-8px_rgba(0,0,0,0.6)] text-white relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-white/[0.08]">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center justify-center font-bold text-sm shrink-0">✓</span>
                        <div>
                            <h3 class="font-bold text-white text-base">The EliteSender Standard</h3>
                            <p class="text-xs text-emerald-400">Engineered for deliverability, ownership, and margin</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(sol, sIdx) in competitors[activeCompetitor].solutions" :key="sIdx">
                            <div class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/15 text-emerald-400 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-white" x-text="sol.title"></h4>
                                    <p class="text-xs text-slate-300 mt-0.5 leading-relaxed" x-text="sol.desc"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Real Math & Proof Card --}}
            <div class="p-5 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/20 border border-indigo-200/80 dark:border-indigo-500/25 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="text-xl shrink-0 mt-0.5">💡</span>
                    <div>
                        <span class="text-xs font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-wider">The Real-World Math</span>
                        <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 mt-0.5 font-medium" x-text="competitors[activeCompetitor].math"></p>
                    </div>
                </div>
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-xs shrink-0 transition active:scale-[0.985]">
                    Start Free Trial &rarr;
                </a>
            </div>
        </div>

        {{-- Feature-by-Feature Competitor Benchmark Table --}}
        <div class="mt-16 bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-xs rounded-3xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Full Platform Feature Matrix</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">How EliteSender compares across critical infrastructure requirements</p>
                </div>
                <span class="text-[10px] uppercase font-bold tracking-wider px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Verified 2026</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs text-left divide-y divide-slate-100 dark:divide-white/[0.06]">
                    <thead class="bg-slate-50 dark:bg-white/[0.02] text-slate-700 dark:text-slate-300 font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Capability / Guarantee</th>
                            <th class="px-4 py-3.5 text-center text-indigo-600 dark:text-indigo-400 font-bold bg-indigo-50/50 dark:bg-indigo-500/10 border-x border-indigo-200/50 dark:border-indigo-500/20">EliteSender</th>
                            <th class="px-4 py-3.5 text-center text-slate-500">Mailchimp</th>
                            <th class="px-4 py-3.5 text-center text-slate-500">Instantly</th>
                            <th class="px-4 py-3.5 text-center text-slate-500">ActiveCampaign</th>
                            <th class="px-4 py-3.5 text-center text-slate-500">Klaviyo</th>
                            <th class="px-4 py-3.5 text-center text-slate-500">SendGrid</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.04] text-slate-600 dark:text-slate-300">
                        <tr>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">Charges for Unsubscribed Contacts?</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400 bg-indigo-50/30 dark:bg-indigo-500/5 border-x border-indigo-200/50 dark:border-indigo-500/20">Never</td>
                            <td class="px-4 py-3 text-center text-rose-500 font-semibold">Yes (Ghost Tax)</td>
                            <td class="px-4 py-3 text-center text-slate-400">N/A (Cold only)</td>
                            <td class="px-4 py-3 text-center text-slate-400">Tier-dependent</td>
                            <td class="px-4 py-3 text-center text-rose-500 font-semibold">Yes (Active profiles)</td>
                            <td class="px-4 py-3 text-center text-slate-400">Per-email</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">Multi-Relay Pool Failover &amp; Balancing</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400 bg-indigo-50/30 dark:bg-indigo-500/5 border-x border-indigo-200/50 dark:border-indigo-500/20">✓ Built-in</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ None</td>
                            <td class="px-4 py-3 text-center text-slate-400">Limited (AirMail)</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ None</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ None</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Single provider</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">Bring Your Own Key (BYOK) Relays</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400 bg-indigo-50/30 dark:bg-indigo-500/5 border-x border-indigo-200/50 dark:border-indigo-500/20">✓ AWS SES, Postmark, etc.</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Vendor lock-in</td>
                            <td class="px-4 py-3 text-center text-slate-400">Domain lock-in</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Vendor lock-in</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Vendor lock-in</td>
                            <td class="px-4 py-3 text-center text-slate-400">Native only</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">Pre-flight Spam Score Analyzer</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400 bg-indigo-50/30 dark:bg-indigo-500/5 border-x border-indigo-200/50 dark:border-indigo-500/20">✓ Included</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Basic</td>
                            <td class="px-4 py-3 text-center text-slate-400">Basic</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Expensive add-on</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Basic preview only</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ None (API only)</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-slate-900 dark:text-white">15 Niche Campaign Starter Templates</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400 bg-indigo-50/30 dark:bg-indigo-500/5 border-x border-indigo-200/50 dark:border-indigo-500/20">✓ 1-Click Instant</td>
                            <td class="px-4 py-3 text-center text-slate-400">Generic</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Cold text only</td>
                            <td class="px-4 py-3 text-center text-slate-400">Complex templates</td>
                            <td class="px-4 py-3 text-center text-slate-400">E-comm only</td>
                            <td class="px-4 py-3 text-center text-rose-500">✕ Code-heavy</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

{{-- --------------------------- PRICING --------------------------- --}}
{{--
    Rendered from the plan catalogue (App\Services\PricingCatalogue), which
    is the same table the operator console edits and the same one the billing
    page reads.

    What used to be here was three hardcoded cards — a "$79 lifetime" tier and
    a "$29/yr Pro" tier — neither of which existed as a plan, could be bought,
    or matched the structured data a few lines further up the same document. A
    visitor who clicked "Secure Lifetime Access — $79" reached a billing page
    offering monthly subscriptions at entirely different prices.
--}}
<section id="pricing" class="py-24 bg-white dark:bg-[#050508]" x-data="{
    currency: '{{ $defaultCurrency ?? 'USD' }}',
    billingInterval: 'monthly',
    enterpriseModalOpen: false,
    subscribers: 25000,
    sendsMultiplier: 4,
    get competitorMonthlyUsd() {
        if (this.subscribers <= 5000) return 45;
        if (this.subscribers <= 10000) return 110;
        if (this.subscribers <= 25000) return 270;
        if (this.subscribers <= 50000) return 385;
        if (this.subscribers <= 100000) return 780;
        if (this.subscribers <= 150000) return 1150;
        return Math.round(this.subscribers * 0.008);
    },
    get competitorMonthlyNgn() {
        return this.competitorMonthlyUsd * 1550;
    },
    get sesMonthlyUsd() {
        return Math.round((this.subscribers * this.sendsMultiplier / 1000) * 0.10);
    },
    get eliteMonthlyUsd() {
        return 29 + this.sesMonthlyUsd;
    },
    get eliteMonthlyNgn() {
        return 35000 + (this.sesMonthlyUsd * 1550);
    },
    get annualSavingsUsd() {
        return Math.max(0, (this.competitorMonthlyUsd - this.eliteMonthlyUsd) * 12);
    },
    get annualSavingsNgn() {
        return Math.max(0, (this.competitorMonthlyNgn - this.eliteMonthlyNgn) * 12);
    },
    get savingsPercent() {
        return Math.min(95, Math.max(50, Math.round(((this.competitorMonthlyUsd - this.eliteMonthlyUsd) / this.competitorMonthlyUsd) * 100)));
    }
}">
    <div class="max-w-6xl mx-auto px-6">
        <div class="text-center mb-12">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400 mb-3">Simple, Transparent Pricing</p>
            <h2 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white">Priced on what you send</h2>
            <p class="mt-3 text-sm sm:text-base text-slate-500 dark:text-slate-400 max-w-2xl mx-auto">
                Not on how big your contact list is. Zero contact penalties. Upgrade, downgrade, or cancel anytime.
            </p>

            {{-- Interactive Billing Interval & Currency Switchers --}}
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                {{-- Monthly / Annual Switcher --}}
                <div class="inline-flex items-center p-1 rounded-2xl bg-slate-100 dark:bg-white/[0.05] border border-slate-200/80 dark:border-white/[0.08] shadow-inner">
                    <button type="button"
                        @click="billingInterval = 'monthly'"
                        :class="billingInterval === 'monthly' ? 'bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="px-4 py-2 rounded-xl text-xs transition-all cursor-pointer">
                        Monthly
                    </button>
                    <button type="button"
                        @click="billingInterval = 'yearly'"
                        :class="billingInterval === 'yearly' ? 'bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="px-4 py-2 rounded-xl text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                        <span>Annual</span>
                        <span class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                            Save 20%
                        </span>
                    </button>
                </div>

                {{-- Currency Switcher --}}
                <div class="inline-flex items-center p-1 rounded-2xl bg-slate-100 dark:bg-white/[0.05] border border-slate-200/80 dark:border-white/[0.08] shadow-inner">
                    <button type="button"
                        @click="currency = 'USD'"
                        :class="currency === 'USD' ? 'bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="px-4 py-2 rounded-xl text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                        <span>USD ($)</span>
                    </button>
                    <button type="button"
                        @click="currency = 'NGN'"
                        :class="currency === 'NGN' ? 'bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="px-4 py-2 rounded-xl text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                        <span>NGN (₦)</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Interactive Total-Cost / ROI Savings Calculator --}}
        <div class="mb-16 p-6 sm:p-8 rounded-3xl bg-slate-50 dark:bg-[#0B0F19] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_12px_36px_-12px_rgba(0,0,0,0.4)]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                {{-- Left: Sliders & Controls --}}
                <div class="lg:col-span-7 space-y-6">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 mb-2">
                            💰 Total-Cost ROI Calculator
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                            See how much you save by owning your relays
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                            Traditional platforms charge you for every unengaged contact on your list. With EliteSender BYO-SMTP, you never pay a contact tax.
                        </p>
                    </div>

                    {{-- Slider: Subscribers --}}
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                Total Audience Size:
                            </label>
                            <span class="text-sm font-mono font-black text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-500/10 px-3 py-1 rounded-xl border border-indigo-500/20"
                                  x-text="new Intl.NumberFormat().format(subscribers) + ' subscribers'">
                            </span>
                        </div>
                        <input type="range" min="2500" max="250000" step="2500" x-model.number="subscribers"
                               class="w-full h-2.5 bg-slate-200 dark:bg-slate-800 rounded-lg appearance-none cursor-pointer accent-indigo-600">
                        <div class="flex justify-between text-[10px] font-mono text-slate-400 mt-1">
                            <span>2,500</span>
                            <span>50,000</span>
                            <span>100,000</span>
                            <span>250,000+</span>
                        </div>
                    </div>

                    {{-- Cadence: Sends per Month --}}
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                            Monthly Sending Cadence:
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="sendsMultiplier = 2"
                                    :class="sendsMultiplier === 2 ? 'bg-indigo-600 text-white font-bold' : 'bg-white dark:bg-[#121622] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 font-medium'"
                                    class="py-2 px-3 rounded-xl text-xs transition cursor-pointer text-center">
                                2x / mo (Bi-weekly)
                            </button>
                            <button type="button" @click="sendsMultiplier = 4"
                                    :class="sendsMultiplier === 4 ? 'bg-indigo-600 text-white font-bold' : 'bg-white dark:bg-[#121622] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 font-medium'"
                                    class="py-2 px-3 rounded-xl text-xs transition cursor-pointer text-center">
                                4x / mo (Weekly)
                            </button>
                            <button type="button" @click="sendsMultiplier = 8"
                                    :class="sendsMultiplier === 8 ? 'bg-indigo-600 text-white font-bold' : 'bg-white dark:bg-[#121622] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 font-medium'"
                                    class="py-2 px-3 rounded-xl text-xs transition cursor-pointer text-center">
                                8x / mo (2x / wk)
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1.5 font-mono">
                            Estimated Monthly Sends: <strong class="text-slate-700 dark:text-slate-200" x-text="new Intl.NumberFormat().format(subscribers * sendsMultiplier)"></strong>
                        </p>
                    </div>
                </div>

                {{-- Right: Live Savings Comparison Card --}}
                <div class="lg:col-span-5 bg-white dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] p-6 sm:p-7 rounded-2xl shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-white/[0.06] mb-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Estimated Annual Savings</span>
                            <span class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 px-2.5 py-0.5 rounded-full"
                                  x-text="savingsPercent + '% LESS'"></span>
                        </div>

                        {{-- Big Highlight --}}
                        <div class="mb-5">
                            <template x-if="currency === 'USD'">
                                <p class="text-3xl sm:text-4xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">
                                    $<span x-text="new Intl.NumberFormat().format(annualSavingsUsd)"></span>
                                    <span class="text-sm font-semibold text-slate-400">/year</span>
                                </p>
                            </template>
                            <template x-if="currency === 'NGN'">
                                <p class="text-3xl sm:text-4xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">
                                    ₦<span x-text="new Intl.NumberFormat().format(annualSavingsNgn)"></span>
                                    <span class="text-sm font-semibold text-slate-400">/year</span>
                                </p>
                            </template>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kept directly in your business instead of paid in SaaS fees.</p>
                        </div>

                        {{-- Comparative Table --}}
                        <div class="space-y-3 pt-3 border-t border-slate-100 dark:border-white/[0.06] text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    Mailchimp / Klaviyo:
                                </span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white">
                                    <template x-if="currency === 'USD'">
                                        <span>$<span x-text="competitorMonthlyUsd"></span>/mo</span>
                                    </template>
                                    <template x-if="currency === 'NGN'">
                                        <span>₦<span x-text="new Intl.NumberFormat().format(competitorMonthlyNgn)"></span>/mo</span>
                                    </template>
                                </span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    EliteSender + Amazon SES:
                                </span>
                                <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    <template x-if="currency === 'USD'">
                                        <span>$<span x-text="eliteMonthlyUsd"></span>/mo</span>
                                    </template>
                                    <template x-if="currency === 'NGN'">
                                        <span>₦<span x-text="new Intl.NumberFormat().format(eliteMonthlyNgn)"></span>/mo</span>
                                    </template>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-white/[0.06]">
                        <a href="{{ route('register') }}" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold text-xs text-center flex items-center justify-center gap-1.5 shadow-md active:scale-[0.985] transition-all">
                            <span>Claim Your Savings &rarr; Start Free</span>
                        </a>
                        <p class="text-[10px] text-center text-slate-400 mt-2">Forever free tier includes 500 contacts &amp; 2,000 sends/mo · No credit card required</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-6 items-stretch sm:grid-cols-2 lg:grid-cols-{{ min(4, max(1, $plans->count())) }}">
            @foreach($plans as $plan)
                @php
                    $isHeadline = $headline !== null && $plan->is($headline);
                    $priceUsd = $plan->priceFor('USD');
                    $priceNgn = $plan->priceFor('NGN');
                    $annualMonthlyEqUsd = $plan->monthlyEquivalentFor('USD', 'yearly');
                    $annualMonthlyEqNgn = $plan->monthlyEquivalentFor('NGN', 'yearly');
                    $annualTotalUsd = $plan->annualPriceFor('USD');
                    $annualTotalNgn = $plan->annualPriceFor('NGN');
                    $discountPercent = $plan->annualDiscountPercent();
                @endphp

                <div @class([
                    'relative rounded-3xl p-6 sm:p-7 flex flex-col h-full',
                    'text-white overflow-hidden shadow-xl' => $isHeadline,
                    'bg-white dark:bg-[#080810] border border-slate-200 dark:border-white/5' => ! $isHeadline,
                ]) @if($isHeadline) style="background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%)" @endif>

                    @if($isHeadline)
                        <div class="absolute top-4 right-4 px-2.5 py-0.5 rounded-full bg-white/20 text-white text-xs font-bold">Most popular</div>
                    @endif

                    <p @class([
                        'text-sm font-bold uppercase tracking-wider mb-1',
                        'text-indigo-200' => $isHeadline,
                        'text-slate-500 dark:text-slate-400' => ! $isHeadline,
                    ])>{{ $plan->name }}</p>

                    <div class="mb-2">
                        @if($plan->isQuoteOnly())
                            <span @class(['text-2xl sm:text-3xl font-black tracking-tight', 'text-white' => $isHeadline, 'text-slate-900 dark:text-white' => ! $isHeadline])>
                                Let's talk
                            </span>
                        @elseif($plan->isFree())
                            <div class="flex items-baseline gap-1">
                                <span @class(['text-2xl sm:text-3xl font-black tracking-tight', 'text-white' => $isHeadline, 'text-slate-900 dark:text-white' => ! $isHeadline])>
                                    Free
                                </span>
                                <span @class(['text-xs font-semibold uppercase tracking-wider', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>forever</span>
                            </div>
                            <p @class(['text-[11px] mt-0.5 font-medium', 'text-indigo-200' => $isHeadline, 'text-emerald-600 dark:text-emerald-400' => ! $isHeadline])>
                                500 contacts · 2k sends/mo
                            </p>
                        @else
                            {{-- Monthly View --}}
                            <div x-show="billingInterval === 'monthly'">
                                <div class="flex items-baseline gap-1 flex-wrap">
                                    <div x-show="currency === 'USD'" class="inline-flex items-baseline">
                                        <x-money :amount="$priceUsd ?? 0" currency="USD"
                                                 class="text-2xl sm:text-3xl font-black tracking-tight" />
                                        <span @class(['text-xs font-medium ml-1', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>/mo</span>
                                    </div>
                                    <div x-show="currency === 'NGN'" x-cloak class="inline-flex items-baseline">
                                        <x-money :amount="$priceNgn ?? 0" currency="NGN"
                                                 class="text-2xl sm:text-3xl font-black tracking-tight" />
                                        <span @class(['text-xs font-medium ml-1', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>/mo</span>
                                    </div>
                                </div>
                                <p @class(['text-[11px] mt-0.5', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>
                                    Billed monthly · cancel anytime
                                </p>
                            </div>

                            {{-- Annual View --}}
                            <div x-show="billingInterval === 'yearly'" x-cloak>
                                <div class="flex items-baseline gap-1 flex-wrap">
                                    <div x-show="currency === 'USD'" class="inline-flex items-baseline">
                                        <x-money :amount="$annualMonthlyEqUsd ?? 0" currency="USD"
                                                 class="text-2xl sm:text-3xl font-black tracking-tight" />
                                        <span @class(['text-xs font-medium ml-1', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>/mo</span>
                                    </div>
                                    <div x-show="currency === 'NGN'" x-cloak class="inline-flex items-baseline">
                                        <x-money :amount="$annualMonthlyEqNgn ?? 0" currency="NGN"
                                                 class="text-2xl sm:text-3xl font-black tracking-tight" />
                                        <span @class(['text-xs font-medium ml-1', 'text-indigo-200' => $isHeadline, 'text-slate-400' => ! $isHeadline])>/mo</span>
                                    </div>
                                </div>
                                <div x-show="currency === 'USD'" class="text-[11px] mt-0.5 font-semibold text-emerald-400">
                                    Billed <x-money :amount="$annualTotalUsd ?? 0" currency="USD" />/yr · Save {{ $discountPercent }}%
                                </div>
                                <div x-show="currency === 'NGN'" x-cloak class="text-[11px] mt-0.5 font-semibold text-emerald-400">
                                    Billed <x-money :amount="$annualTotalNgn ?? 0" currency="NGN" />/yr · Save {{ $discountPercent }}%
                                </div>
                            </div>
                        @endif
                    </div>

                    <p @class(['text-xs sm:text-sm mb-5 min-h-[2.5rem]', 'text-indigo-200' => $isHeadline, 'text-slate-500 dark:text-slate-400' => ! $isHeadline])>
                        {{ $plan->description ?: 'Everything you need to send campaigns with pristine inbox deliverability.' }}
                    </p>

                    <hr @class(['mb-5', 'border-white/20' => $isHeadline, 'border-slate-200 dark:border-white/10' => ! $isHeadline]) />

                    {{-- Structured, Clean Plan Capabilities & Limits --}}
                    <div class="space-y-2.5 mb-6 text-xs sm:text-[13px]">
                        @foreach([
                            'emails_per_month' => 'emails a month',
                            'contacts' => 'contacts',
                            'smtp_accounts' => 'SMTP relays',
                            'users' => 'team members',
                        ] as $key => $label)
                            @php $limit = $plan->limit($key); @endphp
                            <div @class([
                                'flex items-start gap-2',
                                'text-indigo-100' => $isHeadline,
                                'text-slate-600 dark:text-slate-300' => ! $isHeadline,
                            ])>
                                <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span><span class="font-bold">{{ $limit === null ? 'Unlimited' : number_format($limit) }}</span>
                                    {{ $limit === 1 ? \Illuminate\Support\Str::singular($label) : $label }}</span>
                            </div>
                        @endforeach

                        {{-- Automations & Steps Limit --}}
                        @php
                            $autoLimit = $plan->limit('automations_max');
                            $stepsLimit = $plan->limit('automation_steps_max');
                        @endphp
                        <div @class([
                            'flex items-start gap-2',
                            'text-indigo-100' => $isHeadline,
                            'text-slate-600 dark:text-slate-300' => ! $isHeadline,
                        ])>
                            <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span><span class="font-bold">{{ $autoLimit === null ? 'Unlimited' : number_format($autoLimit) }}</span> active {{ \Illuminate\Support\Str::plural('automation', $autoLimit ?? 2) }}
                            @if($stepsLimit !== null)
                                <span class="{{ $isHeadline ? 'text-indigo-200' : 'text-slate-400' }}">({{ $stepsLimit }} steps)</span>
                            @endif
                            </span>
                        </div>

                        {{-- Lead Forms Limit --}}
                        @php $formsLimit = $plan->limit('lead_forms_max'); @endphp
                        <div @class([
                            'flex items-start gap-2',
                            'text-indigo-100' => $isHeadline,
                            'text-slate-600 dark:text-slate-300' => ! $isHeadline,
                        ])>
                            <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span><span class="font-bold">{{ $formsLimit === null ? 'Unlimited' : number_format($formsLimit) }}</span> lead capture {{ \Illuminate\Support\Str::plural('form', $formsLimit ?? 2) }}
                            @if($plan->allowsWhiteLabel())
                                <span class="font-semibold {{ $isHeadline ? 'text-white' : 'text-emerald-500' }}">(White-label)</span>
                            @endif
                            </span>
                        </div>

                        {{-- Webhooks & REST API --}}
                        @php $hooksLimit = $plan->limit('webhooks_max'); @endphp
                        @if($hooksLimit !== 0)
                            <div @class([
                                'flex items-start gap-2',
                                'text-indigo-100' => $isHeadline,
                                'text-slate-600 dark:text-slate-300' => ! $isHeadline,
                            ])>
                                <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span><span class="font-bold">{{ $hooksLimit === null ? 'Unlimited' : number_format($hooksLimit) }}</span> webhooks &amp; REST API</span>
                            </div>
                        @endif

                        {{-- Smart Relay Routing & Warmup --}}
                        @if($plan->allowsSmtpSmartRouting() || $plan->allowsSmtpWarmup())
                            <div @class([
                                'flex items-start gap-2 font-medium',
                                'text-white' => $isHeadline,
                                'text-emerald-600 dark:text-emerald-400' => ! $isHeadline,
                            ])>
                                <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Smart relay routing &amp; warmup</span>
                            </div>
                        @endif

                        {{-- AI Deliverability Copilot --}}
                        @if($plan->hasFeature('ai_deliverability'))
                            @php
                                $aiLvl = $plan->aiLevel();
                                $aiMonthly = $plan->limit('ai_optimizations_monthly') ?? match($aiLvl) {
                                    'low' => 10,
                                    'medium' => 50,
                                    'high' => 200,
                                    'extra_high' => 1000,
                                    default => null,
                                };
                            @endphp
                            <div @class([
                                'flex items-start gap-2 font-semibold',
                                'text-white' => $isHeadline,
                                'text-indigo-600 dark:text-indigo-400' => ! $isHeadline,
                            ])>
                                <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-indigo-500' => ! $isHeadline])
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>✨ AI Copilot ({{ ucfirst(str_replace('_', ' ', $aiLvl)) }}{{ $aiMonthly ? ': '.$aiMonthly.'/mo' : '' }})</span>
                            </div>
                        @endif

                        {{-- BYOK --}}
                        @if($plan->allowsByok())
                            <div @class([
                                'flex items-start gap-2 font-medium',
                                'text-white' => $isHeadline,
                                'text-emerald-600 dark:text-emerald-400' => ! $isHeadline,
                            ])>
                                <svg @class(['w-4 h-4 mt-0.5 flex-shrink-0', 'text-white' => $isHeadline, 'text-emerald-500' => ! $isHeadline])
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>🔑 BYOK Custom AI Key</span>
                            </div>
                        @endif
                    </div>

                    {{-- Card Action Button --}}
                    @if($plan->isQuoteOnly())
                        <button type="button" @click="enterpriseModalOpen = true" @class([
                            'mt-auto block w-full text-center py-3 px-6 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer',
                            'bg-white text-indigo-700 hover:bg-indigo-50 shadow-lg' => $isHeadline,
                            'border border-indigo-600 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40' => ! $isHeadline,
                        ])>
                            Talk to Enterprise Sales &rarr;
                        </button>
                    @elseif($plan->isFree())
                        <a href="{{ route('register') }}" @class([
                            'mt-auto block text-center py-3 px-6 rounded-xl text-xs sm:text-sm font-bold transition-all',
                            'bg-white text-indigo-700 hover:bg-indigo-50 shadow-lg' => $isHeadline,
                            'border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5' => ! $isHeadline,
                        ])>
                            Start Free
                        </a>
                    @else
                        <a href="{{ route('register') }}" @class([
                            'mt-auto block text-center py-3 px-6 rounded-xl text-xs sm:text-sm transition-all',
                            'bg-white text-indigo-700 font-black hover:bg-indigo-50 shadow-lg' => $isHeadline,
                            'btn-gradient text-white font-bold' => ! $isHeadline,
                        ])>
                            Choose {{ $plan->name }} &rarr;
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="mt-8 text-center text-xs sm:text-sm text-slate-500 dark:text-slate-400">
            Prices displayed in your selected currency. Forever Free tier included with 500 contacts &amp; 2,000 sends/mo.
            Paid plans include a {{ $trialDays ?? 14 }}-day trial — no credit card needed to start.
        </p>
    </div>

    {{-- Enterprise Inquiry Modal Component --}}
    <x-enterprise-inquiry-modal />
</section>

{{-- --------------------------- FAQ --------------------------- --}}
<section id="faq" class="py-20 bg-slate-50 dark:bg-[#080810]" x-data="{ open: null }">
    <div class="max-w-3xl mx-auto px-6">
        <h2 class="text-3xl font-black text-slate-900 dark:text-white text-center mb-10">Frequently Asked Questions</h2>
        @foreach([
            [
                'q' => 'How does EliteSender save me money compared to Mailchimp or Klaviyo?',
                'a' => 'Traditional tools charge you based on how many contacts sit in your database, meaning your bill 10x-es even when you only email a small fraction of them. EliteSender prices plans on sending volume, not list size. You connect your own low-cost sending relays (like Amazon SES at $0.10 per 1,000 emails) and save up to 80% every month.'
            ],
            [
                'q' => 'How does relay rotation protect my deliverability?',
                'a' => 'Major mailbox providers like Gmail and Yahoo monitor sending velocity and IP reputation closely. By automatically rotating dispatches across your healthy connected relays and pacing dispatches with warmup curves, EliteSender ensures no single IP or relay gets throttled, keeping your inbox placement near 100%.'
            ],
            [
                'q' => 'How does the AI Deliverability Copilot work?',
                'a' => 'Before you hit send, our AI deliverability engine evaluates your subject line, copy, link structure, and preheader against current anti-spam heuristics. It detects spam-trigger phrases, verifies sender authentication (SPF/DKIM/DMARC), and suggests high-converting subject alternatives to maximize open rates.'
            ],
            [
                'q' => 'What happens if I change plans or decide to pause?',
                'a' => 'You have complete freedom. You can upgrade, downgrade, or cancel your subscription at any time with zero lock-in. We never delete your contacts, campaign drafts, or delivery history when you downgrade — your data remains yours permanently.'
            ],
        ] as $i => $item)
        <div class="card mb-3 overflow-hidden">
            <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                    class="w-full flex items-center justify-between gap-4 p-6 text-left">
                <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $item['q'] }}</span>
                <svg class="w-5 h-5 text-slate-400 flex-shrink-0 transition-transform duration-200"
                     :class="open === {{ $i }} ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open === {{ $i }}"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="px-6 pb-6 text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-white/[0.05] pt-4">
                {{ $item['a'] }}
            </div>
        </div>
        @endforeach
    </div>
</section>

{{-- --------------------------- FINAL CTA --------------------------- --}}
<section class="py-24 relative overflow-hidden" style="background:linear-gradient(135deg,#0a0020 0%,#0d0030 50%,#050020 100%)">
    <div class="absolute inset-0 grid-overlay opacity-30"></div>
    <div class="absolute inset-0 mesh-bg"></div>
    <div class="relative z-10 max-w-3xl mx-auto px-6 text-center">
        <h2 class="text-4xl sm:text-5xl font-black text-white mb-5 tracking-tight">Send With Complete Deliverability Confidence</h2>
        <p class="text-base sm:text-lg text-slate-300 mb-10 max-w-2xl mx-auto leading-relaxed">Scale your audience, protect your sender reputation, and never pay a penalty for growing your list again.</p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="{{ route('register') }}" class="btn-gradient py-4 px-8 text-base font-bold shadow-lg hover:shadow-indigo-500/25 active:scale-[0.985] transition-all">
                {{ $headlineCta }}
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
            <a href="#pricing" class="px-8 py-4 text-sm font-semibold text-slate-300 hover:text-white border border-white/20 hover:border-white/40 rounded-xl transition-all">
                View Plan Pricing
            </a>
        </div>
        <p class="mt-6 text-sm text-slate-400">Forever Free tier included · {{ $trialDays ?? 14 }}-day trial on paid plans · No credit card required</p>
    </div>
</section>

{{-- Footer --}}
</main>

<footer class="py-12 border-t border-slate-200 dark:border-white/[0.05] bg-white dark:bg-[#050508]">
    <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded-md flex items-center justify-center" style="background:linear-gradient(135deg,#4f46e5,#7c3aed)">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <span class="text-sm font-bold text-slate-900 dark:text-white">EliteSender</span>
        </div>
        <p class="text-sm text-slate-400">© {{ date('Y') }} EliteSender. All rights reserved.</p>
        <div class="flex items-center gap-4 text-sm text-slate-400">
            <a href="{{ route('legal.privacy') }}" class="hover:text-slate-600 dark:hover:text-slate-200">Privacy</a>
            <a href="{{ route('legal.terms') }}" class="hover:text-slate-600 dark:hover:text-slate-200">Terms</a>
        </div>
    </div>
</footer>

<x-toast />

</body>
</html>














