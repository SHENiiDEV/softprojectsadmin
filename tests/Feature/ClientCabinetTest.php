<?php

namespace Tests\Feature;

use App\Livewire\Clients\Cabinet;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientCabinetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function clientUser(Client $client): User
    {
        $user = User::factory()->create()->assignRole('client');
        $user->forceFill(['client_id' => $client->id])->save();

        return $user;
    }

    public function test_client_sees_only_own_companies_and_price(): void
    {
        $mine = Client::create(['name' => 'Mine Ltd', 'partner_model' => 'fixed']);
        $other = Client::create(['name' => 'Other Ltd', 'partner_model' => 'fixed']);
        Project::factory()->create(['name' => 'Own Co', 'client_id' => $mine->id, 'company_country' => 'LT', 'director_country' => 'LV']);
        Project::factory()->create(['name' => 'Foreign Co', 'client_id' => $other->id, 'company_country' => 'LT', 'director_country' => 'LV']);

        Livewire::actingAs($this->clientUser($mine))->test(Cabinet::class)
            ->assertSee('Own Co')->assertSee('€800.00')->assertDontSee('Foreign Co');
    }

    public function test_client_is_kept_in_the_billing_cabinet(): void
    {
        $user = $this->clientUser(Client::create(['name' => 'Mine Ltd']));

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
        $this->actingAs($user)->get(route('projects.index'))->assertRedirect(route('client.dashboard'));
        $this->actingAs($user)->get(route('partner.dashboard'))->assertRedirect(route('client.dashboard'));
        $this->actingAs($user)->get(route('client.dashboard'))->assertOk();
    }

    public function test_login_without_a_client_is_forbidden(): void
    {
        $user = User::factory()->create()->assignRole('client');

        Livewire::actingAs($user)->test(Cabinet::class)->assertForbidden();
    }
}
