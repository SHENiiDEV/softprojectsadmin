<x-guest-layout>
    <div class="bg-white/95 dark:bg-slate-900 rounded-2xl shadow-2xl p-7 space-y-6">
        <div>
            <h1 class="font-outfit font-extrabold text-xl text-slate-800 dark:text-white">Secure your account</h1>
            <p class="text-sm text-slate-500 mt-1">Two steps before you can continue: choose your own password and bind an authenticator app.</p>
        </div>

        @if(session('status'))
            <div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-sm">{{ session('status') }}</div>
        @endif

        {{-- Step 1 --}}
        <section class="{{ $user->must_change_password ? '' : 'opacity-60' }}">
            <h2 class="text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                <span class="inline-flex w-5 h-5 rounded-full {{ $user->must_change_password ? 'bg-sky-600' : 'bg-emerald-500' }} text-white text-[11px] items-center justify-center mr-1">{{ $user->must_change_password ? '1' : '✓' }}</span>
                New password
            </h2>
            @if($user->must_change_password)
                <form method="POST" action="{{ route('client.security.password') }}" class="space-y-3">
                    @csrf
                    <input type="password" name="current_password" placeholder="Password you were given" autocomplete="current-password" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm">
                    <input type="password" name="password" placeholder="New password (12+ characters, upper and lower case, digit)" autocomplete="new-password" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm">
                    <input type="password" name="password_confirmation" placeholder="Repeat new password" autocomplete="new-password" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm">
                    @foreach(['current_password', 'password'] as $f)@error($f)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror @endforeach
                    <button class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold">Save password</button>
                </form>
            @else
                <p class="text-xs text-slate-500">Done.</p>
            @endif
        </section>

        {{-- Step 2 --}}
        <section class="{{ $user->must_change_password ? 'opacity-40 pointer-events-none' : '' }}">
            <h2 class="text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                <span class="inline-flex w-5 h-5 rounded-full bg-sky-600 text-white text-[11px] items-center justify-center mr-1">2</span>
                Authenticator app
            </h2>
            @if($qr)
                <p class="text-xs text-slate-500 mb-3">Open an authenticator app (Authy, Google Authenticator, Microsoft Authenticator, 1Password), scan the code, then enter the 6 digits it shows.</p>
                <div class="flex justify-center p-3 bg-white rounded-xl border border-slate-200">{!! $qr !!}</div>
                <p class="text-[11px] text-slate-400 text-center mt-2">Can't scan? Enter this key by hand: <span class="font-mono select-all">{{ $secret }}</span></p>
                <form method="POST" action="{{ route('client.security.two-factor') }}" class="space-y-3 mt-4">
                    @csrf
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-center text-lg tracking-[0.4em] font-mono">
                    @error('code')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    <button class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold">Confirm and continue</button>
                </form>
            @else
                <p class="text-xs text-slate-500">Available after you set your password.</p>
            @endif
        </section>

        <form method="POST" action="{{ route('client.logout') }}" class="text-center">
            @csrf
            <button class="text-xs text-slate-400 hover:text-slate-600">Sign out</button>
        </form>
    </div>
</x-guest-layout>
