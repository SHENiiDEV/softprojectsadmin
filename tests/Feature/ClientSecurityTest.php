<?php

namespace Tests\Feature;

use App\Livewire\ClientPortal;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class ClientSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->client = Client::create(['name' => 'Acme']);
    }

    private function freshClientLogin(): User
    {
        $user = User::factory()->create(['password' => 'Given-Password-1']);
        $user->assignRole('client');
        $user->forceFill(['client_id' => $this->client->id, 'must_change_password' => true])->save();

        return $user;
    }

    public function test_new_client_is_sent_to_the_security_setup_and_cannot_reach_anything_else(): void
    {
        $user = $this->freshClientLogin();

        $this->actingAs($user)->get(route('client.dashboard'))->assertRedirect(route('client.security'));
        $this->actingAs($user)->get(route('client.portal'))->assertRedirect(route('client.security'));
        $this->actingAs($user)->get(route('client.security'))->assertOk()->assertSee('New password');
    }

    public function test_password_must_be_strong_and_then_authenticator_is_bound(): void
    {
        $user = $this->freshClientLogin();
        $google = app(Google2FA::class);

        $this->actingAs($user)->post(route('client.security.password'), [
            'current_password' => 'Given-Password-1', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->post(route('client.security.password'), [
            'current_password' => 'Given-Password-1', 'password' => 'My-Own-Strong-Pass-9', 'password_confirmation' => 'My-Own-Strong-Pass-9',
        ])->assertRedirect(route('client.security'));
        $this->assertFalse($user->fresh()->must_change_password);

        // authenticator: the page creates a secret, a wrong code is refused, the right one binds it
        $this->actingAs($user)->get(route('client.security'))->assertOk()->assertSee('Authenticator app');
        $secret = session('pending_two_factor_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($user)->post(route('client.security.two-factor'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->actingAs($user)->post(route('client.security.two-factor'), ['code' => $google->getCurrentOtp($secret)])
            ->assertRedirect(route('client.dashboard'));
        $this->assertTrue($user->fresh()->hasTwoFactor());
    }

    public function test_every_new_session_needs_the_six_digit_code(): void
    {
        $user = $this->portalUser($this->client);
        $google = app(Google2FA::class);

        $this->actingAs($user)->get(route('client.dashboard'))->assertRedirect(route('client.two-factor'));
        $this->actingAs($user)->post(route('client.two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');

        $this->actingAs($user)->post(route('client.two-factor.verify'), ['code' => $google->getCurrentOtp('JBSWY3DPEHPK3PXP')])
            ->assertRedirect();

        $this->actingAs($user)->withSession(['two_factor_user' => $user->id])->get(route('client.dashboard'))->assertOk();
    }

    public function test_code_passed_by_another_user_in_the_session_does_not_count(): void
    {
        $user = $this->portalUser($this->client);

        $this->actingAs($user)->withSession(['two_factor_user' => $user->id + 100])->get(route('client.dashboard'))
            ->assertRedirect(route('client.two-factor'));
    }

    public function test_admin_resets_the_authenticator_of_a_client(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $user = $this->portalUser($this->client);

        Livewire::actingAs($admin)->test(\App\Livewire\Users\Index::class)->call('resetTwoFactor', $user->id);

        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_admin_cannot_open_the_client_portal(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($admin)->test(ClientPortal::class)->assertForbidden();
    }
}
