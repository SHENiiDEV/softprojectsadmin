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

        // Own companies, plus companies that only have sites billed to this client (shown without the company name).
        $companies = Project::query()
            ->notArchived()
            ->where(fn ($q) => $q->where('client_id', $client->id)->orWhereHas('websites', fn ($w) => $w->where('client_id', $client->id)))
            ->with(['client', 'websites.client'])
            ->orderBy('name')->get()
            ->map(function (Project $p) use ($pricing, $client) {
                $own = $p->client_id === $client->id;
                $price = $pricing->forProject($p, onlyFixed: true, forClient: $client);
                $sites = $p->websites->filter(fn ($w) => $w->effectiveClient()?->id === $client->id);

                return ['project' => $p, 'own' => $own, 'price' => $price, 'sites' => $sites];
            })
            ->filter(fn ($row) => $row['own'] ? PartnerModel::forCompany($row['project']) === 'fixed' || $row['price']['lines'] : $row['price']['lines'])
            ->values();

        $totals = [];
        foreach ($companies as $row) {
            foreach ($row['price']['totals'] as $cur => $sum) {
                $totals[$cur] = ($totals[$cur] ?? 0) + $sum;
            }
        }

        return view('livewire.clients.cabinet', compact('client', 'companies', 'totals'))->layout('layouts.app');
    }
}
