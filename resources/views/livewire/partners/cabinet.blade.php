@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $sym = ['EUR' => '€', 'GBP' => '£', 'USD' => '$'];
    $money = fn ($v, $c) => ($sym[$c] ?? $c.' ').number_format((float) $v, 2);
    $due = $totals->where('status', 'accrued');
    $paid = $totals->where('status', 'paid');
@endphp

<div class="space-y-6 animate-fade-in">
    <div>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">My earnings</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Your accruals under the agreed terms. This page is a record only: payments are settled outside the panel.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Due to you</p>
            @forelse($due as $t)
                <p class="font-outfit font-extrabold text-3xl text-amber-600 dark:text-amber-400 mt-1">{{ $money($t->total, $t->currency) }}</p>
            @empty
                <p class="font-outfit font-extrabold text-3xl text-slate-300 mt-1">0.00</p>
            @endforelse
        </div>
        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Marked as paid</p>
            @forelse($paid as $t)
                <p class="font-outfit font-extrabold text-3xl text-emerald-600 dark:text-emerald-400 mt-1">{{ $money($t->total, $t->currency) }}</p>
            @empty
                <p class="font-outfit font-extrabold text-3xl text-slate-300 mt-1">0.00</p>
            @endforelse
        </div>
    </div>

    @if($sites->isNotEmpty())
        <section class="{{ $card }} p-5">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3"><i class="fa-solid fa-globe text-sky-500 mr-2"></i>My websites ({{ $sites->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-4">Site</th><th class="py-2 pr-4">Status</th><th class="py-2 pr-4">Visa</th><th class="py-2 pr-4">Mastercard</th><th class="py-2">Delivered</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($sites as $site)
                            <tr>
                                <td class="py-2 pr-4"><span class="font-semibold text-slate-800 dark:text-slate-100">{{ $site->name ?: $site->url }}</span>@if($site->name && $site->url)<span class="block text-xs text-slate-400">{{ $site->url }}</span>@endif</td>
                                <td class="py-2 pr-4">{{ $site->status ?: '—' }}</td>
                                <td class="py-2 pr-4">{{ $site->visa_status ?: '—' }}</td>
                                <td class="py-2 pr-4">{{ $site->mastercard_status ?: '—' }}</td>
                                <td class="py-2">{{ $site->delivered_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($companies->isNotEmpty())
        <section class="{{ $card }} p-5">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3"><i class="fa-solid fa-building text-violet-500 mr-2"></i>Companies where I am Director Curator ({{ $companies->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-4">Company</th><th class="py-2 pr-4">Status</th><th class="py-2">Monthly amount</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($companies as $c)
                            <tr>
                                <td class="py-2 pr-4 font-semibold text-slate-800 dark:text-slate-100">{{ $c->name }}@if($c->archived_at) <span class="text-xs text-slate-400">(archived)</span>@endif</td>
                                <td class="py-2 pr-4">{{ $c->status ?: '—' }}</td>
                                <td class="py-2">{{ $c->curator_monthly_fee ? $money($c->curator_monthly_fee, $c->curator_fee_currency ?: 'EUR') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="{{ $card }} p-5">
        <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white"><i class="fa-solid fa-receipt text-emerald-500 mr-2"></i>Accruals</h2>
            <select wire:model.live="month" class="{{ $input }}">
                <option value="">All months</option>
                @foreach($months as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach
            </select>
        </div>
        @if($lines->isEmpty())
            <p class="text-sm text-slate-500">No accruals yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-4">Month</th><th class="py-2 pr-4">For</th><th class="py-2 pr-4">Status</th><th class="py-2 text-right">Amount</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($lines as $l)
                            <tr class="{{ $l->status === 'cancelled' ? 'opacity-50 line-through' : '' }}">
                                <td class="py-2 pr-4">{{ $l->period->format('M Y') }}</td>
                                <td class="py-2 pr-4">{{ \App\Models\Accrual::KINDS[$l->kind] ?? $l->kind }}: {{ $l->website?->name ?: $l->website?->url ?: $l->project?->name ?: ($l->note ?: '—') }}</td>
                                <td class="py-2 pr-4">{{ \App\Models\Accrual::STATUSES[$l->status] ?? $l->status }}</td>
                                <td class="py-2 text-right font-semibold">{{ $money($l->amount, $l->currency) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
