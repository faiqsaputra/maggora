<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostSite extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'weekly_capacity_kg' => 'decimal:2',
            'committed_weekly_capacity_kg' => 'decimal:2',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function serviceZones(): HasMany
    {
        return $this->hasMany(ServiceZone::class);
    }

    public function availableCapacity(): float
    {
        return max(
            0,
            (float) $this->weekly_capacity_kg -
            (float) $this->committed_weekly_capacity_kg
        );
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}