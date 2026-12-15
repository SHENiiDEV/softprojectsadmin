@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $inp = 'w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $lbl = 'block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2';
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $names = ['GB' => 'United Kingdom', 'LT' => 'Lithuania', 'EE' => 'Estonia', 'LV' => 'Latvia', 'PT' => 'Portugal', 'PL' => 'Poland', 'RO' => 'Romania', 'IN' => 'India', 'PK' => 'Pakistan'];
    $tone = ['new' => 'bg-sky-50 text-sky-700', 'in_progress' => 'bg-amber-50 text-amber-700', 'done' => 'bg-emerald-50 text-emerald-700', 'rejected' => 'bg-rose-50 text-rose-700'];
    $countryList = $type === 'company' ? $prices['company'] : $prices['director'];
@endphp

<div class="space-y-6 animate-fade-in">
    <div>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">New request</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Order a new company or a nominee director (UBO). You see the monthly price before you send.</p>
    </div>

    @if(session('error'))
        <div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-sm font-semibold">{{ session('error') }}</div>
    @endif
    @if(session('message'))
        <div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-sm font-semibold">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form wire:submit="submit" class="{{ $card }} p-6 space-y-5 lg:col-span-2">
            <div class="grid grid-cols-2 gap-3">
                @foreach(\App\Models\ClientRequest::TYPES as $key => $label)
                    <label class="flex items-center gap-3 p-4 rounded-xl border cursor-pointer transition {{ $type === $key ? 'border-sky-500 bg-sky-50/60 dark:bg-sky-950/20' : 'border-slate-200 dark:border-slate-800' }}">
                        <input type="radio" wire:model.live="type" value="{{ $key }}" class="text-sky-600">
                        <span class="font-semibold text-sm text-slate-800 dark:text-slate-100">{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $lbl }}">{{ $type === 'company' ? 'Company country' : 'Director country' }} <span class="text-rose-500">*</span></label>
                    <select wire:model.live="country" class="{{ $inp }}">
                        <option value="">Select a country</option>
                        @foreach($countryList as $code => $price)
                            <option value="{{ $code }}">{{ $names[$code] ?? $code }} — {{ $sym[$price['currency']] ?? $price['currency'] }}{{ number_format($price['amount'], 0) }}/mo</option>
                        @endforeach
                    </select>
                    @error('country') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                @if($type === 'company')
                    <div>
                        <label class="{{ $lbl }}">Nominee director (optional)</label>
                        <select wire:model.live="director_country" class="{{ $inp }}">
                            <option value="">Not needed</option>
                            @foreach($prices['director'] as $code => $price)
                                <option value="{{ $code }}">{{ $names[$code] ?? $code }} — {{ $sym[$price['currency']] ?? $price['currency'] }}{{ number_format($price['amount'], 0) }}/mo</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Desired company name</label>
                        <input type="text" wire:model="company_name" class="{{ $inp }}" placeholder="e.g. Alpha Technology Ltd">
                    </div>
                @else
                    <div>
                        <label class="{{ $lbl }}">For which company</label>
                        <select wire:model="project_id" class="{{ $inp }}">
                            <option value="">New company / not yet registered</option>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Company name (if not in the list)</label>
                        <input type="text" wire:model="company_name" class="{{ $inp }}">
                    </div>
                @endif

                <div class="md:col-span-2">
                    <label class="{{ $lbl }}">Details</label>
                    <textarea wire:model="notes" rows="4" class="{{ $inp }}" placeholder="Business activity, desired timing, anything we should know"></textarea>
                    @error('notes') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            @if(count($quote))
                <div class="p-4 rounded-xl bg-violet-50/60 dark:bg-violet-950/20 border border-violet-100 dark:border-violet-900/40 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Your price per month</p>
                    @foreach($quote as $line)
                        <div class="flex justify-between"><span>{{ $line['label'] }}</span><span class="tabular-nums font-semibold">{{ $sym[$line['currency']] ?? $line['currency'] }}{{ number_format($line['amount'], 2) }}</span></div>
                    @endforeach
                    @if(count($quote) > 1 && collect($quote)->pluck('currency')->unique()->count() === 1)
                        <div class="flex justify-between font-bold border-t border-violet-100 dark:border-violet-900/40 mt-2 pt-2"><span>Total</span><span class="tabular-nums">{{ $sym[$quote[0]['currency']] ?? $quote[0]['currency'] }}{{ number_format(collect($quote)->sum('amount'), 2) }}</span></div>
                    @endif
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-sm">
                    @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
                </div>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="px-6 py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold disabled:opacity-60">
                <span wire:loading.remove wire:target="submit">Send request</span>
                <span wire:loading wire:target="submit">Sending…</span>
            </button>
        </form>

        <div class="space-y-6">
            <div class="{{ $card }} p-6">
                <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3">Price list</h2>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Company maintenance</p>
                @foreach($prices['company'] as $code => $price)
                    <div class="flex justify-between text-sm py-1"><span>{{ $names[$code] ?? $code }}</span><span class="tabular-nums">{{ $sym[$price['currency']] ?? '' }}{{ number_format($price['amount'], 0) }}/mo</span></div>
                @endforeach
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mt-4 mb-1">Nominee director (UBO)</p>
                @foreach($prices['director'] as $code => $price)
                    <div class="flex justify-between text-sm py-1"><span>{{ $names[$code] ?? $code }}</span><span class="tabular-nums">{{ $sym[$price['currency']] ?? '' }}{{ number_format($price['amount'], 0) }}/mo</span></div>
                @endforeach
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mt-4 mb-1">Website</p>
                <div class="flex justify-between text-sm py-1"><span>Per live website</span><span class="tabular-nums">{{ $sym[$prices['website']['currency']] ?? '' }}{{ number_format($prices['website']['amount'], 0) }}/mo</span></div>
            </div>
        </div>
    </div>

    <div class="{{ $card }} p-6">
        <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white mb-3">Your requests</h2>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($requests as $r)
                <div class="py-3 flex flex-wrap items-center gap-3 text-sm">
                    <div class="mr-auto">
                        <div class="font-semibold text-slate-800 dark:text-slate-100">{{ \App\Models\ClientRequest::TYPES[$r->type] }} · {{ $r->country }}{{ $r->director_country ? ' + director '.$r->director_country : '' }}{{ $r->company_name ? ' · '.$r->company_name : '' }}</div>
                        <div class="text-xs text-slate-400">{{ $r->created_at->format('d.m.Y H:i') }}@if($r->quoted_amount) · {{ $sym[$r->quoted_currency] ?? $r->quoted_currency }}{{ number_format($r->quoted_amount, 2) }}/mo @endif</div>
                        @if($r->admin_note)<div class="text-xs text-slate-500 mt-1">Manager: {{ $r->admin_note }}</div>@endif
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $tone[$r->status] ?? '' }}">{{ \App\Models\ClientRequest::STATUSES[$r->status] }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-400">No requests yet.</p>
            @endforelse
        </div>
    </div>
</div>
