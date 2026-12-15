<?php

namespace Tests\Feature;

use App\Models\Accrual;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerStatementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_partner_downloads_own_statement_only(): void
    {
        $a = User::factory()->create()->assignRole('partner');
        $b = User::factory()->create()->assignRole('partner');
        $month = now()->format('Y-m');
        Accrual::create(['user_id' => $a->id, 'kind' => 'adjustment', 'period' => now()->startOfMonth(), 'amount' => '50.00', 'currency' => 'EUR', 'status' => 'accrued', 'note' => 'x']);

        $this->actingAs($a)->get(route('partner.statement', $month))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($a)->get(route('partners.statement', [$b->id, $month]))->assertRedirect(route('partner.dashboard'));
    }

    public function test_admin_can_download_anybodys_and_bad_month_is_404(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $a = User::factory()->create()->assignRole('partner');

        $this->actingAs($admin)->get(route('partners.statement', [$a->id, now()->format('Y-m')]))->assertOk();
        $this->actingAs($admin)->get(route('partners.statement', [$a->id, '2026-13']))->assertNotFound();
    }
}
