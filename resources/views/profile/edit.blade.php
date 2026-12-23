<x-layouts.app header="Your Profile" title="Your Profile">

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="pb-4 border-b border-slate-200/80 dark:border-white/[0.08]">
        <div class="flex items-center gap-2">
            <span class="text-[10px] font-semibold tracking-wider uppercase bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">Account</span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Profile & Security</h1>
        </div>
        <p class="mt-1 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">
            Manage your personal profile details, account email, and security password.
        </p>
    </div>

    {{-- Status Notifications --}}
    @if (session('status') === 'profile-information-updated')
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 flex items-center gap-3 text-emerald-800 dark:text-emerald-300 text-xs font-semibold" role="alert">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>Profile details saved successfully.</span>
        </div>
    @elseif (session('status') === 'password-updated')
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 flex items-center gap-3 text-emerald-800 dark:text-emerald-300 text-xs font-semibold" role="alert">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>Password updated successfully. A confirmation notice was delivered to your email.</span>
        </div>
    @endif

    {{-- 1. Profile Information Card --}}
    <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-white/[0.06]">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Profile Information</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Update your display name and primary login email address.
            </p>
        </div>

        <form method="POST" action="{{ route('user-profile-information.update') }}" class="p-6 space-y-5" x-data="{ saving: false }" @submit="if(saving){ $event.preventDefault(); return false; } saving = true;">
            @csrf
            @method('PUT')

            {{-- Full Name --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    Full Name
                </label>
                <input id="name" name="name" type="text"
                       value="{{ old('name', $user->name) }}"
                       required autofocus autocomplete="name"
                       class="w-full text-sm rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/50 dark:bg-[#121622] text-slate-900 dark:text-white px-3.5 py-2.5 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-colors @if($errors->updateProfileInformation->has('name')) border-rose-500 ring-rose-500 @endif">
                @if($errors->updateProfileInformation->has('name'))
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $errors->updateProfileInformation->first('name') }}</p>
                @endif
            </div>

            {{-- Email Address --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    Email Address
                </label>
                <input id="email" name="email" type="email"
                       value="{{ old('email', $user->email) }}"
                       required autocomplete="email"
                       class="w-full text-sm rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/50 dark:bg-[#121622] text-slate-900 dark:text-white px-3.5 py-2.5 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-colors @if($errors->updateProfileInformation->has('email')) border-rose-500 ring-rose-500 @endif">
                @if($errors->updateProfileInformation->has('email'))
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $errors->updateProfileInformation->first('email') }}</p>
                @endif

                <div class="mt-3 p-3 rounded-xl bg-slate-50 dark:bg-white/[0.03] border border-slate-200/60 dark:border-white/[0.06] text-[11px] text-slate-500 dark:text-slate-400 flex items-start gap-2">
                    <svg class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>
                        For account security, changing your email will send a notification to <strong class="text-slate-700 dark:text-slate-200">{{ $user->email }}</strong> and require verification on the new address.
                    </span>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 dark:border-white/[0.06] flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all min-h-[40px] flex items-center gap-2"
                        :disabled="saving">
                    <svg x-show="saving" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span x-show="!saving">Save Changes</span>
                    <span x-show="saving">Saving…</span>
                </button>
            </div>
        </form>
    </div>

    {{-- 2. Update Password Card --}}
    <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-white/[0.06]">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Update Password</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Ensure your account is using a long, random password to stay secure.
            </p>
        </div>

        <form method="POST" action="{{ route('user-password.update') }}" class="p-6 space-y-5" x-data="{ saving: false }" @submit="if(saving){ $event.preventDefault(); return false; } saving = true;">
            @csrf
            @method('PUT')

            {{-- Current Password --}}
            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    Current Password
                </label>
                <input id="current_password" name="current_password" type="password"
                       required autocomplete="current-password"
                       class="w-full text-sm rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/50 dark:bg-[#121622] text-slate-900 dark:text-white px-3.5 py-2.5 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-colors @if($errors->updatePassword->has('current_password')) border-rose-500 ring-rose-500 @endif">
                @if($errors->updatePassword->has('current_password'))
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $errors->updatePassword->first('current_password') }}</p>
                @endif
            </div>

            {{-- New Password --}}
            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    New Password
                </label>
                <input id="password" name="password" type="password"
                       required autocomplete="new-password"
                       class="w-full text-sm rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/50 dark:bg-[#121622] text-slate-900 dark:text-white px-3.5 py-2.5 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-colors @if($errors->updatePassword->has('password')) border-rose-500 ring-rose-500 @endif">
                @if($errors->updatePassword->has('password'))
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $errors->updatePassword->first('password') }}</p>
                @endif
                <p class="mt-1 text-[11px] text-slate-400">Must be at least 8 characters long.</p>
            </div>

            {{-- Confirm Password --}}
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    Confirm Password
                </label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       required autocomplete="new-password"
                       class="w-full text-sm rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/50 dark:bg-[#121622] text-slate-900 dark:text-white px-3.5 py-2.5 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-colors @if($errors->updatePassword->has('password_confirmation')) border-rose-500 ring-rose-500 @endif">
                @if($errors->updatePassword->has('password_confirmation'))
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100 dark:border-white/[0.06] flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all min-h-[40px] flex items-center gap-2"
                        :disabled="saving">
                    <svg x-show="saving" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span x-show="!saving">Update Password</span>
                    <span x-show="saving">Updating…</span>
                </button>
            </div>
        </form>
    </div>

</div>

</x-layouts.app>
