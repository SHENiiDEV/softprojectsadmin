@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $btn = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white transition';
    $sym = ['EUR' => '€', 'GBP' => '£', 'USD' => '$'];
@endphp

<div class="space-y-6 animate-fade-in">
    <div>
        <a href="{{ route('partners.index') }}" class="text-xs font-semibold text-sky-600"><i class="fa-solid fa-arrow-left mr-1"></i>Partners</a>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight mt-1">Sales agents</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">A deal gives a one-time accrual by country at once. The monthly amount is accrued only after you confirm the month here (the agent's confirmation in the Telegram chat, 1st to 5th).</p>
    </div>

    <section class="{{ $card }} p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
        <select wire:model="agent" class="{{ $input }}"><option value="">Agent…</option>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <input type="text" wire:model="company" placeholder="Client company" class="{{ $input }}">
        <select wire:model.live="country" class="{{ $input }}">@foreach($countries as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select>
        <input type="number" step="0.01" wire:model="oneTime" placeholder="One-time" class="{{ $input }}">
        <input type="number" step="0.01" wire:model="monthly" placeholder="Monthly" class="{{ $input }}">
        <input type="date" wire:model="closedAt" class="{{ $input }}">
        <div class="md:col-span-3 flex items-center gap-3">
            <button type="button" wire:click="addDeal" class="{{ $btn }}">Add deal</button>
            @foreach(['agent', 'company', 'oneTime', 'monthly', 'closedAt'] as $f)@error($f)<span class="text-xs text-rose-600">{{ $message }}</span>@enderror @endforeach
        </div>
    </section>

    <section class="{{ $card }} p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Deals</h2>
            <label class="text-xs text-slate-500">Confirm month <input type="month" wire:model.live="month" class="{{ $input }} ml-2"></label>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400"><th class="py-2 pr-3">Agent</th><th class="py-2 pr-3">Client</th><th class="py-2 pr-3">Closed</th><th class="py-2 pr-3">One-time</th><th class="py-2 pr-3">Monthly</th><th class="py-2"></th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($deals as $d)
                        @php $done = in_array("agent_monthly:{$d->id}:{$month}", $confirmed, true); $s = $sym[$d->currency] ?? $d->currency.' '; @endphp
                        <tr wire:key="deal-{{ $d->id }}">
                            <td class="py-2 pr-3 font-semibold">{{ $d->user?->name }}</td>
                            <td class="py-2 pr-3">{{ $d->company_name }} <span class="text-xs text-slate-400">{{ $d->country }}</span></td>
                            <td class="py-2 pr-3">{{ $d->closed_at->format('d M Y') }}</td>
                            <td class="py-2 pr-3">{{ $s }}{{ number_format($d->one_time_amount, 2) }}</td>
                            <td class="py-2 pr-3">{{ $s }}{{ number_format($d->monthly_amount, 2) }}@if(! $d->monthly_active) <span class="text-xs text-slate-400">(stopped)</span>@endif</td>
                            <td class="py-2 text-right whitespace-nowrap">
                                @if($d->monthly_active)
                                    @if($done)<span class="text-xs font-bold text-emerald-600">Confirmed {{ $month }}</span>
                                    @else<button type="button" wire:click="confirmMonth({{ $d->id }})" class="text-xs font-bold text-sky-600 hover:underline">Confirm {{ $month }}</button>@endif
                                @endif
                                <button type="button" wire:click="toggleMonthly({{ $d->id }})" class="text-xs font-bold text-slate-500 hover:underline ml-2">{{ $d->monthly_active ? 'Stop monthly' : 'Resume' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-slate-500">No deals yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
