<?php

namespace App\Services\Partners;

use App\Models\Project;

/** What a company costs the client per month, from the price list in config/partners.php. Admin-only information. */
class ClientPricing
{
    /**
     * @return array{lines: array<int, array{label: string, amount: float, currency: string}>, totals: array<string, float>}
     */
    public function forProject(Project $project, ?string $companyCountry = null, ?string $directorCountry = null): array
    {
        $prices = config('partners.client_prices');
        $companyCountry = strtoupper((string) ($companyCountry ?? $project->company_country));
        $directorCountry = strtoupper((string) ($directorCountry ?? $project->director_country));
        $lines = [];

        if ($row = $prices['company'][$companyCountry] ?? null) {
            $lines[] = ['label' => "Company maintenance ({$companyCountry})", 'amount' => (float) $row['amount'], 'currency' => $row['currency']];
        }

        if ($row = $prices['director'][$directorCountry] ?? null) {
            $lines[] = ['label' => "Nominee director ({$directorCountry})", 'amount' => (float) $row['amount'], 'currency' => $row['currency']];
        }

        $sites = $project->exists ? $project->websites()->where('status', config('partners.live_status'))->count() : 0;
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
