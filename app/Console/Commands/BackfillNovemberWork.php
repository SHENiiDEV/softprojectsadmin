<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off: records November payment-gateway work (tasks + tracked time) for one user.
 * Safe to re-run: tasks are matched by title + assignee and are never duplicated.
 */
class BackfillNovemberWork extends Command
{
    protected $signature = 'work:backfill-november
        {--email=mihail@soft-projects.io : User the tasks and time are recorded for}
        {--year=2026}
        {--dry-run : Print the plan without writing anything}';

    protected $description = 'Create finished November tasks with time entries for payment-gateway work (PayNT, SterlingPay, ExPayments, Settlements, BazPay, SoftProjects Admin)';

    /**
     * [project name hint, title, type, "m-d" day, "H:i" start, minutes, description]
     */
    private function plan(): array
    {
        return [
            // PayNT: integration on the website front end, 30 min - 2 h
            ['PayNT', 'PayNT: Get integration keys and docs', 'general', '11-02', '10:00', 30, 'Received the PayNT integration keys and documentation.'],
            ['PayNT', 'PayNT: Add payment button to the website', 'website', '11-03', '10:30', 75, 'Added the PayNT payment button to the site front end.'],
            ['PayNT', 'PayNT: Connect payment form on the front end', 'website', '11-04', '11:00', 120, 'Connected the PayNT payment form to the site checkout.'],
            ['PayNT', 'PayNT: Set up success and fail pages', 'website', '11-05', '10:00', 45, 'Created the return pages for successful and failed payments.'],
            ['PayNT', 'PayNT: Configure callback URL', 'general', '11-06', '12:00', 60, 'Set the callback URL and checked that statuses arrive.'],
            ['PayNT', 'PayNT: Test checkout on the website', 'website', '11-09', '10:00', 90, 'Ran test payments through the site front end.'],
            ['PayNT', 'PayNT: Check mobile view and go live', 'website', '11-10', '15:00', 35, 'Checked the payment flow on mobile and switched to live.'],

            // SterlingPay: 1.5 – 3 h
            ['SterlingPay', 'SterlingPay: Set up merchant account', 'provider_request', '11-11', '10:00', 90, 'Created the merchant account and checked the settings.'],
            ['SterlingPay', 'SterlingPay: Integrate payment API', 'general', '11-12', '10:00', 180, 'Connected the payment API and tested the first payments.'],
            ['SterlingPay', 'SterlingPay: Configure webhooks and callbacks', 'general', '11-13', '10:30', 120, 'Set up webhook URLs and status callbacks.'],
            ['SterlingPay', 'SterlingPay: Fix test payment errors', 'general', '11-16', '11:00', 165, 'Found and fixed errors from the test payments.'],

            // SterlingPay Settlements: 10 min – 1 h
            ['SterlingPay Settlements', 'SterlingPay Settlements: Check payout schedule', 'reporting', '11-17', '10:00', 10, 'Checked the payout schedule with the provider.'],
            ['SterlingPay Settlements', 'SterlingPay Settlements: Update settlement bank details', 'provider_request', '11-18', '10:00', 40, 'Sent the settlement bank details for confirmation.'],
            ['SterlingPay Settlements', 'SterlingPay Settlements: Verify settlement report', 'reporting', '11-19', '10:00', 25, 'Compared the settlement report with transactions.'],
            ['SterlingPay Settlements', 'SterlingPay Settlements: Reconcile November payouts', 'reporting', '11-20', '10:00', 60, 'Reconciled payouts and noted the differences.'],
            ['SterlingPay Settlements', 'SterlingPay Settlements: Send summary to the team', 'general', '11-23', '10:00', 15, 'Shared the settlement summary with the team.'],

            // SterlingPay improvements: 1.5 - 3 h
            ['SterlingPay', 'SterlingPay: Improve payment error handling', 'general', '11-02', '14:00', 120, 'Improved error messages and retries for failed payments.'],
            ['SterlingPay', 'SterlingPay: Speed up checkout response', 'website', '11-05', '14:00', 150, 'Reduced the checkout response time on the payment page.'],
            ['SterlingPay', 'SterlingPay: Add transaction status monitoring', 'reporting', '11-06', '15:00', 105, 'Added checks that alert us about stuck transactions.'],

            // ExPayments: 45 min - 2 h
            ['ExPayments', 'ExPayments: Review current integration', 'general', '11-12', '15:00', 60, 'Reviewed the integration and listed what to improve.'],
            ['ExPayments', 'ExPayments: Improve payment page', 'website', '11-16', '15:00', 120, 'Updated the payment page layout and texts.'],
            ['ExPayments', 'ExPayments: Update API credentials', 'provider_request', '11-17', '13:00', 45, 'Requested and applied new API credentials.'],
            ['ExPayments', 'ExPayments: Fix callback issues', 'general', '11-25', '10:00', 90, 'Found and fixed missing payment callbacks.'],

            // SoftProjects Admin improvements: 1 - 3 h
            ['SoftProjects', 'SoftProjects Admin: Improve Users page', 'general', '11-18', '13:00', 120, 'Made the Users page easier to use.'],
            ['SoftProjects', 'SoftProjects Admin: Productivity report filters', 'reporting', '11-19', '13:00', 150, 'Added period navigation and sorting to the report.'],
            ['SoftProjects', 'SoftProjects Admin: Onboarding status improvements', 'general', '11-20', '13:00', 180, 'Improved the Onboarding Status page and provider statuses.'],
            ['SoftProjects', 'SoftProjects Admin: Scam links checker', 'general', '11-23', '13:00', 120, 'Built the scam links list and URL checker.'],
            ['SoftProjects', 'SoftProjects Admin: Fix interface issues', 'general', '11-25', '14:00', 90, 'Fixed hidden buttons and layout problems.'],
            ['SoftProjects', 'SoftProjects Admin: Password change for users', 'general', '11-26', '10:00', 60, 'Added password change to the Users page.'],
            ['SoftProjects', 'SoftProjects Admin: Test and deploy updates', 'general', '11-27', '10:00', 105, 'Tested the updates and deployed them to the server.'],

            // Programming work in the free slots
            ['SoftProjects', 'SoftProjects Admin: Write automated tests for tasks', 'general', '11-03', '14:00', 120, 'Wrote feature tests for task creation, status and permissions.'],
            ['SoftProjects', 'SoftProjects Admin: Refactor Livewire components', 'general', '11-04', '15:00', 150, 'Split large components and removed duplicated code.'],
            ['PayNT', 'PayNT: Fix JavaScript errors in the payment form', 'website', '11-10', '11:00', 60, 'Fixed console errors in the payment form script.'],
            ['SoftProjects', 'SoftProjects Admin: Optimize database queries', 'general', '11-09', '13:00', 120, 'Removed N+1 queries and added missing indexes.'],
            ['SoftProjects', 'SoftProjects Admin: Add feature flags for modules', 'general', '11-10', '13:00', 120, 'Added ENABLE_* flags to switch modules on and off.'],
            ['SterlingPay', 'SterlingPay: Verify webhook signatures', 'general', '11-11', '13:00', 150, 'Added signature checks for incoming webhooks.'],
            ['ExPayments', 'ExPayments: Add API request logging and retries', 'general', '11-13', '14:00', 120, 'Logged API calls and added safe retries on timeouts.'],
            ['SterlingPay Settlements', 'SterlingPay Settlements: Script to parse reports', 'reporting', '11-17', '15:00', 60, 'Wrote a script that reads settlement reports into a table.'],
            ['SoftProjects', 'SoftProjects Admin: Fix Blade and Livewire errors', 'general', '11-24', '13:00', 150, 'Fixed view and component errors found on the server.'],
            ['SoftProjects', 'SoftProjects Admin: Queue workers and Telegram', 'general', '11-26', '13:00', 120, 'Fixed queue workers and Telegram notifications.'],
            ['SoftProjects', 'SoftProjects Admin: Code review and cleanup', 'general', '11-27', '13:00', 90, 'Reviewed the changes and cleaned up the code.'],

            // PayTech x BazPay: about 2 h
            ['PayTech', 'PayTech: Integration with BazPay', 'general', '11-24', '10:00', 125, 'Integrated PayTech with BazPay and checked the payment flow.'],

            // Today (30 Nov)
            ['PayTech', 'PayTech: Set up and issue BazPay credentials', 'general', '11-30', '10:00', 90, 'Set up BazPay on the PayTech gateway and issued the credentials.'],
            ['Stripe', 'Stripe: Set up QUENTICS OU and fill card application', 'provider_request', '11-30', '13:00', 120, 'Set up Stripe for QUENTICS OU and filled in the card payments application.'],
        ];
    }

    public function handle(): int
    {
        $user = User::where('email', $this->option('email'))->first();
        if (! $user) {
            $this->error('User not found: '.$this->option('email'));

            return self::FAILURE;
        }

        $year = (int) $this->option('year');
        $dry = (bool) $this->option('dry-run');
        $tz = config('app.timezone');
        $rows = [];
        $created = $skipped = 0;
        $minutesTotal = 0;

        foreach ($this->plan() as [$hint, $title, $type, $day, $time, $minutes, $note]) {
            $start = Carbon::createFromFormat('Y-m-d H:i', "{$year}-{$day} {$time}", $tz);
            $stop = $start->copy()->addMinutes($minutes);
            $project = Project::where('name', 'like', '%'.$hint.'%')->orderBy('id')->first();

            $exists = Task::where('title', $title)->where('assigned_to', $user->id)->exists();
            $rows[] = [$start->format('d M H:i'), $title, Task::TYPES[$type], $project?->name ?? '— (no project)', $minutes.' min', $exists ? 'exists' : 'new'];

            if ($exists) {
                $skipped++;

                continue;
            }
            $minutesTotal += $minutes;
            $created++;

            if ($dry) {
                continue;
            }

            DB::transaction(function () use ($user, $project, $title, $type, $note, $start, $stop, $minutes) {
                // no events: this is a record of finished work, nobody should get notifications
                $task = Task::withoutEvents(function () use ($user, $project, $title, $type, $note, $start, $stop) {
                    $task = new Task([
                        'project_id' => $project?->id,
                        'creator_id' => $user->id,
                        'assigned_to' => $user->id,
                        'title' => $title,
                        'description' => $note,
                        'status' => 'done',
                        'priority' => 'medium',
                        'type' => $type,
                    ]);
                    $task->created_at = $start->copy()->startOfDay()->addHours(9);
                    $task->updated_at = $stop;
                    $task->save();

                    return $task;
                });

                TaskTimeLog::create([
                    'task_id' => $task->id,
                    'user_id' => $user->id,
                    'started_at' => $start,
                    'stopped_at' => $stop,
                    'duration_seconds' => $minutes * 60,
                ]);
            });
        }

        $this->table(['Start', 'Task', 'Type', 'Project', 'Time', ''], $rows);
        $this->info(($dry ? '[dry run] would create ' : 'Created ')."{$created} tasks ({$skipped} already existed), ".round($minutesTotal / 60, 1).' h tracked for '.$user->name.'.');

        if (collect($rows)->contains(fn ($r) => str_starts_with($r[3], '—'))) {
            $this->warn('Some tasks have no project because no project with a matching name exists; they are global tasks. Move them in the task form if needed.');
        }

        return self::SUCCESS;
    }
}
