<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bookkeeping line: what somebody is owed for a month. Visual only: nothing is paid from the app.
 */
#[Fillable(['user_id', 'kind', 'website_id', 'project_id', 'period', 'amount', 'currency', 'status', 'dedupe_key', 'note', 'meta', 'paid_at', 'marked_by'])]
class Accrual extends Model
{
    public const KINDS = [
        'website_one_time' => 'Website (one-time)',
        'website_monthly' => 'Website (monthly)',
        'curator_monthly' => 'Director Curator (monthly)',
        'agent_one_time' => 'Sales agent (one-time)',
        'agent_monthly' => 'Sales agent (monthly)',
        'adjustment' => 'Adjustment',
    ];

    public const STATUSES = [
        'accrued' => 'Accrued',
        'paid' => 'Paid',
        'cancelled' => 'Cancelled',
    ];

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'amount' => 'decimal:2',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /**
     * Admins (manage_partners) see every line; everybody else only their own. Every read goes through this scope.
     */
    public function scopeVisibleTo($query, User $viewer)
    {
        return $viewer->can('manage_partners')
            ? $query
            : $query->where('accruals.user_id', $viewer->id);
    }

    /** Lines that count towards the totals */
    public function scopeCounted($query)
    {
        return $query->where('status', '!=', 'cancelled');
    }
}
