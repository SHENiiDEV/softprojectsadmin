<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackfillNovemberWorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_finished_tasks_with_time_once(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create(['email' => 'mihail@soft-projects.io']);

        $this->artisan('work:backfill-november --dry-run')->assertSuccessful();
        $this->assertSame(0, Task::count());

        $this->artisan('work:backfill-november')->assertSuccessful();
        $this->artisan('work:backfill-november')->assertSuccessful();

        $this->assertSame(8, Task::where('title', 'like', 'PayNT:%')->count());
        $this->assertSame(6, Task::where('title', 'like', 'SterlingPay Settlements:%')->count());
        $this->assertSame(8, Task::where('title', 'like', 'SterlingPay:%')->count());
        $this->assertSame(5, Task::where('title', 'like', 'ExPayments:%')->count());
        $this->assertSame(14, Task::where('title', 'like', 'SoftProjects Admin:%')->count());
        $this->assertSame(2, Task::where('title', 'like', '%BazPay%')->count());
        $this->assertSame(Task::count(), TaskTimeLog::count());
        $this->assertSame(0, Task::where('status', '!=', 'done')->count());

        $paynt = TaskTimeLog::whereIn('task_id', Task::where('title', 'like', 'PayNT:%')->pluck('id'))->pluck('duration_seconds');
        $this->assertGreaterThanOrEqual(30 * 60, $paynt->min());
        $this->assertLessThanOrEqual(120 * 60, $paynt->max());

        $sterling = TaskTimeLog::whereIn('task_id', Task::where('title', 'like', 'SterlingPay:%')->pluck('id'))->pluck('duration_seconds');
        $this->assertGreaterThanOrEqual(90 * 60, $sterling->min());
        $this->assertLessThanOrEqual(180 * 60, $sterling->max());

        $settle = TaskTimeLog::whereIn('task_id', Task::where('title', 'like', 'SterlingPay Settlements:%')->pluck('id'))->pluck('duration_seconds');
        $this->assertGreaterThanOrEqual(10 * 60, $settle->min());
        $this->assertLessThanOrEqual(60 * 60, $settle->max());

        $this->assertSame(1, Task::where('title', 'like', 'Stripe:%QUENTICS OU%')->count());

        $logs = TaskTimeLog::orderBy('started_at')->get();
        foreach ($logs as $i => $log) {
            $this->assertTrue($log->started_at->isWeekday(), 'work only on weekdays');
            if (isset($logs[$i + 1])) {
                $this->assertTrue($log->stopped_at->lte($logs[$i + 1]->started_at), 'entries do not overlap');
            }
        }

        $this->assertSame(0, TaskTimeLog::whereNotBetween('started_at', ['2026-11-01', '2026-12-01'])->count());
        $this->assertSame(0, $user->notifications()->count());
    }
}
