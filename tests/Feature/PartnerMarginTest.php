<?php

namespace Tests\Feature;

use App\Livewire\Partners\Margin;
use App\Models\Accrual;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerMarginTest extends TestCase
{
    use RefreshDatabase;

    public function test_margin_is_revenue_minus_partner_costs_per_company(): void
    {
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create()->assignRole('admin');
        $curator = User::factory()->create()->assignRole('partner');
        $client = Client::create(['name' => 'Acme', 'partner_model' => 'fixed']);
        $project = Project::factory()->create(['client_id' => $client->id, 'company_country' => 'LT', 'director_country' => 'LV']);

        Accrual::create([
            'user_id' => $curator->id, 'kind' => 'curator_monthly', 'project_id' => $project->id,
            'period' => now()->startOfMonth(), 'amount' => '100.00', 'currency' => 'EUR', 'status' => 'accrued',
        ]);

        Livewire::actingAs($admin)->test(Margin::class)
            ->assertSee('€800.00')   // revenue: 300 company + 500 director
            ->assertSee('€100.00')   // cost
            ->assertSee('€700.00');  // margin
    }

    public function test_staff_cannot_open_margin(): void
    {
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
        $manager = User::factory()->create()->assignRole('manager');

        $this->actingAs($manager)->get(route('partners.margin'))->assertForbidden();
    }
}
