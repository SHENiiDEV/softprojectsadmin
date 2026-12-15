<x-guest-layout>
    <div class="bg-white/95 dark:bg-slate-900 rounded-2xl shadow-2xl p-7 space-y-5">
        <div>
            <h1 class="font-outfit font-extrabold text-xl text-slate-800 dark:text-white">Two-step verification</h1>
            <p class="text-sm text-slate-500 mt-1">Enter the 6-digit code from your authenticator app.</p>
        </div>
        <form method="POST" action="{{ route('client.two-factor.verify') }}" class="space-y-3">
            @csrf
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456" required autofocus class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-center text-lg tracking-[0.4em] font-mono">
            @error('code')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            <button class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold">Verify</button>
        </form>
        <p class="text-[11px] text-slate-400">Lost your phone? Ask your SoftProjects manager to reset the authenticator.</p>
        <form method="POST" action="{{ route('client.logout') }}" class="text-center">
            @csrf
            <button class="text-xs text-slate-400 hover:text-slate-600">Sign out</button>
        </form>
    </div>
</x-guest-layout>
