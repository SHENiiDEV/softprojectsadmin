@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $sym = ['EUR' => '€', 'GBP' => '£', 'USD' => '$'];
    $money = fn ($v, $c) => ($sym[$c] ?? $c.' ').number_format((float) $v, 2);
    $due = $totals->where('status', 'accrued');
    $paid = $totals->where('status', 'paid');
    $thisMonth = now()->startOfMonth();
    $monthNow = $lines->filter(fn ($l) => $l->status !== 'cancelled' && $l->period->equalTo($thisMonth))->groupBy('currency')->map(fn ($g) => $g->sum('amount'));
    $grouped = $lines->groupBy(fn ($l) => $l->period->format('Y-m'));
    $badge = [
        'accrued' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400',
        'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400',
        'cancelled' => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
    ];
    $kindIcon = [
        'website_one_time' => 'fa-flag-checkered text-sky-500',
        'website_monthly' => 'fa-rotate text-sky-500',
        'curator_monthly' => 'fa-user-shield text-violet-500',
        'agent_one_time' => 'fa-handshake text-emerald-500',
        'agent_monthly' => 'fa-handshake text-emerald-500',
        'adjustment' => 'fa-sliders text-slate-400',
    ];
    $siteStatus = fn ($s) => match (strtolower((string) $s)) {
        'live', 'active', 'approved' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400',
        'test', 'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400',
        default => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
    };
@endphp

<div class="space-y-6 animate-fade-in">
    <div>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">My earnings</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Your accruals under the agreed terms. A record only: payments are settled outside the panel.</p>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach([
            ['Due to you', $due, 'fa-hourglass-half', 'from-amber-500 to-orange-500'],
            ['This month', $monthNow->map(fn ($v, $c) => (object) ['currency' => $c, 'total' => $v])->values(), 'fa-calendar-day', 'from-sky-500 to-indigo-500'],
            ['Marked as paid', $paid, 'fa-circle-check', 'from-emerald-500 to-teal-500'],
        ] as [$label, $rows, $icon, $grad])
            <div class="{{ $card }} p-5 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 w-20 h-20 rounded-full bg-gradient-to-br {{ $grad }} opacity-10"></div>
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br {{ $grad }} text-white flex items-center justify-center shadow-sm"><i class="fa-solid {{ $icon }}"></i></span>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</p>
                </div>
                <div class="mt-3 font-outfit font-extrabold text-3xl text-slate-800 dark:text-white tabular-nums">
                    @forelse($rows as $t)<div>{{ $money($t->total, $t->currency) }}</div>@empty<span class="text-slate-300 dark:text-slate-600">0.00</span>@endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Websites --}}
    @if($sites->isNotEmpty())
        <section>
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3"><i class="fa-solid fa-globe text-sky-500 mr-2"></i>My websites <span class="text-slate-400 font-medium">{{ $sites->count() }}</span></h2>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($sites as $site)
                    <div class="{{ $card }} p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $site->name ?: $site->url }}</p>
                                @if($site->name && $site->url)<p class="text-xs text-slate-400 truncate">{{ $site->url }}</p>@endif
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $siteStatus($site->status) }}">{{ $site->status ?: '—' }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-2 py-0.5 rounded-md {{ $siteStatus($site->visa_status) }}"><i class="fa-brands fa-cc-visa mr-1"></i>{{ $site->visa_status ?: '—' }}</span>
                            <span class="px-2 py-0.5 rounded-md {{ $siteStatus($site->mastercard_status) }}"><i class="fa-brands fa-cc-mastercard mr-1"></i>{{ $site->mastercard_status ?: '—' }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400"><i class="fa-solid fa-flag-checkered mr-1"></i>{{ $site->delivered_at?->format('d M Y') ?? 'not delivered' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Companies --}}
    @if($companies->isNotEmpty())
        <section>
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3"><i class="fa-solid fa-building text-violet-500 mr-2"></i>Companies as Director Curator <span class="text-slate-400 font-medium">{{ $companies->count() }}</span></h2>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($companies as $c)
                    <div class="{{ $card }} p-4 flex items-center justify-between gap-3 {{ $c->archived_at ? 'opacity-60' : '' }}">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $c->name }}</p>
                            <p class="text-xs text-slate-400">{{ $c->archived_at ? 'Archived' : ($c->status ?: '—') }}</p>
                            @php
                                $terms = $c->clients->map(function ($cl) use ($c) {
                                    $m = \App\Services\Partners\PartnerModel::forLink($c, $cl);
                                    $rate = \App\Services\Partners\PartnerModel::percentRate($c, $cl);
                                    return $m === 'fixed' ? 'Fixed' : ($m === 'percent' ? ($rate !== null ? rtrim(rtrim(number_format($rate, 3), '0'), '.').'%' : 'Percent') : null);
                                })->filter()->values();
                            @endphp
                            @if($terms->isNotEmpty())
                                <div class="flex flex-wrap gap-1 mt-1">@foreach($terms as $t)<span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-violet-50 text-violet-700 dark:bg-violet-950/30 dark:text-violet-300">{{ $t }}</span>@endforeach</div>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-outfit font-bold text-lg text-violet-600 dark:text-violet-400 tabular-nums">{{ $c->curator_monthly_fee ? $money($c->curator_monthly_fee, $c->curator_fee_currency ?: 'EUR') : '—' }}</p>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400">per month</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Accruals --}}
    <section>
        <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white"><i class="fa-solid fa-receipt text-emerald-500 mr-2"></i>Accruals</h2>
            <select wire:model.live="month" class="{{ $input }}">
                <option value="">All months</option>
                @foreach($months as $m)<option value="{{ $m }}">{{ \Carbon\Carbon::parse($m.'-01')->format('F Y') }}</option>@endforeach
            </select>
        </div>

        @if($lines->isEmpty())
            <div class="{{ $card }} p-10 text-center text-slate-400">
                <i class="fa-regular fa-folder-open text-3xl mb-2"></i>
                <p class="text-sm">No accruals yet.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($grouped as $key => $items)
                    @php
                        $sub = $items->where('status', '!=', 'cancelled')->groupBy('currency')->map(fn ($g, $cur) => $money($g->sum('amount'), $cur))->implode(' · ');
                    @endphp
                    <div class="{{ $card }} overflow-hidden" wire:key="m-{{ $key }}">
                        <div class="flex items-center justify-between px-5 py-3 bg-slate-50/70 dark:bg-slate-950/30 border-b border-slate-100 dark:border-slate-800">
                            <p class="font-outfit font-bold text-slate-800 dark:text-white">{{ \Carbon\Carbon::parse($key.'-01')->format('F Y') }} <a href="{{ route('partner.statement', $key) }}" class="ml-2 text-xs font-semibold text-sky-600 hover:underline"><i class="fa-solid fa-file-pdf mr-1"></i>PDF</a></p>
                            <p class="text-sm font-semibold text-slate-600 dark:text-slate-300 tabular-nums">{{ $sub }}</p>
                        </div>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($items as $l)
                                <li class="flex items-center gap-3 px-5 py-3 {{ $l->status === 'cancelled' ? 'opacity-50' : '' }}">
                                    <span class="w-8 h-8 rounded-lg bg-slate-50 dark:bg-slate-800 flex items-center justify-center shrink-0"><i class="fa-solid {{ $kindIcon[$l->kind] ?? 'fa-circle text-slate-400' }} text-sm"></i></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate {{ $l->status === 'cancelled' ? 'line-through' : '' }}">{{ $l->website?->name ?: $l->website?->url ?: $l->project?->name ?: ($l->note ?: '—') }}</p>
                                        <p class="text-xs text-slate-400">{{ \App\Models\Accrual::KINDS[$l->kind] ?? $l->kind }}</p>
                                    </div>
                                    <span class="hidden sm:inline px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badge[$l->status] ?? '' }}">{{ \App\Models\Accrual::STATUSES[$l->status] ?? $l->status }}</span>
                                    <span class="font-semibold tabular-nums text-slate-800 dark:text-slate-100 text-right min-w-[5.5rem]">{{ $money($l->amount, $l->currency) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
