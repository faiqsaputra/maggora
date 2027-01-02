<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected function casts(): array
    {
        return [
            'weekly_capacity_kg' => 'decimal:2',
            'price' => 'integer',
            'requires_pickup' => 'boolean',
            'includes_output_rights' => 'boolean',
            'includes_impact_report' => 'boolean',
            'dedicated_colony' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}