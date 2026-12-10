<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Individual terms of one person (partner or colleague). Without a row the standard terms from config/partners.php apply.
 */
#[Fillable(['user_id', 'one_time_fee', 'monthly_fee', 'currency', 'valid_from', 'valid_to', 'note', 'created_by'])]
class PayoutTerm extends Model
{
    protected function casts(): array
    {
        return [
            'one_time_fee' => 'decimal:2',
            'monthly_fee' => 'decimal:2',
            'valid_from' => 'date',
            'valid_to' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActiveAt($query, CarbonInterface $date)
    {
        return $query
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date->toDateString()))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date->toDateString()));
    }

    /**
     * What a person gets per website for a given month: individual terms win, empty fields fall back to the standard ones.
     *
     * @return array{one_time: float, monthly: float, currency: string, individual: bool}
     */
    public static function ratesFor(int $userId, CarbonInterface $date): array
    {
        $term = static::where('user_id', $userId)->activeAt($date)->orderByDesc('valid_from')->orderByDesc('id')->first();

        return [
            'one_time' => (float) ($term?->one_time_fee ?? config('partners.website_one_time')),
            'monthly' => (float) ($term?->monthly_fee ?? config('partners.website_monthly')),
            'currency' => $term?->currency ?: config('partners.currency', 'EUR'),
            'individual' => $term !== null,
        ];
    }
}
