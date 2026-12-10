@php
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl shadow-sm';
    $input = 'px-3.5 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500';
    $btn = 'px-3 py-2 rounded-xl text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white transition';
@endphp

<div class="space-y-6 animate-fade-in">
    <x-flash-message />

    <div>
        <a href="{{ route('partners.index') }}" class="text-xs font-semibold text-sky-600"><i class="fa-solid fa-arrow-left mr-1"></i>Partners</a>
        <h1 class="font-outfit font-extrabold text-2xl md:text-3xl text-slate-800 dark:text-white tracking-tight mt-1">Director Curator mapping</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Each free-text value is linked to a real user (partner or colleague) for all its companies at once. The old text is kept. Several values may go to one person (for example "david" and "david (superverify)").</p>
    </div>

    @if($created)
        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-sm text-amber-900 dark:text-amber-200">
            <p class="font-bold">Partner created. Copy the password now: it is shown only once.</p>
            <p class="mt-1 font-mono">{{ $created['name'] }} · {{ $created['email'] }} · {{ $created['password'] }}</p>
            <button type="button" wire:click="dismissCreated" class="mt-2 text-xs font-bold underline">I have saved it</button>
        </div>
    @endif

    <div class="{{ $card }} p-5 overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400">
                <th class="py-2 pr-3">Value</th><th class="py-2 pr-3">Companies</th><th class="py-2 pr-3">Linked to</th><th class="py-2">Link / create</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($groups as $g)
                    <tr wire:key="map-{{ $g->h }}" class="align-top">
                        <td class="py-3 pr-3 font-semibold">{{ $g->label }}</td>
                        <td class="py-3 pr-3">{{ $g->companies }}@if($g->unlinked > 0) <span class="text-xs text-amber-600">({{ $g->unlinked }} not linked)</span>@endif</td>
                        <td class="py-3 pr-3">{{ $g->linked_to ? ($linked[$g->linked_to]->name ?? '#'.$g->linked_to) : '—' }}</td>
                        <td class="py-3 space-y-2">
                            <div class="flex gap-2">
                                <select wire:model="choice.{{ $g->h }}" class="{{ $input }}">
                                    <option value="">Existing user…</option>
                                    @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                                </select>
                                <button type="button" wire:click="linkExisting(@js($g->h))" class="{{ $btn }}">Link</button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <input type="text" wire:model="newName.{{ $g->h }}" placeholder="New partner name" class="{{ $input }}">
                                <input type="email" wire:model="newEmail.{{ $g->h }}" placeholder="Email" class="{{ $input }}">
                                <button type="button" wire:click="createPartner(@js($g->h))" class="{{ $btn }} !bg-violet-600 hover:!bg-violet-700">Create partner</button>
                            </div>
                            @error('newName.'.$g->h)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                            @error('newEmail.'.$g->h)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
