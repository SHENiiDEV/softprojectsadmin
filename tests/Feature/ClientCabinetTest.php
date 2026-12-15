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

    public function test_site_under_another_client_is_billed_to_that_client_only(): void
    {
        $sterling = Client::create(['name' => 'SterlingPay', 'partner_model' => 'fixed']);
        $ezzy = Client::create(['name' => 'Ezzygate', 'partner_model' => 'fixed']);
        $company = Project::factory()->create(['name' => 'WEBYSOFT', 'client_id' => $sterling->id, 'company_country' => 'LT', 'director_country' => 'LV']);
        $company->clients()->attach($ezzy->id);
        $company->websites()->create(['name' => 'crowdplay', 'url' => 'https://crowdplay.test', 'status' => 'Live']);
        $company->websites()->create(['name' => 'ezzy-shop', 'url' => 'https://ezzy.test', 'status' => 'Live', 'client_id' => $ezzy->id]);

        // SterlingPay: company 300 + director 500 + its own site 300
        Livewire::actingAs($this->clientUser($sterling))->test(Cabinet::class)
            ->assertSee('WEBYSOFT')->assertSee('€1,100.00')->assertSee('crowdplay')->assertDontSee('ezzy-shop');

        // Ezzygate: linked to the company, but only its own site is charged (no company or director fees)
        Livewire::actingAs($this->clientUser($ezzy))->test(Cabinet::class)
            ->assertSee('ezzy-shop')->assertSee('€300.00')->assertDontSee('crowdplay')->assertDontSee('€1,100.00');
    }

    public function test_site_client_decides_the_partner_model_of_the_site(): void
    {
        $fixedClient = Client::create(['name' => 'A', 'partner_model' => 'fixed']);
        $plainClient = Client::create(['name' => 'B']);
        $company = Project::factory()->create(['client_id' => $fixedClient->id]);
        $own = $company->websites()->create(['name' => 'own', 'url' => 'https://own.test', 'status' => 'Live']);
        $other = $company->websites()->create(['name' => 'other', 'url' => 'https://other.test', 'status' => 'Live', 'client_id' => $plainClient->id]);
        $forced = $company->websites()->create(['name' => 'forced', 'url' => 'https://f.test', 'status' => 'Live', 'client_id' => $plainClient->id, 'partner_model' => 'fixed']);

        $this->assertSame('fixed', \App\Services\Partners\PartnerModel::forWebsite($own->load('project.client', 'client')));
        $this->assertNull(\App\Services\Partners\PartnerModel::forWebsite($other->load('project.client', 'client')));
        $this->assertSame('fixed', \App\Services\Partners\PartnerModel::forWebsite($forced->load('project.client', 'client')));
    }
}
