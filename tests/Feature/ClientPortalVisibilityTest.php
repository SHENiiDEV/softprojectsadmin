<?php

namespace Tests\Feature;

use App\Livewire\ClientPortal;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientPortalVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function makeTask(Project $project, string $title, string $type): Task
    {
        return Task::create(['title' => $title, 'project_id' => $project->id, 'status' => 'in_progress', 'priority' => 'medium', 'type' => $type, 'description' => "Internal {$title}"]);
    }

    public function test_admin_tasks_are_hidden_and_onboarding_is_a_read_only_status_card(): void
    {
        $client = Client::create(['name' => 'Acme']);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $ticket = $this->makeTask($project, 'Client ticket', 'client_request');
        $internal = $this->makeTask($project, 'Internal chore', 'task');
        $onboarding = $this->makeTask($project, 'Onboarding step', 'onboarding');

        $c = Livewire::actingAs($this->portalUser($client))->test(ClientPortal::class)
            ->assertSee('Client ticket')
            ->assertSee('Onboarding step')
            ->assertDontSee('Internal chore');

        $c->call('openTaskModal', $internal->id)->assertSet('viewTaskId', null);

        $c->call('openTaskModal', $onboarding->id)
            ->assertSet('viewTaskId', $onboarding->id)
            ->assertDontSee('Internal Onboarding step')
            ->assertDontSee('Add a comment');

        $c->set('newCommentContent', 'hello')->call('addComment')->assertForbidden();
    }

    public function test_client_cannot_open_a_ticket_of_another_client(): void
    {
        $client = Client::create(['name' => 'Acme']);
        $other = Project::factory()->create(['client_id' => Client::create(['name' => 'Other'])->id]);
        $foreign = $this->makeTask($other, 'Foreign ticket', 'client_request');

        Livewire::actingAs($this->portalUser($client))->test(ClientPortal::class)
            ->call('openTaskModal', $foreign->id)
            ->assertSet('viewTaskId', null);
    }
}
