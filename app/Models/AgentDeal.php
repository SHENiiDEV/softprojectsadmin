<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A client brought by a sales agent. Bookkeeping only. */
#[Fillable(['user_id', 'company_name', 'country', 'one_time_amount', 'monthly_amount', 'currency', 'closed_at', 'monthly_active', 'note', 'created_by'])]
class AgentDeal extends Model
{
    protected function casts(): array
    {
        return [
            'closed_at' => 'date',
            'monthly_active' => 'boolean',
            'one_time_amount' => 'decimal:2',
            'monthly_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
