<?php

namespace App\Services\Partners;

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
     * Site model: the site's own setting wins. A site under another client than its company uses that client's model
     * (the company's setting does not apply to it); otherwise site -> company -> client.
     */
    public static function forWebsite(Website $website): ?string
    {
        if ($own = self::clean($website->partner_model)) {
            return $own;
        }

        if ($website->client_id) {
            return self::clean($website->client?->partner_model);
        }

        $project = $website->project;

        return self::clean($project?->partner_model)
            ?? self::clean($project?->client?->partner_model);
    }

    public static function forCompany(Project $project): ?string
    {
        return self::clean($project->partner_model)
            ?? self::clean($project->client?->partner_model);
    }

    /** Subscription: monthly fee starts the month after delivery. Project sale: in the month of delivery. */
    public static function billingForWebsite(Website $website): string
    {
        $mode = $website->billing_mode ?: $website->project?->billing_mode;

        return array_key_exists((string) $mode, self::BILLING_MODES) ? $mode : 'subscription';
    }
}
