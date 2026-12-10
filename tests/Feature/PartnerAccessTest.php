<?php

namespace Tests\Feature;

use App\Livewire\Partners\Cabinet;
use App\Livewire\Partners\Index as PartnersIndex;
use App\Livewire\Partners\Mapping;
use App\Models\Accrual;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.partners' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function line(User $user, string $amount): Accrual
    {
        return Accrual::create([
            'user_id' => $user->id, 'kind' => 'adjustment', 'period' => now()->startOfMonth(),
            'amount' => $amount, 'currency' => 'EUR', 'status' => 'accrued', 'note' => 'x',
        ]);
    }

    public function test_partner_is_kept_in_the_cabinet(): void
    {
        $partner = User::factory()->create()->assignRole('partner');

        $this->actingAs($partner)->get(route('dashboard'))->assertRedirect(route('partner.dashboard'));
        $this->actingAs($partner)->get(route('projects.index'))->assertRedirect(route('partner.dashboard'));
        $this->actingAs($partner)->get(route('partner.dashboard'))->assertOk();
        $this->actingAs($partner)->get(route('partners.index'))->assertRedirect(route('partner.dashboard'));
    }

    public function test_staff_cannot_open_admin_partners_pages(): void
    {
        $manager = User::factory()->create()->assignRole('manager');

        $this->actingAs($manager)->get(route('partners.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('partners.mapping'))->assertForbidden();
        $this->actingAs($manager)->get(route('partner.dashboard'))->assertOk();
    }

    public function test_cabinet_shows_only_own_lines(): void
    {
        $a = User::factory()->create()->assignRole('partner');
        $b = User::factory()->create()->assignRole('partner');
        $this->line($a, '111.11');
        $this->line($b, '222.22');

        Livewire::actingAs($a)->test(Cabinet::class)->assertSee('111.11')->assertDontSee('222.22');
    }

    public function test_admin_sees_everything_and_can_mark_paid(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $a = User::factory()->create()->assignRole('partner');
        $line = $this->line($a, '300.00');

        Livewire::actingAs($admin)->test(PartnersIndex::class)->assertSee('300.00')->call('setStatus', $line->id, 'paid');

        $this->assertSame('paid', $line->fresh()->status);
    }

    public function test_non_admin_cannot_call_admin_actions(): void
    {
        $manager = User::factory()->create()->assignRole('manager');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        Livewire::actingAs($manager)->test(PartnersIndex::class);
    }

    public function test_mapping_creates_partner_and_links_companies(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $p1 = Project::factory()->create(['ubo' => 'Mila']);
        $p2 = Project::factory()->create(['ubo' => ' mila ']);

        Livewire::actingAs($admin)->test(Mapping::class)
            ->set('newName.'.md5('mila'), 'Mila K')->set('newEmail.'.md5('mila'), 'mila@example.com')
            ->call('createPartner', md5('mila'))
            ->assertSet('created.email', 'mila@example.com');

        $mila = User::where('email', 'mila@example.com')->firstOrFail();
        $this->assertTrue($mila->hasRole('partner'));
        $this->assertSame($mila->id, $p1->fresh()->curator_user_id);
        $this->assertSame($mila->id, $p2->fresh()->curator_user_id);
        $this->assertSame('Mila', $p1->fresh()->ubo);
    }
}
