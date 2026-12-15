<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Services\Partners\ClientPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_lithuanian_company_with_latvian_director(): void
    {
        $project = Project::factory()->create(['company_country' => 'LT', 'director_country' => 'LV']);
        $project->websites()->create(['name' => 'Shop', 'url' => 'https://shop.test', 'status' => 'Live']);

        $price = app(ClientPricing::class)->forProject($project);

        $this->assertSame(['EUR' => 1100.0], $price['totals']); // 300 + 500 + 300 per website
    }

    public function test_mixed_currencies_are_not_added_together(): void
    {
        $project = Project::factory()->create(['company_country' => 'LT', 'director_country' => 'GB']);

        $price = app(ClientPricing::class)->forProject($project);

        $this->assertSame(['EUR' => 300.0, 'GBP' => 1500.0], $price['totals']);
    }
}
