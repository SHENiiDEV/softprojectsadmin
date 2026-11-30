<?php

namespace App\Livewire\Reports;

use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ProductivityReport extends Component
{
    public const PERIODS = ['today' => 'Today', 'week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarter'];

    public const SORTABLE = ['name', 'tasks_completed', 'tasks_total', 'completion_rate', 'hours_logged', 'overdue', 'score'];

    public string $period = 'week';

    /** 0 = current period, -1 = the one before, … */
    public int $offset = 0;

    public string $userId = '';

    public bool $hideInactive = true;

    public string $sortBy = 'score';

    public string $sortDir = 'desc';

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, self::PERIODS)) {
            $this->period = 'week';
        }
        $this->offset = 0;
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
        $this->updatedPeriod();
    }

    public function previous(): void
    {
        $this->offset--;
    }

    public function next(): void
    {
        $this->offset = min(0, $this->offset + 1);
    }

    public function thisPeriod(): void
    {
        $this->offset = 0;
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = $column === 'name' ? 'asc' : 'desc';
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['userId', 'offset']);
        $this->hideInactive = true;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function dateRange(int $offset): array
    {
        $now = Carbon::now();

        $base = match ($this->period) {
            'today' => $now->copy()->addDays($offset),
            'month' => $now->copy()->startOfMonth()->addMonthsNoOverflow($offset),
            'quarter' => $now->copy()->startOfQuarter()->addMonthsNoOverflow($offset * 3),
            default => $now->copy()->startOfWeek()->addWeeks($offset),
        };

        return match ($this->period) {
            'today' => [$base->copy()->startOfDay(), $base->copy()->endOfDay()],
            'month' => [$base->copy()->startOfMonth(), $base->copy()->endOfMonth()],
            'quarter' => [$base->copy()->startOfQuarter(), $base->copy()->endOfQuarter()],
            default => [$base->copy()->startOfWeek(), $base->copy()->endOfWeek()],
        };
    }

    private function periodLabel(Carbon $from, Carbon $to): string
    {
        return match ($this->period) {
            'today' => $this->offset === 0 ? 'Today, '.$from->format('d M Y') : $from->format('l, d M Y'),
            'month' => $from->format('F Y'),
            'quarter' => 'Q'.$from->quarter.' '.$from->year,
            default => $from->format('d M').' – '.$to->format('d M Y'),
        };
    }

    /**
     * Per-user numbers for a period, computed with a handful of queries
     * instead of several per user.
     *
     * @return array<int, array{tasks_completed:int, tasks_total:int, overdue:int, seconds:int}>
     */
    private function statsFor(Carbon $from, Carbon $to): array
    {
        $today = now()->startOfDay();

        $tasks = Task::query()
            ->select(['id', 'assigned_to', 'status', 'created_at', 'updated_at', 'due_date'])
            ->where(function ($q) use ($from, $to, $today) {
                $q->whereBetween('created_at', [$from, $to])
                    ->orWhere(fn ($d) => $d->where('status', 'done')->whereBetween('updated_at', [$from, $to]))
                    ->orWhere(fn ($o) => $o->whereNotNull('due_date')->where('due_date', '<', $today)->where('status', '!=', 'done'));
            })
            ->get();

        $assignees = DB::table('task_user')
            ->whereIn('task_id', $tasks->pluck('id'))
            ->get()
            ->groupBy('task_id');

        $stats = [];
        $blank = ['tasks_completed' => 0, 'tasks_total' => 0, 'overdue' => 0, 'seconds' => 0];

        foreach ($tasks as $task) {
            $ids = collect($assignees->get($task->id, []))->pluck('user_id')
                ->when($task->assigned_to, fn ($c) => $c->push($task->assigned_to))
                ->unique();

            $created = $task->created_at && $task->created_at->between($from, $to);
            $completed = $task->status === 'done' && $task->updated_at && $task->updated_at->between($from, $to);
            $overdue = $task->status !== 'done' && $task->due_date && $task->due_date->lt($today);

            foreach ($ids as $id) {
                $stats[$id] ??= $blank;
                $stats[$id]['tasks_total'] += $created ? 1 : 0;
                $stats[$id]['tasks_completed'] += $completed ? 1 : 0;
                $stats[$id]['overdue'] += $overdue ? 1 : 0;
            }
        }

        $logged = TaskTimeLog::query()
            ->whereNotNull('stopped_at')
            ->whereBetween('started_at', [$from, $to])
            ->selectRaw('user_id, SUM(duration_seconds) as seconds')
            ->groupBy('user_id')
            ->pluck('seconds', 'user_id');

        foreach ($logged as $id => $seconds) {
            $stats[$id] ??= $blank;
            $stats[$id]['seconds'] = (int) $seconds;
        }

        return $stats;
    }

    public static function score(int $done, int $seconds, int $overdue): int
    {
        return max(0, ($done * 10) + (int) ($seconds / 360) - ($overdue * 5));
    }

    private function buildRows(array $current, array $previous): Collection
    {
        $users = User::query()
            ->when($this->userId !== '', fn ($q) => $q->where('id', $this->userId))
            ->orderBy('name')
            ->get();

        $rows = $users->map(function (User $user) use ($current, $previous) {
            $c = $current[$user->id] ?? ['tasks_completed' => 0, 'tasks_total' => 0, 'overdue' => 0, 'seconds' => 0];
            $p = $previous[$user->id] ?? ['tasks_completed' => 0, 'tasks_total' => 0, 'overdue' => 0, 'seconds' => 0];

            $score = self::score($c['tasks_completed'], $c['seconds'], $c['overdue']);

            return [
                'user' => $user,
                'name' => $user->name,
                'tasks_completed' => $c['tasks_completed'],
                'tasks_total' => $c['tasks_total'],
                'overdue' => $c['overdue'],
                'hours_logged' => round($c['seconds'] / 3600, 1),
                'completion_rate' => $c['tasks_total'] > 0 ? min(100, (int) round($c['tasks_completed'] / $c['tasks_total'] * 100)) : 0,
                'score' => $score,
                'score_delta' => $score - self::score($p['tasks_completed'], $p['seconds'], $p['overdue']),
                'active' => $c['tasks_completed'] + $c['tasks_total'] + $c['overdue'] + $c['seconds'] > 0,
            ];
        });

        if ($this->hideInactive && $this->userId === '') {
            $rows = $rows->filter(fn ($r) => $r['active']);
        }

        $sorted = $rows->sortBy(
            fn ($r) => $this->sortBy === 'name' ? mb_strtolower($r['name']) : $r[$this->sortBy],
            SORT_REGULAR,
            $this->sortDir === 'desc'
        );

        return $sorted->values();
    }

    public function export()
    {
        [$from, $to] = $this->dateRange($this->offset);
        $rows = $this->buildRows($this->statsFor($from, $to), []);
        $label = $this->periodLabel($from, $to);

        return response()->streamDownload(function () use ($rows, $label) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Period', $label]);
            fputcsv($out, ['Member', 'Completed', 'Created', 'Completion %', 'Hours', 'Overdue now', 'Score']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['name'], $r['tasks_completed'], $r['tasks_total'], $r['completion_rate'], $r['hours_logged'], $r['overdue'], $r['score']]);
            }
            fclose($out);
        }, 'productivity-'.$from->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        [$from, $to] = $this->dateRange($this->offset);
        [$prevFrom, $prevTo] = $this->dateRange($this->offset - 1);

        $current = $this->statsFor($from, $to);
        $previous = $this->statsFor($prevFrom, $prevTo);

        $userStats = $this->buildRows($current, $previous);

        $prevTotals = $this->userId !== ''
            ? collect([$previous[(int) $this->userId] ?? ['tasks_completed' => 0, 'seconds' => 0]])
            : collect($previous);

        return view('livewire.reports.productivity-report', [
            'userStats' => $userStats,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'totalTasksDone' => $userStats->sum('tasks_completed'),
            'totalHours' => round($userStats->sum('hours_logged'), 1),
            'totalOverdue' => $userStats->sum('overdue'),
            'prevDone' => $prevTotals->sum('tasks_completed'),
            'prevHours' => round($prevTotals->sum('seconds') / 3600, 1),
            'label' => $this->periodLabel($from, $to),
            'isCurrent' => $this->offset === 0,
            'hiddenCount' => $this->hideInactive && $this->userId === ''
                ? User::count() - $userStats->count()
                : 0,
            'maxScore' => max(1, (int) $userStats->max('score')),
        ]);
    }
}
