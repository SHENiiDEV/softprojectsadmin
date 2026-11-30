<div class="space-y-6">
    <x-slot name="header">Productivity Report</x-slot>

    @php
        $fmt = fn ($sec) => $sec >= 3600 ? floor($sec / 3600).'h '.str_pad((string) floor(($sec % 3600) / 60), 2, '0', STR_PAD_LEFT).'m' : max(1, (int) round($sec / 60)).' min';
        $deltaDone = $totalTasksDone - $prevDone;
        $deltaHours = round($totalHours - $prevHours, 1);
        $columns = [
            ['key' => 'tasks_completed', 'label' => 'Completed', 'hint' => 'Tasks moved to Done in this period', 'align' => 'center'],
            ['key' => 'tasks_total', 'label' => 'Created', 'hint' => 'Tasks created in this period and assigned to the person', 'align' => 'center'],
            ['key' => 'completion_rate', 'label' => 'Completion', 'hint' => 'Completed ÷ Created', 'align' => 'left'],
            ['key' => 'hours_logged', 'label' => 'Hours', 'hint' => 'Tracked time in this period', 'align' => 'center'],
            ['key' => 'overdue', 'label' => 'Overdue now', 'hint' => 'Open tasks past their due date today (not limited to the period)', 'align' => 'center'],
            ['key' => 'score', 'label' => 'Score', 'hint' => 'Completed × 10 + hours × 10 − overdue × 5', 'align' => 'right'],
        ];
    @endphp

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-outfit font-extrabold text-2xl text-slate-800 dark:text-white tracking-tight">Productivity Report</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Team performance, compared with the previous period.</p>
        </div>
        <button type="button" wire:click="export" wire:loading.attr="disabled" wire:target="export"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
            <i class="fa-solid fa-file-csv"></i> Export CSV
        </button>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center gap-4">
            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1 self-start" role="group" aria-label="Period">
                @foreach(\App\Livewire\Reports\ProductivityReport::PERIODS as $key => $name)
                    <button type="button" wire:click="setPeriod('{{ $key }}')" aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $period === $key ? 'bg-white dark:bg-slate-700 text-sky-600 dark:text-sky-300 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200' }}">
                        {{ $name }}
                    </button>
                @endforeach
            </div>

            <div class="inline-flex items-center gap-1 self-start">
                <button type="button" wire:click="previous" aria-label="Previous period"
                        class="h-9 w-9 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"><i class="fa-solid fa-chevron-left text-xs"></i></button>
                <span class="min-w-[11rem] text-center text-sm font-semibold text-slate-700 dark:text-slate-200 px-2">{{ $label }}</span>
                <button type="button" wire:click="next" aria-label="Next period" @disabled($isCurrent)
                        class="h-9 w-9 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"><i class="fa-solid fa-chevron-right text-xs"></i></button>
                @if(! $isCurrent)
                    <button type="button" wire:click="thisPeriod" class="ml-1 px-3 h-9 rounded-lg text-xs font-semibold text-sky-600 dark:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950/40 transition-colors">Back to current</button>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-3 lg:ml-auto">
                <select wire:model.live="userId" aria-label="Team member"
                        class="px-3.5 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                    <option value="">All team members</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                    <input type="checkbox" wire:model.live="hideInactive" class="rounded border-slate-300 dark:border-slate-600 text-sky-600 focus:ring-sky-500">
                    Hide people with no activity
                </label>
            </div>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 p-5 rounded-2xl shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-400">Tasks completed</span>
                <span class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400"><i class="fa-solid fa-check-double"></i></span>
            </div>
            <h3 class="font-outfit font-bold text-3xl text-slate-700 dark:text-slate-100 mt-3">{{ $totalTasksDone }}</h3>
            <p class="text-xs mt-1 {{ $deltaDone > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($deltaDone < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                @if($deltaDone === 0) Same as previous period @else {{ $deltaDone > 0 ? '▲ +' : '▼ ' }}{{ $deltaDone }} vs previous period @endif
            </p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 p-5 rounded-2xl shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-400">Hours logged</span>
                <span class="p-2.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400"><i class="fa-solid fa-clock"></i></span>
            </div>
            <h3 class="font-outfit font-bold text-3xl text-slate-700 dark:text-slate-100 mt-3">{{ $totalHours }}h</h3>
            <p class="text-xs mt-1 {{ $deltaHours > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($deltaHours < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                @if($deltaHours == 0) Same as previous period @else {{ $deltaHours > 0 ? '▲ +' : '▼ ' }}{{ $deltaHours }}h vs previous period @endif
            </p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 p-5 rounded-2xl shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-400">Overdue now</span>
                <span class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400"><i class="fa-solid fa-triangle-exclamation"></i></span>
            </div>
            <h3 class="font-outfit font-bold text-3xl text-slate-700 dark:text-slate-100 mt-3">{{ $totalOverdue }}</h3>
            <p class="text-xs text-slate-400 mt-1">Open tasks past their due date</p>
        </div>
    </div>

    <!-- Team Leaderboard -->
    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Team leaderboard</h2>
            <span class="text-xs text-slate-400">Click a column to sort, a person to see details</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-slate-400 dark:text-slate-500 text-xs font-semibold uppercase border-b border-slate-100 dark:border-slate-800/60">
                        <th class="py-3 px-3 w-10">#</th>
                        <th class="py-3 px-3" aria-sort="{{ $sortBy === 'name' ? ($sortDir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" wire:click="sort('name')" class="inline-flex items-center gap-1 uppercase hover:text-slate-600 dark:hover:text-slate-300">
                                Member @if($sortBy === 'name')<i class="fa-solid {{ $sortDir === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down' }} text-sky-500"></i>@endif
                            </button>
                        </th>
                        @foreach($columns as $col)
                            <th class="py-3 px-3 {{ $col['align'] === 'center' ? 'text-center' : ($col['align'] === 'right' ? 'text-right' : 'text-left') }}"
                                aria-sort="{{ $sortBy === $col['key'] ? ($sortDir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <button type="button" wire:click="sort('{{ $col['key'] }}')" title="{{ $col['hint'] }}" class="inline-flex items-center gap-1 uppercase hover:text-slate-600 dark:hover:text-slate-300">
                                    {{ $col['label'] }} @if($sortBy === $col['key'])<i class="fa-solid {{ $sortDir === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down' }} text-sky-500"></i>@endif
                                </button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/40 text-sm">
                    @forelse($userStats as $index => $row)
                        <tr wire:key="prod-{{ $row['user']->id }}" wire:click="openDetail({{ $row['user']->id }})" class="cursor-pointer hover:bg-sky-50/60 dark:hover:bg-slate-800/40 transition-colors {{ $row['active'] ? '' : 'opacity-60' }}">
                            <td class="py-3 px-3 text-slate-400 text-xs">
                                @if($sortBy === 'score' && $sortDir === 'desc' && $row['score'] > 0 && $index < 3)
                                    <span class="text-base">{{ ['🥇', '🥈', '🥉'][$index] }}</span>
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-8 w-8 rounded-full bg-gradient-to-tr from-sky-400 to-indigo-500 text-white font-bold flex items-center justify-center text-xs uppercase shrink-0">{{ mb_substr($row['name'], 0, 2) }}</div>
                                    <button type="button" wire:click.stop="openDetail({{ $row['user']->id }})" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-sky-600 dark:hover:text-sky-300 text-left">{{ $row['name'] }}</button>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-center font-semibold text-emerald-600 dark:text-emerald-400">{{ $row['tasks_completed'] }}</td>
                            <td class="py-3 px-3 text-center text-slate-600 dark:text-slate-400">{{ $row['tasks_total'] }}</td>
                            <td class="py-3 px-3 min-w-[9rem]">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-slate-100 dark:bg-slate-800 rounded-full h-1.5">
                                        <div class="h-1.5 rounded-full {{ $row['completion_rate'] >= 70 ? 'bg-emerald-500' : ($row['completion_rate'] >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $row['completion_rate'] }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 w-9 text-right">{{ $row['tasks_total'] > 0 ? $row['completion_rate'].'%' : '—' }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-center text-sky-600 dark:text-sky-400 font-semibold">{{ $row['hours_logged'] }}h</td>
                            <td class="py-3 px-3 text-center">
                                @if($row['overdue'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-600 dark:bg-rose-950/30 dark:text-rose-400">{{ $row['overdue'] }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if($row['score_delta'] !== 0)
                                        <span class="text-[11px] font-semibold {{ $row['score_delta'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}" title="Change vs previous period">{{ $row['score_delta'] > 0 ? '▲ +' : '▼ ' }}{{ $row['score_delta'] }}</span>
                                    @endif
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $row['score'] >= 50 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400' : ($row['score'] >= 20 ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400') }}">{{ $row['score'] }} pts</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <p class="text-slate-500 dark:text-slate-400">No activity in {{ $label }}.</p>
                                <div class="mt-3 flex items-center justify-center gap-3">
                                    <button type="button" wire:click="previous" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-sky-600 dark:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950/40">Previous period</button>
                                    <button type="button" wire:click="resetFilters" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">Reset filters</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($hiddenCount > 0)
            <p class="mt-4 text-xs text-slate-400">{{ $hiddenCount }} {{ \Illuminate\Support\Str::plural('person', $hiddenCount) }} with no activity hidden.
                <button type="button" wire:click="$set('hideInactive', false)" class="text-sky-600 dark:text-sky-300 font-semibold hover:underline">Show all</button></p>
        @endif
        <p class="mt-3 text-xs text-slate-400">Score = completed × 10 + hours × 10 − overdue × 5 (never below 0). Overdue is counted as of today.</p>
    </div>
    <!-- Member details panel -->
    @if($member)
        <div class="fixed inset-0 z-50" wire:key="member-panel" wire:keydown.escape.window="closeDetail" role="dialog" aria-modal="true" aria-label="Details for {{ $member['user']->name }}">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="closeDetail"></div>
            <div class="absolute inset-y-0 right-0 w-full max-w-xl bg-slate-50 dark:bg-slate-950 shadow-2xl flex flex-col">

                <div class="shrink-0 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 px-5 py-4 flex items-center gap-4">
                    <div class="h-14 w-14 rounded-2xl bg-gradient-to-tr from-sky-400 to-indigo-500 text-white font-bold flex items-center justify-center text-lg uppercase shrink-0">{{ mb_substr($member['user']->name, 0, 2) }}</div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-outfit font-extrabold text-xl text-slate-800 dark:text-white truncate">{{ $member['user']->name }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                            @if($member['role'])<span class="capitalize font-semibold">{{ $member['role'] }}</span> · @endif{{ $member['user']->email }}
                        </p>
                        <p class="text-xs text-sky-600 dark:text-sky-300 font-semibold mt-0.5">{{ $label }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" aria-label="Close"
                            class="h-10 w-10 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="flex-1 overflow-y-auto px-5 py-5 space-y-5">

                    <!-- KPI tiles -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                            <p class="text-xs font-semibold text-slate-400">Score</p>
                            <p class="font-outfit font-bold text-3xl text-slate-800 dark:text-white mt-1">{{ $member['score'] }}</p>
                            <p class="text-xs mt-1 {{ $member['score_delta'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($member['score_delta'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                                @if($member['score_delta'] === 0) Same as previous period @else {{ $member['score_delta'] > 0 ? '▲ +' : '▼ ' }}{{ $member['score_delta'] }} vs previous @endif
                            </p>
                        </div>
                        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                            <p class="text-xs font-semibold text-slate-400">Tasks completed</p>
                            <p class="font-outfit font-bold text-3xl text-emerald-600 dark:text-emerald-400 mt-1">{{ $member['completed'] }}</p>
                            <p class="text-xs mt-1 {{ $member['done_delta'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($member['done_delta'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                                @if($member['done_delta'] === 0) Same as previous period @else {{ $member['done_delta'] > 0 ? '▲ +' : '▼ ' }}{{ $member['done_delta'] }} vs previous @endif
                            </p>
                        </div>
                        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                            <p class="text-xs font-semibold text-slate-400">Hours logged</p>
                            <p class="font-outfit font-bold text-3xl text-sky-600 dark:text-sky-400 mt-1">{{ $member['hours'] }}h</p>
                            <p class="text-xs mt-1 {{ $member['hours_delta'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($member['hours_delta'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                                @if($member['hours_delta'] == 0) Same as previous period @else {{ $member['hours_delta'] > 0 ? '▲ +' : '▼ ' }}{{ $member['hours_delta'] }}h vs previous @endif
                            </p>
                        </div>
                        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                            <p class="text-xs font-semibold text-slate-400">Open / overdue now</p>
                            <p class="font-outfit font-bold text-3xl text-slate-800 dark:text-white mt-1">{{ $member['open'] }}<span class="text-lg text-slate-400"> / </span><span class="{{ $member['overdue_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">{{ $member['overdue_count'] }}</span></p>
                            <p class="text-xs text-slate-400 mt-1">Created in period: {{ $member['created'] }}@if($member['completion'] !== null) · {{ $member['completion'] }}% done @endif</p>
                        </div>
                    </div>

                    <!-- Time chart -->
                    @if(count($member['buckets']) > 0)
                        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-outfit font-bold text-sm text-slate-800 dark:text-white">Time by {{ $period === 'quarter' ? 'week' : 'day' }}</h3>
                                <span class="text-xs text-slate-400">{{ $member['log_count'] }} {{ \Illuminate\Support\Str::plural('entry', $member['log_count']) }}@if($member['avg_session'] > 0) · avg {{ $fmt($member['avg_session']) }}@endif</span>
                            </div>
                            <div class="flex items-end gap-1 h-32">
                                @foreach($member['buckets'] as $b)
                                    <div class="flex-1 min-w-0 h-full flex flex-col justify-end items-center" title="{{ $b['title'] }}: {{ $b['seconds'] > 0 ? $fmt($b['seconds']) : 'no time' }}">
                                        <div class="w-full rounded-t {{ $b['seconds'] > 0 ? 'bg-sky-500' : ($b['weekend'] ? 'bg-slate-100 dark:bg-slate-800/50' : 'bg-slate-200 dark:bg-slate-800') }}"
                                             style="height: {{ $b['seconds'] > 0 ? max(4, round($b['seconds'] / $member['max_bucket'] * 100)) : 3 }}%"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex gap-1 mt-1.5">
                                @foreach($member['buckets'] as $b)
                                    <span class="flex-1 min-w-0 text-center text-[9px] text-slate-400 truncate">{{ count($member['buckets']) > 16 && ! $loop->first && $loop->iteration % 5 !== 0 ? '' : $b['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Time by project -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                        <h3 class="font-outfit font-bold text-sm text-slate-800 dark:text-white mb-3">Time by project</h3>
                        @forelse($member['by_project'] as $proj)
                            <div class="mb-3 last:mb-0">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    @if($proj['id'])
                                        <a href="{{ route('projects.show', $proj['id']) }}" wire:navigate class="font-semibold text-slate-700 dark:text-slate-200 hover:text-sky-600 truncate">{{ $proj['name'] }}</a>
                                    @else
                                        <span class="font-semibold text-slate-500 dark:text-slate-400 truncate">{{ $proj['name'] }}</span>
                                    @endif
                                    <span class="text-slate-500 dark:text-slate-400 shrink-0 ml-3">{{ $fmt($proj['seconds']) }} · {{ round($proj['seconds'] / $member['project_total'] * 100) }}%</span>
                                </div>
                                <div class="bg-slate-100 dark:bg-slate-800 rounded-full h-1.5"><div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ round($proj['seconds'] / $member['project_total'] * 100) }}%"></div></div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">No time tracked in this period.</p>
                        @endforelse
                    </div>

                    <!-- Overdue now -->
                    @if($member['overdue_tasks']->isNotEmpty())
                        <div class="bg-white dark:bg-slate-900 border border-rose-100 dark:border-rose-900/40 rounded-2xl p-4">
                            <h3 class="font-outfit font-bold text-sm text-rose-600 dark:text-rose-400 mb-3"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Overdue now</h3>
                            <ul class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                @foreach($member['overdue_tasks'] as $t)
                                    <li class="py-2 flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $t->title }}</p>
                                            <p class="text-xs text-slate-400 truncate">{{ $t->project?->name ?? 'No project' }}</p>
                                        </div>
                                        <span class="shrink-0 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $t->due_date->diffInDays(now()->startOfDay()) }}d late</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Completed tasks -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                        <h3 class="font-outfit font-bold text-sm text-slate-800 dark:text-white mb-3">Completed in this period</h3>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @forelse($member['done_tasks'] as $t)
                                <li class="py-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 truncate"><i class="fa-solid fa-circle-check text-emerald-500 mr-1.5"></i>{{ $t->title }}</p>
                                        <p class="text-xs text-slate-400 truncate">{{ $t->project?->name ?? 'No project' }}</p>
                                    </div>
                                    <span class="shrink-0 text-xs text-slate-400">{{ $t->updated_at->format('d M') }}</span>
                                </li>
                            @empty
                                <li class="py-2 text-sm text-slate-400">Nothing completed in this period.</li>
                            @endforelse
                        </ul>
                        @if($member['completed'] > $member['done_tasks']->count())
                            <p class="text-xs text-slate-400 mt-2">and {{ $member['completed'] - $member['done_tasks']->count() }} more</p>
                        @endif
                    </div>

                    <!-- Recent time entries -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4">
                        <h3 class="font-outfit font-bold text-sm text-slate-800 dark:text-white mb-3">Latest time entries</h3>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @forelse($member['recent_logs'] as $log)
                                <li class="py-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $log->task?->title ?? 'Deleted task' }}</p>
                                        <p class="text-xs text-slate-400">{{ $log->started_at->format('D, d M · H:i') }} – {{ $log->stopped_at->format('H:i') }}</p>
                                    </div>
                                    <span class="shrink-0 text-xs font-bold text-sky-600 dark:text-sky-400">{{ $fmt((int) $log->duration_seconds) }}</span>
                                </li>
                            @empty
                                <li class="py-2 text-sm text-slate-400">No time entries in this period.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="shrink-0 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800 px-5 py-3 flex items-center justify-between">
                    <span class="text-xs text-slate-400">Period follows the report filters</span>
                    <button type="button" wire:click="closeDetail" class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
