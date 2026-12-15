@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $fmt = function (array $amounts) use ($sym) {
        $parts = [];
        foreach ($amounts as $cur => $v) {
            if (abs($v) > 0.004) { $parts[] = ($v < 0 ? '-' : '').($sym[$cur] ?? $cur.' ').number_format(abs($v), 2); }
        }
        return $parts ? implode(' + ', $parts) : '—';
    };
    $tone = fn (array $amounts) => collect($amounts)->contains(fn ($v) => $v < -0.004) ? 'text-rose-600' : 'text-emerald-600';
@endphp

<div class="space-y-6 animate-fade-in">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
        <div>
            <a href="{{ route('partners.index') }}" class="text-xs font-semibold text-sky-600"><i class="fa-solid fa-arrow-left mr-1"></i>Partners</a>
            <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight mt-1">Margin</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Fixed-model companies only. Revenue is what the client pays by the price list (company, director, Live websites); cost is what we accrue to partners that month. Currencies are never added together.</p>
        </div>
        <input type="month" wire:model.live="month" class="{{ $input }}">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="{{ $card }} p-5"><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Revenue</p><p class="font-outfit font-extrabold text-2xl mt-1 tabular-nums">{{ $fmt($revenue) }}</p></div>
        <div class="{{ $card }} p-5"><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Partner costs</p><p class="font-outfit font-extrabold text-2xl mt-1 tabular-nums">{{ $fmt($costs) }}</p>
            @if(count($unallocated))<p class="text-xs text-slate-400 mt-1">incl. {{ $fmt($unallocated) }} not tied to a company (agents, adjustments)</p>@endif</div>
        <div class="{{ $card }} p-5"><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Margin</p><p class="font-outfit font-extrabold text-2xl mt-1 tabular-nums {{ $tone($margin) }}">{{ $fmt($margin) }}</p></div>
    </div>

    <div class="{{ $card }} p-5 overflow-x-auto">
        @if(count($rows) === 0)
            <p class="text-sm text-slate-500">No active companies on the Fixed model.</p>
        @else
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                    <th class="py-2 pr-3">Company</th><th class="py-2 pr-3">Countries</th><th class="py-2 pr-3 text-right">Revenue</th><th class="py-2 pr-3 text-right">Cost</th><th class="py-2 text-right">Margin</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($rows as $r)
                        <tr wire:key="mg-{{ $r['project']->id }}">
                            <td class="py-2 pr-3 font-semibold"><a href="{{ route('projects.show', $r['project']) }}" class="hover:text-sky-600">{{ $r['project']->name }}</a></td>
                            <td class="py-2 pr-3 text-xs text-slate-500">
                                {{ $r['project']->company_country ?: '?' }} / {{ $r['project']->director_country ?: '?' }}
                                @if($r['missing'])<span class="text-amber-600" title="Set the countries in the company form">set countries</span>@endif
                            </td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ $fmt($r['revenue']) }}</td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ $fmt($r['cost']) }}</td>
                            <td class="py-2 text-right tabular-nums font-semibold {{ $tone($r['margin']) }}">{{ $fmt($r['margin']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
