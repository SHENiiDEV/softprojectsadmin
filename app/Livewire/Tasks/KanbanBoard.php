<?php

namespace App\Livewire\Tasks;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Comment;
use App\Models\EmailTemplate;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Services\EmailReplyService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class KanbanBoard extends Component
{
    use WithFileUploads;

    // Filters
    public $search = '';

    public $filterProject = '';

    public $filterAssignee = '';

    public $filterPriority = '';

    public $filterType = '';

    // Archive view mode ('0' = Active tasks, '1' = Archived tasks)
    public string $showArchived = '0';

    // Created by me filter
    public bool $filterCreatedOnly = false;

    // Per-column pagination limits for ultra-fast rendering
    public array $perPage = [
        'email_inbox' => 30,
        'todo' => 30,
        'in_progress' => 30,
        'review' => 30,
        'done' => 30,
    ];

    // Modal state
    public $showModal = false;

    public $editingTaskId = null;

    // Form fields
    public $taskTitle = '';

    public $taskDescription = '';

    public $taskProject = ''; // Nullable

    public array $taskAssignees = []; // Nullable array of up to 2 assigned user IDs

    public $taskPriority = 'medium';

    public $taskType = 'general';

    public $taskOnboardingStatus = '';

    public $taskCurrentStatus = '';

    public $taskStatus = 'todo';

    public $taskDueDate = '';

    public $attachments = [];

    public $existingMedia = [];

    // Subtask field
    public string $newSubtaskTitle = '';

    public string $newSubtaskAssignee = '';

    // Comments fields & filtering
    public $newCommentContent = '';

    public $newCommentIsPrivate = false;

    public $replyCommentContent = [];

    public string $commentSortOrder = 'desc'; // 'desc' = Newest first, 'asc' = Oldest first (chronological)

    public bool $hideSystemComments = false; // Hide System / Automated messages

    public function getModalCommentsProperty()
    {
        if (! $this->editingTaskId) {
            return collect();
        }

        $query = Comment::where('task_id', $this->editingTaskId)
            ->whereNull('parent_id')
            ->with(['user', 'client', 'replies', 'replies.user', 'replies.client']);

        if ($this->hideSystemComments) {
            $query->whereNotNull('user_id');
        }

        return $query->orderBy('created_at', $this->commentSortOrder)
            ->orderBy('id', $this->commentSortOrder)
            ->get();
    }

    // Client Email Reply fields
    public string $emailReplyBody = '';

    public string $selectedEmailTemplateId = '';

    public bool $isSendingEmailReply = false;

    protected $queryString = [
        'showArchived' => ['except' => '0'],
    ];

    // Validation rules
    protected function rules()
    {
        return [
            'taskTitle' => 'required|string|max:255',
            'taskDescription' => 'nullable|string',
            'taskProject' => 'nullable|exists:projects,id',
            'taskAssignees' => 'nullable|array|max:2',
            'taskAssignees.*' => ['integer', Rule::in($this->assignableUsers()->pluck('users.id')->all())],
            'taskPriority' => 'required|in:low,medium,high,critical',
            'taskType' => ['required', Rule::in(array_keys(Task::TYPES))],
            'taskOnboardingStatus' => ['nullable', Rule::in(Task::ONBOARDING_STATUSES)],
            'taskCurrentStatus' => 'nullable|string|max:5000',
            'taskStatus' => 'required|in:email_inbox,todo,in_progress,review,done',
            'taskDueDate' => 'nullable|date',
            'attachments.*' => 'nullable|file|max:10240', // 10MB max
        ];
    }

    protected $listeners = ['statusUpdated' => 'updateTaskStatus'];

    public function mount()
    {
        // Set initial filters from query parameters if available
        $this->filterProject = request()->query('project_id', '');
        $queryType = (string) request()->query('type', '');
        $this->filterType = array_key_exists($queryType, Task::TYPES) ? $queryType : '';

        $taskId = request()->query('task_id');
        if ($taskId) {
            $this->openTaskModal($taskId);

            return;
        }

        // Shortcut from the Onboarding Status page: ?new=kyb&project_id=ID opens a prefilled create form
        $newType = (string) request()->query('new', '');
        if ($newType !== '' && array_key_exists($newType, Task::TYPES) && ! auth()->user()->hasRole('curator')) {
            $this->openTaskModal();
            $this->taskType = $newType;
            $this->taskOnboardingStatus = in_array($newType, Task::ONBOARDING_TYPES, true) ? 'Not started' : '';

            $project = $this->taskProject ? Project::find($this->taskProject) : null;
            $this->taskTitle = Task::TYPES[$newType].($project ? ' - '.$project->name : '');
        }
    }

    public function loadMoreStatus(string $status): void
    {
        if (isset($this->perPage[$status])) {
            $this->perPage[$status] += 30;
        }
    }

    public function restoreTask($taskId): void
    {
        $task = Task::findOrFail($taskId);
        $task->unarchive();
        session()->flash('message', "Task \"{$task->title}\" restored from archive.");
    }

    public function archiveTask($taskId): void
    {
        $task = Task::findOrFail($taskId);
        $task->archive();
        session()->flash('message', "Task \"{$task->title}\" moved to archive.");
    }

    public function takeTask(int $taskId): void
    {
        $task = Task::findOrFail($taskId);
        $user = auth()->user();

        $task->assigned_to = $user->id;
        if (in_array($task->status, ['todo', 'email_inbox'])) {
            $task->status = 'in_progress';
        }
        $task->save();

        session()->flash('message', "Task \"{$task->title}\" assigned to you.");
    }

    public function toggleTimer(int $taskId): void
    {
        $user = auth()->user();
        $task = Task::findOrFail($taskId);

        // Check if task is assigned to the current user (primary or secondary)
        if (! $task->isAssignedToUser($user)) {
            session()->flash('error', 'This is not your task! You can only start timers on tasks assigned to you.');

            return;
        }

        $activeTimer = $task->timeLogs()
            ->where('user_id', $user->id)
            ->whereNull('stopped_at')
            ->first();

        if ($activeTimer) {
            $activeTimer->stopped_at = now();
            $durationSeconds = (int) $activeTimer->started_at->diffInSeconds(now(), true);
            $activeTimer->duration_seconds = $durationSeconds;
            $activeTimer->save();

            ActivityLog::create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'project_id' => $task->project_id,
                'action' => 'timer_stopped',
                'description' => "Timer stopped on task '{$task->title}' after ".gmdate('H:i:s', $durationSeconds).' by '.$user->name,
            ]);

            NotificationService::sendTimerAction($task, 'stopped', $durationSeconds, $user);

            session()->flash('message', "Timer stopped for \"{$task->title}\".");
        } else {
            // Stop any active timer by this user first
            TaskTimeLog::where('user_id', $user->id)
                ->whereNull('stopped_at')
                ->get()
                ->each(function ($log) use ($user) {
                    $log->stopped_at = now();
                    $dur = (int) $log->started_at->diffInSeconds(now(), true);
                    $log->duration_seconds = $dur;
                    $log->save();

                    if ($log->task) {
                        ActivityLog::create([
                            'user_id' => $user->id,
                            'task_id' => $log->task->id,
                            'project_id' => $log->task->project_id,
                            'action' => 'timer_stopped',
                            'description' => "Timer auto-stopped on task '{$log->task->title}' by ".$user->name,
                        ]);
                        NotificationService::sendTimerAction($log->task, 'stopped', $dur, $user);
                    }
                });

            $task->timeLogs()->create([
                'user_id' => $user->id,
                'started_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'project_id' => $task->project_id,
                'action' => 'timer_started',
                'description' => "Timer started on task '{$task->title}' by ".$user->name,
            ]);

            NotificationService::sendTimerAction($task, 'started', 0, $user);

            session()->flash('message', "Timer started for \"{$task->title}\".");
        }
    }

    /** Only our own team can hold a task: client and partner logins never appear in the picker. */
    private function assignableUsers()
    {
        return User::role(['admin', 'manager', 'curator', 'worker'])->orderBy('users.name');
    }

    public function render()
    {
        $user = auth()->user();

        // Build base query (only root tasks on main Kanban columns)
        $baseQuery = Task::whereNull('parent_id');

        // Apply Archiving Filter (Active vs Archived)
        if ($this->showArchived === '1') {
            $baseQuery->archived();
        } else {
            $baseQuery->notArchived();
        }

        if ($this->filterCreatedOnly) {
            // Created Tasks view: tasks created by current user assigned to others or unassigned
            $baseQuery->where('creator_id', $user->id)
                ->where(function ($q) use ($user) {
                    $q->whereNull('assigned_to')
                        ->orWhere('assigned_to', '!=', $user->id);
                })
                ->whereDoesntHave('assignees', fn ($aq) => $aq->where('users.id', $user->id));
        } else {
            // Regular Kanban view: role-based visibility (created tasks assigned to others are hidden by default)
            if ($user->hasRole('admin')) {
                // Admin sees all tasks
            } elseif ($user->hasRole('curator')) {
                $baseQuery->where(function ($q) use ($user) {
                    $q->whereNull('assigned_to')
                        ->orWhere('assigned_to', $user->id)
                        ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id))
                        ->orWhereHas('subtasks', fn ($sq) => $sq->assignedToUser($user->id))
                        ->orWhereHas('assignee', fn ($qSub) => $qSub->role(['manager', 'worker']))
                        ->orWhereHas('assignees', fn ($qSub) => $qSub->role(['manager', 'worker']));
                });
            } elseif ($user->hasRole('manager')) {
                $baseQuery->where(function ($q) use ($user) {
                    $q->whereNull('assigned_to')
                        ->orWhere('assigned_to', $user->id)
                        ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id))
                        ->orWhereHas('subtasks', fn ($sq) => $sq->assignedToUser($user->id))
                        ->orWhereHas('assignee', fn ($qSub) => $qSub->role('worker'))
                        ->orWhereHas('assignees', fn ($qSub) => $qSub->role('worker'));
                });
            } elseif ($user->hasRole('worker')) {
                $baseQuery->where(function ($q) use ($user) {
                    $q->whereNull('assigned_to')
                        ->orWhere('assigned_to', $user->id)
                        ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id))
                        ->orWhereHas('subtasks', fn ($sq) => $sq->assignedToUser($user->id));
                });
            }
        }

        // Apply search & dropdown filters
        if (! empty($this->search)) {
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('title', $like, '%'.$this->search.'%')
                    ->orWhere('description', $like, '%'.$this->search.'%');
            });
        }

        if (! empty($this->filterProject)) {
            if ($this->filterProject === 'global') {
                $baseQuery->whereNull('project_id');
            } else {
                $baseQuery->where('project_id', $this->filterProject);
            }
        }

        if (! empty($this->filterAssignee)) {
            $assigneeId = (int) $this->filterAssignee;
            $baseQuery->where(function ($q) use ($assigneeId) {
                $q->where('assigned_to', $assigneeId)
                    ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $assigneeId))
                    ->orWhereHas('subtasks', fn ($sq) => $sq->assignedToUser($assigneeId));
            });
        }

        if (! empty($this->filterPriority)) {
            $baseQuery->where('priority', $this->filterPriority);
        }

        if (! empty($this->filterType) && array_key_exists($this->filterType, Task::TYPES)) {
            $baseQuery->where('type', $this->filterType);
        }

        // 1. Calculate total counts for column headers
        $statusCounts = [
            'email_inbox' => (clone $baseQuery)->where('status', 'email_inbox')->count(),
            'todo' => (clone $baseQuery)->where('status', 'todo')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'review' => (clone $baseQuery)->where('status', 'review')->count(),
            'done' => (clone $baseQuery)->where('status', 'done')->count(),
        ];

        // Total count of archived tasks and created tasks for header button badges
        $archivedCount = Task::archived()->count();
        $createdCount = Task::whereNull('parent_id')
            ->notArchived()
            ->where('creator_id', $user->id)
            ->where(function ($q) use ($user) {
                $q->whereNull('assigned_to')
                    ->orWhere('assigned_to', '!=', $user->id);
            })
            ->whereDoesntHave('assignees', fn ($aq) => $aq->where('users.id', $user->id))
            ->count();

        // 2. Fetch tasks per column with column-specific limits & optimized selects
        $statuses = ['email_inbox', 'todo', 'in_progress', 'review', 'done'];
        $tasks = [];

        foreach ($statuses as $status) {
            $limit = $this->perPage[$status] ?? 30;
            $tasks[$status] = (clone $baseQuery)
                ->where('status', $status)
                ->select('id', 'title', 'description', 'status', 'priority', 'due_date', 'assigned_to', 'project_id', 'created_at', 'updated_at', 'archived_at')
                ->with(['project:id,name,client_id', 'assignee:id,name,color', 'assignees:id,name,color', 'subtasks:id,parent_id,title,status,assigned_to'])
                ->orderBy('order', 'asc')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        }

        return view('livewire.tasks.kanban-board', [
            'tasks' => $tasks,
            'statusCounts' => $statusCounts,
            'archivedCount' => $archivedCount,
            'createdCount' => $createdCount,
            'projects' => Project::select('id', 'name', 'client_id')->with('client:id,name')->orderBy('name')->get(),
            'users' => $this->assignableUsers()->get(['users.id', 'users.name', 'users.color']),
            'clients' => Client::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update task status (triggered via Drag & Drop or manual dropdown)
     */
    public function updateTaskStatus($taskId, $newStatus)
    {
        $task = Task::findOrFail($taskId);
        $user = auth()->user();

        // Authorization checks
        if ($user->hasRole('curator')) {
            session()->flash('error', 'Curators are not allowed to change task status.');

            return;
        }

        if ($user->hasRole('worker') && ! $task->isAssignedToUser($user)) {
            session()->flash('error', 'Workers are only allowed to modify their own tasks.');

            return;
        }

        if (! in_array($newStatus, ['todo', 'in_progress', 'review', 'done'])) {
            return;
        }

        $task->status = $newStatus;
        $task->save();

        session()->flash('message', "Task status of \"{$task->title}\" successfully updated.");
    }

    /**
     * Close Modal
     */
    public function closeModal()
    {
        $this->showModal = false;
        $this->editingTaskId = null;
    }

    /**
     * Open Modal for Create or Edit
     */
    public function openTaskModal($taskId = null)
    {
        $this->resetValidation();
        $this->attachments = [];
        $this->emailReplyBody = '';
        $this->commentSortOrder = 'desc';

        if ($taskId) {
            $task = Task::with(['media', 'assignees'])->findOrFail($taskId);
            $this->editingTaskId = $task->id;
            $this->taskTitle = $task->title;
            $this->taskDescription = $task->description;
            $this->taskProject = $task->project_id;
            $this->taskAssignees = $task->assignees->pluck('id')->map(fn ($id) => (string) $id)->toArray();
            if (empty($this->taskAssignees) && $task->assigned_to) {
                $this->taskAssignees = [(string) $task->assigned_to];
            }
            $this->taskPriority = $task->priority;
            $this->taskType = $task->type ?: 'general';
            $this->taskOnboardingStatus = $task->onboarding_status ?? '';
            $this->taskCurrentStatus = $task->current_status ?? '';
            $this->taskStatus = $task->status;
            $this->taskDueDate = $task->due_date ? $task->due_date->format('Y-m-d') : '';
            $this->existingMedia = $task->getMedia('attachments');
        } else {
            $this->editingTaskId = null;
            $this->taskTitle = '';
            $this->taskDescription = '';
            $this->taskProject = $this->filterProject !== 'global' ? $this->filterProject : '';
            $this->taskAssignees = [];
            $this->taskPriority = 'medium';
            $this->taskType = 'general';
            $this->taskOnboardingStatus = '';
            $this->taskCurrentStatus = '';
            $this->taskStatus = 'todo';
            $this->taskDueDate = '';
            $this->existingMedia = [];
        }

        $this->showModal = true;
    }

    public function saveTask()
    {
        if (auth()->user()->hasRole('curator')) {
            session()->flash('error', 'Curators are not allowed to create or edit tasks.');

            return;
        }

        $this->validate();

        $assigneeIds = array_values(array_filter(array_unique(array_map('intval', (array) $this->taskAssignees))));
        $primaryAssignee = $assigneeIds[0] ?? null;

        // Onboarding fields only make sense for Onboarding / KYB tasks; everything else keeps them empty.
        $isOnboarding = in_array($this->taskType, Task::ONBOARDING_TYPES, true);
        $onboardingStatus = $isOnboarding ? ($this->taskOnboardingStatus ?: 'Not started') : null;
        $currentStatus = $isOnboarding ? (trim((string) $this->taskCurrentStatus) ?: null) : null;

        if ($this->editingTaskId) {
            $task = Task::findOrFail($this->editingTaskId);
            $task->update([
                'title' => $this->taskTitle,
                'description' => $this->taskDescription,
                'project_id' => $this->taskProject ?: null,
                'assigned_to' => $primaryAssignee,
                'priority' => $this->taskPriority,
                'type' => $this->taskType,
                'onboarding_status' => $onboardingStatus,
                'current_status' => $currentStatus,
                'status' => $this->taskStatus,
                'due_date' => $this->taskDueDate ?: null,
            ]);
            $task->assignees()->sync($assigneeIds);

            session()->flash('message', 'Task updated successfully.');
        } else {
            $task = Task::create([
                'title' => $this->taskTitle,
                'description' => $this->taskDescription,
                'project_id' => $this->taskProject ?: null,
                'assigned_to' => $primaryAssignee,
                'creator_id' => auth()->id(),
                'priority' => $this->taskPriority,
                'type' => $this->taskType,
                'onboarding_status' => $onboardingStatus,
                'current_status' => $currentStatus,
                'status' => $this->taskStatus,
                'due_date' => $this->taskDueDate ?: null,
            ]);
            $task->assignees()->sync($assigneeIds);

            session()->flash('message', 'Task created successfully.');
        }

        // Attachments
        if (! empty($this->attachments)) {
            foreach ($this->attachments as $file) {
                $task->addMedia($file->getRealPath())
                    ->usingFileName($file->getClientOriginalName())
                    ->toMediaCollection('attachments');
            }
        }

        $this->showModal = false;
    }

    public function deleteTask($taskId)
    {
        $task = Task::findOrFail($taskId);

        if (! auth()->user()->hasAnyRole(['admin', 'manager'])) {
            session()->flash('error', 'You do not have permission to delete tasks.');

            return;
        }

        $task->delete();
        $this->showModal = false;
        session()->flash('message', 'Task deleted successfully.');
    }

    public function deleteMedia($mediaId)
    {
        $media = Media::findOrFail($mediaId);
        $media->delete();

        if ($this->editingTaskId) {
            $task = Task::with('media')->findOrFail($this->editingTaskId);
            $this->existingMedia = $task->getMedia('attachments');
        }

        session()->flash('message', 'Attachment deleted successfully.');
    }

    public function deleteAttachment($mediaId): void
    {
        $this->deleteMedia($mediaId);
    }

    public function addComment()
    {
        $this->validate(['newCommentContent' => 'required|string']);

        if (! $this->editingTaskId) {
            return;
        }

        $comment = Comment::create([
            'task_id' => $this->editingTaskId,
            'user_id' => auth()->id(),
            'content' => $this->newCommentContent,
            'is_private' => $this->newCommentIsPrivate,
        ]);

        NotificationService::sendNewCommentNotification($comment);

        $this->newCommentContent = '';
        $this->newCommentIsPrivate = false;
        session()->flash('message', 'Comment added.');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = Comment::findOrFail($commentId);

        $user = auth()->user();
        $isAuthor = $user && $comment->user_id === $user->id;
        $isAdminOrManager = $user && $user->hasAnyRole(['admin', 'manager']);

        if (! $isAuthor && ! $isAdminOrManager) {
            session()->flash('error', 'You do not have permission to delete this comment.');

            return;
        }

        $comment->delete();
        session()->flash('message', 'Comment deleted successfully.');
    }

    public function addReply(int $commentId): void
    {
        $content = trim($this->replyCommentContent[$commentId] ?? '');
        if (empty($content) || ! $this->editingTaskId) {
            return;
        }

        $comment = Comment::create([
            'task_id' => $this->editingTaskId,
            'user_id' => auth()->id(),
            'parent_id' => $commentId,
            'content' => $content,
        ]);

        NotificationService::sendNewCommentNotification($comment);

        $this->replyCommentContent[$commentId] = '';
        session()->flash('message', 'Reply added.');
    }

    public function sendClientEmailReply(EmailReplyService $replyService): void
    {
        $this->validate([
            'emailReplyBody' => 'required|string|min:2',
        ], [
            'emailReplyBody.required' => 'Please enter a reply message for the client.',
        ]);

        if (! $this->editingTaskId) {
            $this->addError('emailReplyBody', 'No task selected.');

            return;
        }

        $task = Task::with('supportTicket')->find($this->editingTaskId);

        if (! $task || ! $task->supportTicket) {
            $this->addError('emailReplyBody', 'This task is not linked to an email support ticket.');

            return;
        }

        $this->isSendingEmailReply = true;
        $ticket = $task->supportTicket;

        try {
            $result = $replyService->sendReply($ticket, $this->emailReplyBody);

            // Log clean comment on task
            Comment::create([
                'task_id' => $task->id,
                'user_id' => auth()->id(),
                'content' => "✉️ **Outgoing Reply Sent to {$ticket->customer_email}** via {$result['sent_via']}:\n\n".$this->emailReplyBody,
            ]);

            $this->emailReplyBody = '';

            session()->flash('message', "Email reply successfully sent to {$ticket->customer_email} via {$result['sent_via']}!");
        } catch (\Throwable $e) {
            Log::error('Failed to send client email reply from CRM task modal: '.$e->getMessage());
            $this->addError('emailReplyBody', 'Failed sending email: '.$e->getMessage());
        } finally {
            $this->isSendingEmailReply = false;
        }
    }

    public function applyEmailTemplate(): void
    {
        if (empty($this->selectedEmailTemplateId)) {
            return;
        }

        $template = EmailTemplate::find($this->selectedEmailTemplateId);
        if (! $template) {
            return;
        }

        if (! $this->editingTaskId) {
            return;
        }

        $task = Task::with(['supportTicket', 'project', 'project.websites'])->find($this->editingTaskId);
        $ticket = $task?->supportTicket;

        $clientName = $ticket?->customer_name ?: 'Customer';
        $clientEmail = $ticket?->customer_email ?: '';
        $companyName = $task?->project?->name ?: 'Support Team';
        $websiteUrl = $task?->project?->websites?->first()?->url ?: '';
        $ticketNumber = $ticket?->id ? "TICK-{$ticket->id}" : ($task?->id ? "TASK-{$task->id}" : '');
        $agentName = auth()->user()?->name ?: 'Support Team';

        $renderedText = $template->renderBody([
            'client_name' => $clientName,
            'client_email' => $clientEmail,
            'company_name' => $companyName,
            'website_url' => $websiteUrl,
            'ticket_number' => $ticketNumber,
            'agent_name' => $agentName,
        ]);

        $this->emailReplyBody = $renderedText;
    }

    public function createSubtask(): void
    {
        if (! $this->editingTaskId || empty(trim($this->newSubtaskTitle))) {
            return;
        }

        $parent = Task::findOrFail($this->editingTaskId);
        $assigneeId = ! empty($this->newSubtaskAssignee) ? (int) $this->newSubtaskAssignee : null;

        $subtask = Task::create([
            'title' => trim($this->newSubtaskTitle),
            'parent_id' => $parent->id,
            'project_id' => $parent->project_id,
            'creator_id' => auth()->id(),
            'assigned_to' => $assigneeId,
            'status' => 'todo',
            'priority' => $parent->priority,
        ]);

        if ($assigneeId) {
            $subtask->syncAssignees([$assigneeId]);
            $assignedUser = User::find($assigneeId);
            if ($assignedUser && $assignedUser->id !== auth()->id()) {
                NotificationService::sendTaskAssigned($subtask, $assignedUser, auth()->user(), false);
            }
        }

        $this->newSubtaskTitle = '';
        $this->newSubtaskAssignee = '';
        session()->flash('message', 'Subtask added and assigned.');
    }

    public function toggleSubtaskStatus(int $subtaskId): void
    {
        $subtask = Task::findOrFail($subtaskId);
        $newStatus = $subtask->status === 'done' ? 'todo' : 'done';
        $subtask->update(['status' => $newStatus]);
        session()->flash('message', 'Subtask status updated.');
    }

    public function deleteSubtask(int $subtaskId): void
    {
        $subtask = Task::findOrFail($subtaskId);
        $subtask->delete();
        session()->flash('message', 'Subtask deleted.');
    }
}
