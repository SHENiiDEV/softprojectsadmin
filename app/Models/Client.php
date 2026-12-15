<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Client extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'hash', 'partner_model'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Client $client) {
            if (empty($client->hash)) {
                $client->hash = Str::random(32);
            }
        });
    }

    /**
     * Get the companies (projects) associated with the client.
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'client_project')->withPivot(['partner_model', 'percent_rate'])->withTimestamps();
    }

    /** Logins of this client (role `client`) for the portal. */
    public function portalUsers(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the traffic launches for the client.
     */
    public function trafficLaunches(): HasMany
    {
        return $this->hasMany(TrafficLaunch::class);
    }

    /**
     * Get the PCI DSS compliance documents for the client.
     */
    public function pciDocuments(): HasMany
    {
        return $this->hasMany(PciDssDocument::class);
    }
}
