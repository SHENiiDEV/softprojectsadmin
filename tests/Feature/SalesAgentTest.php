<?php

namespace Tests\Feature;

use App\Livewire\Partners\Agents;
use App\Models\Accrual;
use App\Models\AgentDeal;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesAgentTest extends TestCase
{
    use RefreshDatabase;

    public function test_deal_accrues_one_time_by_country_and_monthly_only_when_confirmed(): void
    {
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create()->assignRole('admin');
        $agent = User::factory()->create()->assignRole('partner');

        $c = Livewire::actingAs($admin)->test(Agents::class)
            ->set('agent', (string) $agent->id)->set('company', 'Acme Ltd')->set('country', 'GB')
            ->call('addDeal');

        $deal = AgentDeal::firstOrFail();
        $one = Accrual::where('kind', 'agent_one_time')->firstOrFail();
        $this->assertSame('GBP', $deal->currency);
        $this->assertSame('1500.00', (string) $one->amount);
        $this->assertSame(0, Accrual::where('kind', 'agent_monthly')->count());

        $c->call('confirmMonth', $deal->id)->call('confirmMonth', $deal->id);
        $this->assertSame(1, Accrual::where('kind', 'agent_monthly')->count());
        $this->assertSame('150.00', (string) Accrual::where('kind', 'agent_monthly')->value('amount'));
    }
}
