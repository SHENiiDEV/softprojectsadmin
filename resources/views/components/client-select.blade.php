@props(['model' => 'client_id', 'clients', 'placeholder' => 'No client', 'live' => false, 'exclude' => []])

@php
    $options = collect($clients)->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'taken' => in_array($c->id, (array) $exclude)])->values();
@endphp

<div
    x-data="{
        value: $wire.entangle(@js($model)){{ $live ? '.live' : '' }},
        options: @js($options),
        open: false,
        search: '',
        active: 0,
        get selected() { return this.options.find(o => o.id == this.value) || null },
        get filtered() {
            const q = this.search.trim().toLowerCase();
            return q === '' ? this.options : this.options.filter(o => o.name.toLowerCase().includes(q));
        },
        choose(id) { if (id !== null && this.options.find(o => o.id == id)?.taken) { return; } this.value = id; this.open = false; this.search = ''; },
        toggle() { this.open = ! this.open; this.active = 0; if (this.open) { this.$nextTick(() => this.$refs.search.focus()); } },
        move(step) { const n = this.filtered.length; if (n) { this.active = (this.active + step + n) % n; } },
        pick() { if (this.filtered[this.active] && ! this.filtered[this.active].taken) { this.choose(this.filtered[this.active].id); } },
    }"
    x-on:keydown.escape.window="open = false"
    x-on:click.outside="open = false"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <button type="button" x-on:click="toggle()"
            class="w-full flex items-center justify-between gap-2 px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-left text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all duration-200">
        <span class="flex items-center gap-2 min-w-0">
            <span class="w-6 h-6 rounded-lg bg-sky-100 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center text-[11px] font-bold shrink-0" x-text="selected ? selected.name.charAt(0).toUpperCase() : '·'"></span>
            <span class="truncate" x-text="selected ? selected.name : @js($placeholder)" x-bind:class="selected ? '' : 'text-slate-400'"></span>
        </span>
        <span class="flex items-center gap-2 shrink-0">
            <span x-show="selected" x-on:click.stop="choose(null)" class="text-slate-400 hover:text-rose-500" title="Clear"><i class="fa-solid fa-xmark"></i></span>
            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''"></i>
        </span>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute z-30 mt-2 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl overflow-hidden">
        <div class="p-2 border-b border-slate-100 dark:border-slate-800">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="text" x-ref="search" x-model="search" placeholder="Search clients..."
                       x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.enter.prevent="pick()"
                       x-on:input="active = 0"
                       class="w-full pl-8 pr-3 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
            </div>
        </div>
        <ul class="max-h-60 overflow-y-auto py-1">
            <li>
                <button type="button" x-on:click="choose(null)" class="w-full text-left px-4 py-2 text-sm text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60">{{ $placeholder }}</button>
            </li>
            <template x-for="(option, index) in filtered" x-bind:key="option.id">
                <li>
                    <button type="button" x-on:click="choose(option.id)" x-on:mouseenter="active = index" x-bind:disabled="option.taken"
                            class="w-full flex items-center justify-between gap-2 text-left px-4 py-2 text-sm text-slate-700 dark:text-slate-200"
                            x-bind:class="option.taken ? 'opacity-50 cursor-not-allowed' : (index === active ? 'bg-sky-50 dark:bg-sky-950/30' : '')">
                        <span class="truncate" x-text="option.name"></span>
                        <span class="text-[11px] text-slate-400" x-show="option.taken">Already added</span>
                        <i class="fa-solid fa-check text-sky-500 text-xs" x-show="! option.taken && option.id == value"></i>
                    </button>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-4 py-3 text-sm text-slate-400">Nothing found</li>
        </ul>
    </div>
</div>
