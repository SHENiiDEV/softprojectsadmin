@php
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $tone = ['new' => 'bg-sky-50 text-sky-700', 'in_progress' => 'bg-amber-50 text-amber-700', 'done' => 'bg-emerald-50 text-emerald-700', 'rejected' => 'bg-rose-50 text-rose-700'];
@endphp
<div class="space-y-6 animate-fade-in">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight">Client requests</h1>
            <p class="text-sm text-slate-500 mt-1">New companies and nominee directors ordered through the Partner Portal.</p>
        </div>
        <select wire:model.live="filter" class="px-4 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm">
            <option value="open">Open</option>
            <option value="all">All</option>
        </select>
    </div>

    <div class="space-y-3">
        @forelse($requests as $r)
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-5 shadow-sm space-y-3" wire:key="req-{{ $r->id }}">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="mr-auto">
                        <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $r->client->name }} · {{ \App\Models\ClientRequest::TYPES[$r->type] }} · {{ $r->country }}{{ $r->director_country ? ' + director '.$r->director_country : '' }}</div>
                        <div class="text-xs text-slate-400">{{ $r->created_at->format('d.m.Y H:i') }} · {{ $r->user?->name }}@if($r->quoted_amount) · quoted {{ $sym[$r->quoted_currency] ?? $r->quoted_currency }}{{ number_format($r->quoted_amount, 2) }}/mo @endif</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $tone[$r->status] ?? '' }}">{{ \App\Models\ClientRequest::STATUSES[$r->status] }}</span>
                </div>
                @if($r->task_id)<a href="{{ route('tasks.kanban') }}" class="text-xs font-semibold text-sky-600 hover:underline" wire:navigate>Also on the Kanban board (Client Requests column)</a>@endif
                @if($r->company_name || $r->project)<p class="text-sm">Company: <strong>{{ $r->project?->name ?? $r->company_name }}</strong></p>@endif
                @if($r->notes)<p class="text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ $r->notes }}</p>@endif
                @can('manage_clients')
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" wire:model="notes.{{ $r->id }}" placeholder="Note for the client" class="flex-1 min-w-[200px] px-3 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-sm">
                        @foreach(\App\Models\ClientRequest::STATUSES as $key => $label)
                            @if($key !== $r->status)
                                <button type="button" wire:click="setStatus({{ $r->id }}, '{{ $key }}')" class="px-3 py-2 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800">{{ $label }}</button>
                            @endif
                        @endforeach
                    </div>
                @endcan
            </div>
        @empty
            <p class="text-sm text-slate-400">Nothing here.</p>
        @endforelse
    </div>
</div>
