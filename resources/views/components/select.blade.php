@props([
    'model',
    'options' => [],
    'placeholder' => 'Select...',
    'live' => false,
    'search' => null,
    'size' => 'md',
])

{{--
    Searchable dropdown (Select2 style) bound to a Livewire property.
    options: [['value' => 'x', 'label' => 'X', 'hint' => 'optional'], ...] or ['x' => 'X'].
    The list is positioned with fixed coordinates so scrolling modals never clip it.
--}}
@php
    $normalized = collect($options)->map(function ($opt, $key) {
        return is_array($opt)
            ? ['value' => (string) ($opt['value'] ?? ''), 'label' => (string) ($opt['label'] ?? ''), 'hint' => $opt['hint'] ?? null]
            : ['value' => (string) $key, 'label' => (string) $opt, 'hint' => null];
    })->values();
    $searchable = $search ?? $normalized->count() > 6;
    $pad = $size === 'sm' ? 'px-3 py-1.5 text-xs' : 'px-3.5 py-2 text-xs';
@endphp

<div
    x-data="{
        value: $wire.entangle(@js($model)){{ $live ? '.live' : '' }},
        options: @js($normalized),
        open: false,
        query: '',
        active: 0,
        box: { top: 0, left: 0, width: 0 },
        get selected() { return this.options.find(o => String(o.value) === String(this.value ?? '')) || null; },
        get filtered() {
            const q = this.query.trim().toLowerCase();
            return q === '' ? this.options : this.options.filter(o => o.label.toLowerCase().includes(q));
        },
        place() {
            const r = this.$refs.btn.getBoundingClientRect();
            const room = window.innerHeight - r.bottom;
            this.box = { left: r.left, width: Math.max(r.width, 180), top: room < 260 && r.top > room ? Math.max(8, r.top - 252) : r.bottom + 4 };
        },
        toggle() {
            this.open = ! this.open;
            if (this.open) {
                this.query = '';
                this.active = Math.max(0, this.options.findIndex(o => String(o.value) === String(this.value ?? '')));
                this.place();
                this.$nextTick(() => { if (this.$refs.q) { this.$refs.q.focus(); } });
            }
        },
        choose(o) { this.value = o.value; this.open = false; },
        move(step) { const n = this.filtered.length; if (n) { this.active = (this.active + step + n) % n; } },
        pick() { if (this.filtered[this.active]) { this.choose(this.filtered[this.active]); } },
    }"
    x-on:keydown.escape.window="open = false"
    x-on:click.window="if (open && ! $refs.btn.contains($event.target) && ! $refs.list.contains($event.target)) { open = false }"
    x-on:resize.window="if (open) { place() }"
    x-on:scroll.window.capture="if (open && $refs.list && ! $refs.list.contains($event.target)) { place() }"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <button type="button" x-ref="btn" x-on:click="toggle()"
            x-on:keydown.arrow-down.prevent="if (! open) { toggle() } else { move(1) }"
            x-on:keydown.arrow-up.prevent="move(-1)"
            class="w-full flex items-center justify-between gap-2 {{ $pad }} bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-left text-slate-800 dark:text-slate-100 hover:border-slate-300 dark:hover:border-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all duration-150">
        <span class="truncate" x-text="selected ? selected.label : @js($placeholder)" x-bind:class="selected && selected.value !== '' ? '' : 'text-slate-400'"></span>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform shrink-0" x-bind:class="open ? 'rotate-180' : ''"></i>
    </button>

    {{-- Teleported to <body>: modals with transforms, overflow or their own click-away handlers must not clip or close it. --}}
    <template x-teleport="body">
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms x-on:click.stop
         x-bind:style="`top:${box.top}px;left:${box.left}px;width:${box.width}px`"
         class="fixed z-[80] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl overflow-hidden">
        @if($searchable)
            <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                    <input type="text" x-ref="q" x-model="query" placeholder="Search..." autocomplete="off"
                           x-on:input="active = 0"
                           x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.enter.prevent="pick()"
                           class="w-full pl-8 pr-3 py-1.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                </div>
            </div>
        @endif
        <ul x-ref="list" class="max-h-60 overflow-y-auto py-1">
            <template x-for="(o, index) in filtered" x-bind:key="o.value + '-' + index">
                <li>
                    <button type="button" x-on:click="choose(o)" x-on:mouseenter="active = index"
                            class="w-full flex items-center justify-between gap-2 text-left px-3.5 py-2 text-xs text-slate-700 dark:text-slate-200"
                            x-bind:class="index === active ? 'bg-sky-50 dark:bg-sky-950/30' : ''">
                        <span class="truncate" x-text="o.label"></span>
                        <span class="flex items-center gap-2 shrink-0">
                            <span class="text-[10px] text-slate-400" x-show="o.hint" x-text="o.hint"></span>
                            <i class="fa-solid fa-check text-sky-500 text-[10px]" x-show="selected && selected.value === o.value"></i>
                        </span>
                    </button>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3.5 py-3 text-xs text-slate-400">Nothing found</li>
        </ul>
    </div>
    </template>
</div>
