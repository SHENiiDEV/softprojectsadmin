<?php

namespace Tests;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /**
     * A client login that is fully set up (password changed, authenticator bound).
     * For HTTP requests also pass ->withSession(['two_factor_user' => $user->id]).
     */
    protected function portalUser(Client $client): User
    {
        Role::findOrCreate('client', 'web')->givePermissionTo(Permission::findOrCreate('view_client_billing', 'web'));

        $user = User::factory()->create();
        $user->assignRole('client');
        $user->forceFill([
            'client_id' => $client->id,
            'must_change_password' => false,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }
}
