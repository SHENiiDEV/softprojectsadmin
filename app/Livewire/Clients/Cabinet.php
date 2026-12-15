<?php

namespace App\Livewire\Clients;

use App\Models\Project;
use App\Services\Partners\ClientPricing;
use App\Services\Partners\PartnerModel;
use Livewire\Component;

/**
 * The billing cabinet of a client: what the client pays us per month for its companies.
 * Scoped to the client of the signed-in login. Never shows partners, their payouts or our margin.
 */
class Cabinet extends Component
{
    public function mount(): void
    {
        $user = auth()->user();

        abort_unless($user?->can('view_client_billing') && $user->client_id, 403);
    }

    public function render()
    {
        $client = auth()->user()->client;
        $pricing = app(ClientPricing::class);

        $companies = Project::query()
            ->where('client_id', $client->id)->notArchived()
            ->with(['client', 'websites:id,project_id,name,url,status'])
            ->orderBy('name')->get()
            ->filter(fn (Project $p) => PartnerModel::forCompany($p) === 'fixed')
            ->map(fn (Project $p) => ['project' => $p, 'price' => $pricing->forProject($p)]);

        $totals = [];
        foreach ($companies as $row) {
            foreach ($row['price']['totals'] as $cur => $sum) {
                $totals[$cur] = ($totals[$cur] ?? 0) + $sum;
            }
        }

        return view('livewire.clients.cabinet', compact('client', 'companies', 'totals'))->layout('layouts.app');
    }
}
