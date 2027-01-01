<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceZone extends Model
{
    protected function casts(): array
    {
        return [
            'center_latitude' => 'decimal:7',
            'center_longitude' => 'decimal:7',
            'radius_km' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke Fasilitas Host
    public function hostSite(): BelongsTo
    {
        return $this->belongsTo(HostSite::class);
    }

    // Hitung Jarak dari Pusat Zona
    public function distanceTo(float $latitude, float $longitude): float
    {
        $earthRadius = 6371;

        $lat1 = deg2rad((float) $this->center_latitude);
        $lat2 = deg2rad($latitude);

        $deltaLat = deg2rad(
            $latitude - (float) $this->center_latitude
        );

        $deltaLon = deg2rad(
            $longitude - (float) $this->center_longitude
        );

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;

        $a = min(1, max(0, $a));

        return $earthRadius * 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );
    }
}