<?php

namespace App\Services\Partners;

use App\Models\Accrual;
use App\Models\PayoutTerm;
use App\Models\Project;
use App\Models\Website;
use Carbon\CarbonInterface;

/**
 * Creates the bookkeeping lines of one month. Safe to run as often as you like: every line has a unique key,
 * so nothing is ever created twice (and a cancelled line is not brought back).
 */
class AccrualCalculator
{
    /**
     * @return array{website_one_time: int, website_monthly: int, curator_monthly: int}
     */
    public function run(CarbonInterface $month): array
    {
        $period = $month->copy()->startOfMonth();
        $created = ['website_one_time' => 0, 'website_monthly' => 0, 'curator_monthly' => 0];

        Website::query()
            ->with(['project.client', 'project.clients', 'client'])
            ->whereNotNull('responsible_user_id')
            ->whereNotNull('delivered_at')
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at'))
            ->chunkById(200, function ($sites) use ($period, &$created) {
                foreach ($sites as $site) {
                    $this->accrueWebsite($site, $period, $created);
                }
            });

        Project::query()
            ->with(['client', 'clients'])
            ->whereNotNull('curator_user_id')
            ->where('curator_monthly_fee', '>', 0)
            ->whereNotNull('curator_fee_start')
            ->whereNull('archived_at')
            ->chunkById(200, function ($projects) use ($period, &$created) {
                foreach ($projects as $project) {
                    $this->accrueCurator($project, $period, $created);
                }
            });

        return $created;
    }

    /** @param array<string, int> $created */
    private function accrueWebsite(Website $site, CarbonInterface $period, array &$created): void
    {
        if (PartnerModel::forWebsite($site) !== 'fixed') {
            return;
        }

        $delivered = $site->delivered_at->copy()->startOfMonth();

        if ($delivered->gt($period)) {
            return; // not delivered yet in this month
        }

        $billing = PartnerModel::billingForWebsite($site);
        $base = ['website_id' => $site->id, 'project_id' => $site->project_id, 'delivered_at' => $site->delivered_at->toDateString(), 'model' => 'fixed', 'billing' => $billing];

        // one-time fee: once, in the month of delivery, at the terms valid then
        $rates = PayoutTerm::ratesFor($site->responsible_user_id, $delivered);
        if ($rates['one_time'] > 0 && $this->record($site->responsible_user_id, 'website_one_time', $delivered, $rates['one_time'], $rates['currency'], "website_one_time:{$site->id}", $site, $base + ['rate' => $rates['individual'] ? 'individual' : 'standard'])) {
            $created['website_one_time']++;
        }

        // monthly fee: only while the site is Live; subscription starts a month after delivery, project sale at once
        if ($site->status !== config('partners.live_status', 'Live')) {
            return;
        }

        $start = $billing === 'project_sale' ? $delivered : $delivered->copy()->addMonth();

        if ($period->lt($start)) {
            return;
        }

        $rates = PayoutTerm::ratesFor($site->responsible_user_id, $period);
        if ($rates['monthly'] > 0 && $this->record($site->responsible_user_id, 'website_monthly', $period, $rates['monthly'], $rates['currency'], "website_monthly:{$site->id}:{$period->format('Y-m')}", $site, $base + ['rate' => $rates['individual'] ? 'individual' : 'standard'])) {
            $created['website_monthly']++;
        }
    }

    /** @param array<string, int> $created */
    private function accrueCurator(Project $project, CarbonInterface $period, array &$created): void
    {
        if (PartnerModel::forCompany($project) !== 'fixed') {
            return;
        }

        if ($project->curator_fee_start->copy()->startOfMonth()->gt($period)) {
            return;
        }

        $meta = ['project_id' => $project->id, 'model' => 'fixed', 'start' => $project->curator_fee_start->toDateString()];

        if ($this->record($project->curator_user_id, 'curator_monthly', $period, (float) $project->curator_monthly_fee, $project->curator_fee_currency ?: 'EUR', "curator_monthly:{$project->id}:{$period->format('Y-m')}", null, $meta, $project)) {
            $created['curator_monthly']++;
        }
    }

    private function record(int $userId, string $kind, CarbonInterface $period, float $amount, string $currency, string $key, ?Website $site, array $meta, ?Project $project = null): bool
    {
        $accrual = Accrual::firstOrCreate(
            ['dedupe_key' => $key],
            [
                'user_id' => $userId,
                'kind' => $kind,
                'website_id' => $site?->id,
                'project_id' => $site?->project_id ?? $project?->id,
                'period' => $period->toDateString(),
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'accrued',
                'meta' => $meta,
            ]
        );

        return $accrual->wasRecentlyCreated;
    }
}
