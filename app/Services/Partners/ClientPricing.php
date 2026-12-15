<?php

namespace App\Services\Partners;

use App\Models\Client;
use App\Models\Project;

/** What a company costs the client per month, from the price list in config/partners.php. Admin-only information. */
class ClientPricing
{
    /**
     * @param  bool  $onlyFixed  count only what is on the Fixed model (company fees need a Fixed company, sites a Fixed site)
     * @param  Client|null  $forClient  price for one client: company and director fees only for the company's own client,
     *                                  sites only those billed to this client
     * @return array{lines: array<int, array{label: string, amount: float, currency: string}>, totals: array<string, float>}
     */
    public function forProject(Project $project, ?string $companyCountry = null, ?string $directorCountry = null, bool $onlyFixed = false, ?Client $forClient = null): array
    {
        $prices = config('partners.client_prices');
        $companyCountry = strtoupper((string) ($companyCountry ?? $project->company_country));
        $directorCountry = strtoupper((string) ($directorCountry ?? $project->director_country));
        $lines = [];

        $companyCounts = (! $forClient || $project->client_id === $forClient->id)
            && (! $onlyFixed || PartnerModel::forLink($project->loadMissing('clients', 'client'), $project->client) === 'fixed');

        if ($companyCounts) {
            if ($row = $prices['company'][$companyCountry] ?? null) {
                $lines[] = ['label' => "Company maintenance ({$companyCountry})", 'amount' => (float) $row['amount'], 'currency' => $row['currency']];
            }

            if ($row = $prices['director'][$directorCountry] ?? null) {
                $lines[] = ['label' => "Nominee director ({$directorCountry})", 'amount' => (float) $row['amount'], 'currency' => $row['currency']];
            }
        }

        $sites = 0;
        if ($project->exists) {
            $sites = $project->websites()->with(['client', 'project.client', 'project.clients'])
                ->where('status', config('partners.live_status'))->get()
                ->filter(fn ($w) => $w->isOurs())
                ->filter(fn ($w) => ! $forClient || $w->effectiveClient()?->id === $forClient->id)
                ->filter(fn ($w) => ! $onlyFixed || PartnerModel::forWebsite($w) === 'fixed')
                ->count();
        }

        if ($sites > 0) {
            $row = $prices['website'];
            $lines[] = ['label' => "Live websites ({$sites} × {$row['amount']})", 'amount' => (float) $row['amount'] * $sites, 'currency' => $row['currency']];
        }

        $totals = [];
        foreach ($lines as $l) {
            $totals[$l['currency']] = ($totals[$l['currency']] ?? 0) + $l['amount'];
        }

        return ['lines' => $lines, 'totals' => $totals];
    }
}
