@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $fmt = function (array $amounts) use ($sym) {
        $parts = [];
        foreach ($amounts as $cur => $v) { $parts[] = ($sym[$cur] ?? $cur.' ').number_format($v, 2); }
        return $parts ? implode(' + ', $parts) : '—';
    };
    $siteTone = fn ($s) => strtolower((string) $s) === 'live'
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400'
        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
@endphp

<div class="space-y-6 animate-fade-in">
    <div>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">My billing</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ $client->name }} · monthly fees under the SoftProjects price list.</p>
        @if(config('features.client_portal'))
            <a href="{{ route('client.portal') }}" class="inline-flex items-center mt-3 px-4 py-2 rounded-xl text-sm font-semibold bg-sky-600 hover:bg-sky-700 text-white"><i class="fa-solid fa-headset mr-2"></i>Support requests</a>
        @endif
    </div>

    <div class="{{ $card }} p-6 relative overflow-hidden">
        <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full bg-gradient-to-br from-sky-500 to-indigo-500 opacity-10"></div>
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Monthly total</p>
        <p class="font-outfit font-extrabold text-4xl text-slate-800 dark:text-white mt-1 tabular-nums">{{ $fmt($totals) }}</p>
        <p class="text-xs text-slate-400 mt-2">{{ count($companies) }} {{ \Illuminate\Support\Str::plural('company', count($companies)) }}. Invoices are issued separately: this page shows the agreed monthly amounts.</p>
    </div>

    @forelse($companies as $row)
        @php $p = $row['project']; @endphp
        <section class="{{ $card }} overflow-hidden" wire:key="co-{{ $p->id }}">
            <div class="flex items-center justify-between gap-3 px-5 py-4 bg-slate-50/70 dark:bg-slate-950/30 border-b border-slate-100 dark:border-slate-800">
                <div class="min-w-0">
                    <p class="font-outfit font-bold text-lg text-slate-800 dark:text-white truncate">{{ $p->name }}</p>
                    @if($row['own'])<p class="text-xs text-slate-400">{{ $p->status ?: '—' }}</p>@endif
                </div>
                <p class="font-outfit font-bold text-xl text-sky-600 dark:text-sky-400 tabular-nums shrink-0">{{ $fmt($row['price']['totals']) }}<span class="text-xs text-slate-400 font-medium"> / mo</span></p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">What you pay for</p>
                    @forelse($row['price']['lines'] as $line)
                        <div class="flex justify-between text-sm py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                            <span class="text-slate-700 dark:text-slate-200">{{ $line['label'] }}</span>
                            <span class="tabular-nums font-semibold">{{ ($sym[$line['currency']] ?? $line['currency'].' ').number_format($line['amount'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">The price for this company is not set yet.</p>
                    @endforelse
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Websites</p>
                    @forelse($row['sites'] as $site)
                        <div class="flex items-center justify-between gap-2 text-sm py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                            <span class="truncate">{{ $site->name ?: $site->url }}</span>
                            <span class="shrink-0 flex items-center gap-1.5">@if(! $site->isOurs())<span class="text-[11px] text-slate-400">your site, no charge</span>@endif<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $siteTone($site->status) }}">{{ $site->status ?: '—' }}</span></span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">No websites yet.</p>
                    @endforelse
                </div>
            </div>
        </section>
    @empty
        <div class="{{ $card }} p-10 text-center text-slate-400">
            <i class="fa-regular fa-folder-open text-3xl mb-2"></i>
            <p class="text-sm">No companies on the new price list yet.</p>
        </div>
    @endforelse
</div>
