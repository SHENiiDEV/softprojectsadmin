<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientRequest extends Model
{
    public const TYPES = ['company' => 'New company', 'director' => 'Nominee director (UBO)'];

    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'done' => 'Done', 'rejected' => 'Rejected'];

    protected $fillable = [
        'client_id', 'user_id', 'type', 'country', 'director_country', 'company_name', 'project_id',
        'task_id', 'notes', 'quoted_amount', 'quoted_currency', 'status', 'admin_note',
    ];

    protected $casts = ['quoted_amount' => 'decimal:2'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Monthly price lines for a request, taken from the agreed price list. */
    public static function priceLines(string $type, ?string $country, ?string $directorCountry = null): array
    {
        $prices = config('partners.client_prices');
        $lines = [];

        if ($type === 'company' && $country && isset($prices['company'][$country])) {
            $lines[] = ['label' => "Company maintenance ({$country})"] + $prices['company'][$country];
        }

        $dir = $type === 'director' ? $country : $directorCountry;
        if ($dir && isset($prices['director'][$dir])) {
            $lines[] = ['label' => "Nominee director ({$dir})"] + $prices['director'][$dir];
        }

        return $lines;
    }
}
