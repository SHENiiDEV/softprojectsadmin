<?php

namespace Tests\Feature;

use App\Models\Accrual;
use App\Models\Client;
use App\Models\PayoutTerm;
use App\Models\Project;
use App\Models\User;
use App\Models\Website;
use App\Services\Partners\AccrualCalculator;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerAccrualTest extends TestCase
{
    use RefreshDatabase;

    protected User $partner;

    protected Client $client;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->partner = User::factory()->create(['name' => 'Pat Partner'])->assignRole('partner');
        $this->client = Client::create(['name' => 'Acme']);
        $this->project = Project::factory()->create(['client_id' => $this->client->id, 'manager_id' => User::factory()]);
    }

    private function site(array $attrs = []): Website
    {
        return $this->project->websites()->create($attrs + [
            'name' => 'Shop',
            'url' => 'https://shop.example',
            'status' => 'Live',
            'responsible_user_id' => $this->partner->id,
            'delivered_at' => '2026-10-10',
            'partner_model' => 'fixed',
        ]);
    }

    private function run(string $month): array
    {
        return app(AccrualCalculator::class)->run(Carbon::createFromFormat('!Y-m', $month));
    }

    public function test_fixed_model_pays_300_once_and_50_a_month_after_delivery_for_a_subscription(): void
    {
        $this->site(); // delivered 10 Oct, subscription by default

        $this->assertSame(1, $this->run('2026-10')['website_one_time']);
        $this->assertSame(0, $this->run('2026-10')['website_monthly'], 'subscription: nothing in the delivery month');
        $this->assertSame(1, $this->run('2026-11')['website_monthly'], 'the month after delivery');
        $this->assertSame(1, $this->run('2026-12')['website_monthly']);

        $this->assertSame(0, $this->run('2026-11')['website_one_time'], 'one-time is paid once');

        $this->assertEquals(300.00, Accrual::where('kind', 'website_one_time')->sum('amount'));
        $this->assertEquals(100.00, Accrual::where('kind', 'website_monthly')->sum('amount'));
        $this->assertSame('2026-10-01', Accrual::where('kind', 'website_one_time')->first()->period->toDateString());
    }

    public function test_project_sale_starts_the_monthly_fee_in_the_delivery_month(): void
    {
        $this->site(['billing_mode' => 'project_sale']);

        $result = $this->run('2026-10');

        $this->assertSame(1, $result['website_one_time']);
        $this->assertSame(1, $result['website_monthly']);
    }

    public function test_running_twice_creates_nothing_new_and_a_cancelled_line_stays_cancelled(): void
    {
        $this->site();

        $this->run('2026-11');
        $count = Accrual::count();
        $this->run('2026-11');
        $this->assertSame($count, Accrual::count());

        Accrual::where('kind', 'website_monthly')->update(['status' => 'cancelled']);
        $this->run('2026-11');
        $this->assertSame($count, Accrual::count(), 'cancelled lines are not recreated');
    }

    public function test_monthly_fee_stops_when_the_site_is_not_live_and_archived_companies_are_ignored(): void
    {
        $site = $this->site();
        $site->update(['status' => 'Test']);

        $result = $this->run('2026-11');
        $this->assertSame(0, $result['website_monthly']);

        $site->update(['status' => 'Live']);
        $this->project->update(['archived_at' => now()]);
        $this->assertSame(['website_one_time' => 0, 'website_monthly' => 0, 'curator_monthly' => 0], $this->run('2026-11'));
    }

    public function test_the_closest_partner_model_wins_and_percent_is_only_a_label(): void
    {
        $this->client->update(['partner_model' => 'fixed']);
        $this->project->update(['partner_model' => 'percent']);
        $site = $this->site(['partner_model' => null]);

        // company says percent -> nothing is calculated
        $this->assertSame(0, $this->run('2026-11')['website_monthly']);

        // the site overrides the company
        $site->update(['partner_model' => 'fixed']);
        $this->assertSame(1, $this->run('2026-11')['website_monthly']);

        // nothing set anywhere -> old way, no accruals
        $this->client->update(['partner_model' => null]);
        $this->project->update(['partner_model' => null]);
        $site->update(['partner_model' => null]);
        $this->assertSame(0, $this->run('2026-12')['website_monthly']);
    }

    public function test_client_level_model_applies_to_all_its_sites(): void
    {
        $this->client->update(['partner_model' => 'fixed']);
        $this->site(['partner_model' => null]);

        $this->assertSame(1, $this->run('2026-10')['website_one_time']);
    }

    public function test_sites_without_responsible_or_delivery_date_are_skipped(): void
    {
        $this->site(['responsible_user_id' => null]);
        $this->site(['name' => 'Draft', 'delivered_at' => null]);

        $this->assertSame(['website_one_time' => 0, 'website_monthly' => 0, 'curator_monthly' => 0], $this->run('2026-11'));
    }

    public function test_individual_terms_override_the_standard_ones_and_colleagues_get_the_same_rules(): void
    {
        PayoutTerm::create(['user_id' => $this->partner->id, 'one_time_fee' => 400, 'monthly_fee' => 70, 'currency' => 'EUR']);
        $colleague = User::factory()->create()->assignRole('worker');
        $this->site();
        $this->site(['name' => 'Second', 'url' => 'https://two.example', 'responsible_user_id' => $colleague->id]);

        $this->run('2026-10');
        $this->run('2026-11');

        $this->assertEquals(400.00, Accrual::where('user_id', $this->partner->id)->where('kind', 'website_one_time')->sum('amount'));
        $this->assertEquals(70.00, Accrual::where('user_id', $this->partner->id)->where('kind', 'website_monthly')->sum('amount'));
        $this->assertEquals(300.00, Accrual::where('user_id', $colleague->id)->where('kind', 'website_one_time')->sum('amount'));
        $this->assertEquals(50.00, Accrual::where('user_id', $colleague->id)->where('kind', 'website_monthly')->sum('amount'));
    }

    public function test_terms_are_picked_by_date(): void
    {
        PayoutTerm::create(['user_id' => $this->partner->id, 'monthly_fee' => 80, 'valid_from' => '2026-12-01']);
        $this->site();

        $this->run('2026-11');
        $this->run('2026-12');

        $this->assertEquals(50.00, Accrual::where('period', '2026-11-01')->where('kind', 'website_monthly')->value('amount'));
        $this->assertEquals(80.00, Accrual::where('period', '2026-12-01')->where('kind', 'website_monthly')->value('amount'));
    }

    public function test_director_curator_gets_the_monthly_fee_from_the_start_month_on_fixed_companies(): void
    {
        $this->project->update(['curator_user_id' => $this->partner->id, 'curator_monthly_fee' => 120, 'curator_fee_start' => '2026-11-15', 'partner_model' => 'fixed']);

        $this->assertSame(0, $this->run('2026-10')['curator_monthly']);
        $this->assertSame(1, $this->run('2026-11')['curator_monthly']);
        $this->assertSame(1, $this->run('2026-12')['curator_monthly']);
        $this->assertSame(0, $this->run('2026-12')['curator_monthly']);

        $this->assertEquals(240.00, Accrual::where('kind', 'curator_monthly')->where('user_id', $this->partner->id)->sum('amount'));

        $this->project->update(['partner_model' => 'percent']);
        $this->assertSame(0, $this->run('2027-01')['curator_monthly']);
    }

    public function test_command_catches_up_a_range_of_months(): void
    {
        $this->site();

        $this->artisan('partners:accrue --from=2026-10 --month=2026-12')->assertSuccessful();

        $this->assertSame(3, Accrual::count()); // one-time + Nov + Dec
        $this->artisan('partners:accrue --month=nonsense')->assertFailed();
    }
}
