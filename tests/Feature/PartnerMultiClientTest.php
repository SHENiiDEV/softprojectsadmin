<?php

namespace Tests\Feature;

use App\Livewire\Projects\Edit;
use App\Models\Accrual;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\Partners\AccrualCalculator;
use App\Services\Partners\ClientPricing;
use App\Services\Partners\PartnerModel;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerMultiClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_main_client_always_gets_a_link_and_terms_are_per_client(): void
    {
        $a = Client::create(['name' => 'A']);
        $b = Client::create(['name' => 'B']);
        $project = Project::factory()->create(['client_id' => $a->id]);
        $project->clients()->attach($b->id, ['partner_model' => 'percent', 'percent_rate' => 0.4]);
        $project->clients()->updateExistingPivot($a->id, ['partner_model' => 'fixed']);
        $project = $project->fresh(['clients', 'client']);

        $this->assertSame('fixed', PartnerModel::forLink($project, $a));
        $this->assertSame('percent', PartnerModel::forLink($project, $b));
        $this->assertSame(0.4, PartnerModel::percentRate($project, $b));
        $this->assertSame('fixed', PartnerModel::forCompany($project));
    }

    public function test_client_own_website_is_never_charged_or_paid(): void
    {
        $client = Client::create(['name' => 'A', 'partner_model' => 'fixed']);
        $project = Project::factory()->create(['client_id' => $client->id, 'company_country' => 'LT', 'director_country' => 'LV']);
        $worker = User::factory()->create()->assignRole('worker');
        $project->websites()->create(['name' => 'ours', 'url' => 'https://o.test', 'status' => 'Live', 'responsible_user_id' => $worker->id, 'delivered_at' => now()->subMonths(2)]);
        $project->websites()->create(['name' => 'theirs', 'url' => 'https://t.test', 'status' => 'Live', 'kind' => 'client', 'responsible_user_id' => $worker->id, 'delivered_at' => now()->subMonths(2)]);

        $price = app(ClientPricing::class)->forProject($project->fresh(), onlyFixed: true);
        $this->assertSame(['EUR' => 1100.0], $price['totals']); // 300 + 500 + one site

        app(AccrualCalculator::class)->run(now());
        $this->assertSame(1, Accrual::where('kind', 'website_monthly')->count());
        $this->assertSame(1, Accrual::where('kind', 'website_one_time')->count());
    }

    public function test_admin_manages_client_links_and_percent_rate_in_the_company_form(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $a = Client::create(['name' => 'A']);
        $b = Client::create(['name' => 'B']);
        $project = Project::factory()->create(['client_id' => $a->id]);

        Livewire::actingAs($admin)->test(Edit::class, ['project' => $project])
            ->set('director_name', 'Dir')
            ->set('newLinkClient', $b->id)
            ->set('links.1.partner_model', 'percent')
            ->set('links.1.percent_rate', '0.4')
            ->call('save');

        $link = $project->fresh()->clients()->where('clients.id', $b->id)->first();
        $this->assertSame('percent', $link->pivot->partner_model);
        $this->assertSame('0.400', (string) $link->pivot->percent_rate);
        $this->assertSame($a->id, $project->fresh()->client_id);
    }
}
