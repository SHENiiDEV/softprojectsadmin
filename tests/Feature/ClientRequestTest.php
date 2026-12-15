<?php

namespace Tests\Feature;

use App\Livewire\Clients\Index as ClientsIndex;
use App\Livewire\Clients\Requests;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_orders_a_company_with_director_and_gets_a_quote(): void
    {
        $client = Client::create(['name' => 'Acme']);

        Livewire::actingAs($this->portalUser($client))->test(Requests::class)
            ->set('type', 'company')->set('country', 'EE')->set('director_country', 'LV')
            ->call('submit')->assertHasNoErrors();

        $r = ClientRequest::firstOrFail();
        $this->assertSame($client->id, $r->client_id);
        $this->assertEquals(800, (float) $r->quoted_amount); // 300 + 500, EUR
        $this->assertSame('EUR', $r->quoted_currency);

        $task = \App\Models\Task::findOrFail($r->task_id);
        $this->assertSame('email_inbox', $task->status);
        $this->assertSame('client_request', $task->type);
    }

    public function test_director_order_ignores_a_stale_director_country(): void
    {
        $client = Client::create(['name' => 'Acme']);

        Livewire::actingAs($this->portalUser($client))->test(Requests::class)
            ->set('type', 'director')->set('country', 'LV')->set('director_country', 'XX')
            ->call('submit')->assertHasNoErrors();

        $this->assertNull(ClientRequest::firstOrFail()->director_country);
    }

    public function test_mixed_currencies_are_not_summed_and_unknown_country_is_rejected(): void
    {
        $client = Client::create(['name' => 'Acme']);
        $c = Livewire::actingAs($this->portalUser($client))->test(Requests::class);

        $c->set('type', 'company')->set('country', 'GB')->set('director_country', 'LV')->call('submit');
        $this->assertNull(ClientRequest::first()->quoted_amount);

        $c->set('type', 'director')->set('country', 'ZZ')->call('submit')->assertHasErrors('country');
    }

    public function test_admin_creates_a_portal_login_with_a_temporary_password(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $client = Client::create(['name' => 'Acme']);

        $c = Livewire::actingAs($admin)->test(ClientsIndex::class)
            ->call('openLogins', $client->id)
            ->set('loginName', 'Jane')->set('loginEmail', 'jane@acme.test')
            ->call('createLogin')->assertHasNoErrors();

        $user = User::where('email', 'jane@acme.test')->firstOrFail();
        $this->assertTrue($user->hasRole('client'));
        $this->assertSame($client->id, $user->client_id);
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertSame(14, strlen($c->get('issuedPassword')));
    }
}
