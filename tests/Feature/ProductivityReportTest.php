<?php

namespace Tests\Feature;

use App\Livewire\Reports\ProductivityReport;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductivityReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $anna;

    protected User $bob;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Ada Admin'])->assignRole('admin');
        $this->anna = User::factory()->create(['name' => 'Anna Active'])->assignRole('worker');
        $this->bob = User::factory()->create(['name' => 'Bob Idle'])->assignRole('worker');
        $this->project = Project::factory()->create(['manager_id' => $this->admin->id]);
    }

    private function task(array $attrs): Task
    {
        return Task::create($attrs + ['title' => 'T', 'project_id' => $this->project->id, 'creator_id' => $this->admin->id, 'status' => 'todo', 'priority' => 'medium']);
    }

    public function test_rows_count_done_hours_overdue_and_hide_inactive_people(): void
    {
        $done = $this->task(['assigned_to' => $this->anna->id, 'status' => 'done']);
        $shared = $this->task(['status' => 'done']);
        $shared->assignees()->sync([$this->anna->id]);
        $this->task(['assigned_to' => $this->anna->id, 'due_date' => now()->subDays(2)]);
        TaskTimeLog::create(['task_id' => $done->id, 'user_id' => $this->anna->id, 'started_at' => now()->subHours(2), 'stopped_at' => now()->subHour(), 'duration_seconds' => 3600]);

        $component = Livewire::actingAs($this->admin)->test(ProductivityReport::class);
        $rows = $component->viewData('userStats');

        $anna = $rows->firstWhere('name', 'Anna Active');
        $this->assertSame(2, $anna['tasks_completed']);
        $this->assertSame(1, $anna['overdue']);
        $this->assertSame(1.0, $anna['hours_logged']);
        $this->assertSame(2 * 10 + 10 - 5, $anna['score']);
        $this->assertNull($rows->firstWhere('name', 'Bob Idle'), 'people without activity are hidden by default');

        $component->assertSee('1 person with no activity hidden')->set('hideInactive', false);
        $this->assertNotNull($component->viewData('userStats')->firstWhere('name', 'Bob Idle'));
    }

    public function test_navigation_between_periods_and_period_buttons(): void
    {
        $old = $this->task(['assigned_to' => $this->anna->id, 'status' => 'done']);
        $old->forceFill(['created_at' => now()->subWeek(), 'updated_at' => now()->subWeek()])->saveQuietly();

        $c = Livewire::actingAs($this->admin)->test(ProductivityReport::class)
            ->assertSet('offset', 0)
            ->assertSet('period', 'week');
        $this->assertSame(0, $c->viewData('totalTasksDone'));

        $c->call('previous')->assertSet('offset', -1);
        $this->assertSame(1, $c->viewData('totalTasksDone'));

        $c->call('next')->call('next')->assertSet('offset', 0); // never into the future
        $c->call('previous')->call('setPeriod', 'month')->assertSet('offset', 0)->assertSet('period', 'month');
        $c->call('setPeriod', 'bogus')->assertSet('period', 'week');
        $c->call('setPeriod', 'today')->assertSee(Carbon::now()->format('d M Y'));
    }

    public function test_sorting_toggles_and_ignores_unknown_columns(): void
    {
        $this->task(['assigned_to' => $this->anna->id, 'status' => 'done']);
        $this->task(['assigned_to' => $this->bob->id, 'status' => 'done']);
        $this->task(['assigned_to' => $this->bob->id, 'status' => 'done']);

        $c = Livewire::actingAs($this->admin)->test(ProductivityReport::class);
        $this->assertSame('Bob Idle', $c->viewData('userStats')->first()['name']);

        $c->call('sort', 'name')->assertSet('sortDir', 'asc');
        $this->assertSame('Anna Active', $c->viewData('userStats')->first()['name']);
        $c->call('sort', 'name')->assertSet('sortDir', 'desc');
        $this->assertSame('Bob Idle', $c->viewData('userStats')->first()['name']);

        $c->call('sort', 'password')->assertSet('sortBy', 'name');
    }

    public function test_user_filter_shows_that_person_even_when_idle_and_csv_exports(): void
    {
        $c = Livewire::actingAs($this->admin)->test(ProductivityReport::class)->set('userId', (string) $this->bob->id);
        $this->assertCount(1, $c->viewData('userStats'));

        $c->call('export')->assertFileDownloaded();
    }

    public function test_member_panel_shows_details_and_can_be_closed(): void
    {
        $task = $this->task(['assigned_to' => $this->anna->id, 'status' => 'done', 'title' => 'Ship BazPay credentials']);
        $this->task(['assigned_to' => $this->anna->id, 'due_date' => now()->subDays(3), 'title' => 'Late thing']);
        TaskTimeLog::create(['task_id' => $task->id, 'user_id' => $this->anna->id, 'started_at' => now()->subHours(3), 'stopped_at' => now()->subHour(), 'duration_seconds' => 7200]);

        $c = Livewire::actingAs($this->admin)->test(ProductivityReport::class)
            ->assertDontSee('Latest time entries')
            ->call('openDetail', $this->anna->id)
            ->assertSet('detail', (string) $this->anna->id)
            ->assertSee('Latest time entries')
            ->assertSee('Ship BazPay credentials')
            ->assertSee('Late thing')
            ->assertSee('Time by project')
            ->assertSee('2h 00m');

        $member = $c->viewData('member');
        $this->assertSame(1, $member['completed']);
        $this->assertSame(2.0, $member['hours']);
        $this->assertSame(1, $member['overdue_count']);

        foreach (['today', 'week', 'month', 'quarter'] as $period) {
            $c->call('setPeriod', $period)->assertSee('Latest time entries');
        }

        $c->call('closeDetail')->assertSet('detail', '')->assertDontSee('Latest time entries');
        $c->call('openDetail', 999999)->assertSet('detail', '');
    }

    public function test_route_is_protected(): void
    {
        $this->get('/reports/productivity')->assertRedirect(route('login'));
        $this->actingAs($this->bob)->get('/reports/productivity')->assertForbidden();
        $this->actingAs($this->admin)->get('/reports/productivity')->assertOk();
    }
}
