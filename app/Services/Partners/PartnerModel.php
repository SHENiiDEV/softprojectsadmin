<?php

namespace App\Services\Partners;

use App\Models\Client;
use App\Models\Project;
use App\Models\Website;

/**
 * Which partner model applies where. Set on the client, the company or the website; the closest one wins
 * (website -> company -> client). Nothing set anywhere means the old way: no accruals.
 */
class PartnerModel
{
    /** Fixed is calculated by the system; Percent is only a label (reports are settled outside the app). */
    public const MODELS = [
        'fixed' => 'Fixed',
        'percent' => 'Percent',
    ];

    public const BILLING_MODES = [
        'subscription' => 'Client subscription',
        'project_sale' => 'Project sale',
    ];

    public static function clean(?string $value): ?string
    {
        return array_key_exists((string) $value, self::MODELS) ? $value : null;
    }

    /**
     * Terms of one company under one client: the link's own setting, else (for the main client) the old company-wide
     * value, else the client's default. Nothing set anywhere = the old way, no accruals.
     */
    public static function forLink(Project $project, ?Client $client): ?string
    {
        if (! $client) {
            return self::clean($project->partner_model);
        }

        $pivot = $project->clients->firstWhere('id', $client->id)?->pivot;

        return self::clean($pivot?->partner_model)
            ?? ($project->client_id === $client->id ? self::clean($project->partner_model) : null)
            ?? self::clean($client->partner_model);
    }

    /** Percent rate (in %) agreed for a company under a client, when its model is Percent. */
    public static function percentRate(Project $project, Client $client): ?float
    {
        $rate = $project->clients->firstWhere('id', $client->id)?->pivot?->percent_rate;

        return $rate !== null ? (float) $rate : null;
    }

    /**
     * Site model. A client's own site is never charged or paid. For our site: its own setting wins, else the terms of
     * the company under the client the site is billed to.
     */
    public static function forWebsite(Website $website): ?string
    {
        if (! $website->isOurs()) {
            return null;
        }

        if ($own = self::clean($website->partner_model)) {
            return $own;
        }

        $project = $website->project;

        return $project ? self::forLink($project, $website->effectiveClient()) : null;
    }

    /** Company level: Fixed if any of its clients is on Fixed (curator fee, price list), else Percent if any, else none. */
    public static function forCompany(Project $project): ?string
    {
        $project->loadMissing('clients', 'client');

        $models = $project->clients->isEmpty()
            ? collect([self::forLink($project, $project->client)])
            : $project->clients->map(fn ($c) => self::forLink($project, $c));

        return $models->contains('fixed') ? 'fixed' : ($models->contains('percent') ? 'percent' : null);
    }

    /** Subscription: monthly fee starts the month after delivery. Project sale: in the month of delivery. */
    public static function billingForWebsite(Website $website): string
    {
        $mode = $website->billing_mode ?: $website->project?->billing_mode;

        return array_key_exists((string) $mode, self::BILLING_MODES) ? $mode : 'subscription';
    }
}
