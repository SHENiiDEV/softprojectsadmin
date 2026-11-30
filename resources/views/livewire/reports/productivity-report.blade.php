<div class="space-y-6">
    <x-slot name="header">Productivity Report</x-slot>

    @php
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
            <span class="text-xs text-slate-400">Click a column to sort</span>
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
                        <tr wire:key="prod-{{ $row['user']->id }}" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors {{ $row['active'] ? '' : 'opacity-60' }}">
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
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $row['name'] }}</span>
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
</div>
