@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $btn = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white transition';
    $sym = ['EUR' => '€', 'GBP' => '£', 'USD' => '$'];
    $money = fn ($v, $c) => ($sym[$c] ?? $c.' ').number_format((float) $v, 2);
@endphp

<div class="space-y-6 animate-fade-in">
    <x-flash-message />

    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
        <div>
            <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">Partners</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">What we owe partners and colleagues under the Fixed model. Bookkeeping only: nothing is paid from the panel, "paid" is a manual marker.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a href="{{ route('partners.margin') }}" class="{{ $btn }} !bg-slate-700 hover:!bg-slate-800"><i class="fa-solid fa-scale-balanced mr-1"></i>Margin</a>
            <a href="{{ route('partners.agents') }}" class="{{ $btn }} !bg-emerald-600 hover:!bg-emerald-700"><i class="fa-solid fa-user-tie mr-1"></i>Sales agents</a>
            <a href="{{ route('partners.mapping') }}" class="{{ $btn }} !bg-violet-600 hover:!bg-violet-700"><i class="fa-solid fa-link mr-1"></i>Curator mapping</a>
            <button type="button" wire:click="accrueNow" class="{{ $btn }}"><i class="fa-solid fa-rotate mr-1"></i>Recalculate month</button>
        </div>
    </div>

    <div class="{{ $card }} p-4 grid grid-cols-1 md:grid-cols-3 gap-3">
        <input type="month" wire:model.live="month" class="{{ $input }}">
        <select wire:model.live="userFilter" class="{{ $input }}">
            <option value="">Everybody</option>
            @foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
        </select>
        <select wire:model.live="statusFilter" class="{{ $input }}">
            <option value="">Any status</option>
            @foreach(\App\Models\Accrual::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
    </div>

    <section class="{{ $card }} p-5">
        <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3">Costs by person</h2>
        @if($perUser->isEmpty())
            <p class="text-sm text-slate-500">Nothing accrued for this selection.</p>
        @else
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400"><th class="py-2">Person</th><th class="py-2 text-right">Due</th><th class="py-2 text-right">Paid</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($perUser as $row)
                        <tr><td class="py-2 font-semibold">{{ $row->user?->name ?? '#'.$row->user_id }}@if($month !== '' && $row->user) <a href="{{ route('partners.statement', [$row->user_id, $month]) }}" class="ml-2 text-xs font-semibold text-sky-600 hover:underline"><i class="fa-solid fa-file-pdf mr-1"></i>PDF</a>@endif</td>
                            <td class="py-2 text-right text-amber-600">{{ $money($row->due, $row->currency) }}</td>
                            <td class="py-2 text-right text-emerald-600">{{ $money($row->paid, $row->currency) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="{{ $card }} p-5">
        <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3">Accruals</h2>
        @if($lines->isEmpty())
            <p class="text-sm text-slate-500">No lines.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                        <th class="py-2 pr-3">Month</th><th class="py-2 pr-3">Person</th><th class="py-2 pr-3">For</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3 text-right">Amount</th><th class="py-2"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($lines as $l)
                            <tr wire:key="acc-{{ $l->id }}" class="{{ $l->status === 'cancelled' ? 'opacity-50' : '' }}">
                                <td class="py-2 pr-3">{{ $l->period->format('M Y') }}</td>
                                <td class="py-2 pr-3 font-semibold">{{ $l->user?->name }}</td>
                                <td class="py-2 pr-3">{{ \App\Models\Accrual::KINDS[$l->kind] ?? $l->kind }}: {{ $l->website?->name ?: $l->website?->url ?: $l->project?->name ?: ($l->note ?: '—') }}</td>
                                <td class="py-2 pr-3">{{ \App\Models\Accrual::STATUSES[$l->status] ?? $l->status }}</td>
                                <td class="py-2 pr-3 text-right font-semibold">{{ $money($l->amount, $l->currency) }}</td>
                                <td class="py-2 text-right whitespace-nowrap">
                                    @if($l->status === 'accrued')
                                        <button type="button" wire:click="setStatus({{ $l->id }}, 'paid')" class="text-xs font-bold text-emerald-600 hover:underline">Mark paid</button>
                                        <button type="button" wire:click="setStatus({{ $l->id }}, 'cancelled')" wire:confirm="Cancel this line?" class="text-xs font-bold text-rose-600 hover:underline ml-2">Cancel</button>
                                    @else
                                        <button type="button" wire:click="setStatus({{ $l->id }}, 'accrued')" class="text-xs font-bold text-slate-500 hover:underline">Reopen</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="{{ $card }} p-5 space-y-3">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Add adjustment (for the selected month)</h2>
            <select wire:model="adjUser" class="{{ $input }} w-full"><option value="">Person…</option>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            <input type="number" step="0.01" wire:model="adjAmount" placeholder="Amount (negative to deduct)" class="{{ $input }} w-full">
            <input type="text" wire:model="adjNote" placeholder="Reason" class="{{ $input }} w-full">
            @error('adjUser')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            @error('adjAmount')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            @error('adjNote')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            <button type="button" wire:click="addAdjustment" class="{{ $btn }}">Add</button>
        </section>

        <section class="{{ $card }} p-5 space-y-3">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Individual terms</h2>
            <p class="text-xs text-slate-500">Default: €{{ config('partners.website_one_time') }} one-time and €{{ config('partners.website_monthly') }} per month per website. Leave a field empty to keep the default.</p>
            <select wire:model="termUser" class="{{ $input }} w-full"><option value="">Person…</option>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.01" wire:model="termOneTime" placeholder="One-time" class="{{ $input }}">
                <input type="number" step="0.01" wire:model="termMonthly" placeholder="Monthly" class="{{ $input }}">
            </div>
            <input type="date" wire:model="termFrom" class="{{ $input }} w-full">
            <input type="text" wire:model="termNote" placeholder="Note" class="{{ $input }} w-full">
            @error('termUser')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            <button type="button" wire:click="saveTerm" class="{{ $btn }}">Save terms</button>
            @foreach($terms as $t)
                <div wire:key="term-{{ $t->id }}" class="flex items-center justify-between text-xs border-t border-slate-100 dark:border-slate-800 pt-2">
                    <span><b>{{ $t->user?->name }}</b>: {{ $t->one_time_fee ?? 'default' }} / {{ $t->monthly_fee ?? 'default' }} @if($t->valid_from)from {{ $t->valid_from->format('d M Y') }}@endif</span>
                    <button type="button" wire:click="deleteTerm({{ $t->id }})" wire:confirm="Remove these terms?" class="font-bold text-rose-600">Remove</button>
                </div>
            @endforeach
        </section>
    </div>
</div>
