<?php

namespace App\Services;

use App\Models\HostSite;
use InvalidArgumentException;

class HostCapacityService
{
    // Periksa Ketersediaan Kapasitas Host
    public function check(
        HostSite $site,
        float $requestedWeeklyKg
    ): array {
        if ($requestedWeeklyKg <= 0) {
            throw new InvalidArgumentException(
                'Kebutuhan limbah mingguan harus lebih besar dari nol.'
            );
        }

        $capacity = (float) $site->weekly_capacity_kg;

        $committed = (float) $site->committed_weekly_capacity_kg;

        $available = max(0, $capacity - $committed);

        if (!$site->is_active) {
            $status = 'host_inactive';
        } elseif ($capacity <= 0) {
            $status = 'capacity_not_configured';
        } elseif ($available < $requestedWeeklyKg) {
            $status = 'insufficient_capacity';
        } else {
            $status = 'available';
        }

        return [
            'status' => $status,
            'is_available' => $status === 'available',
            'weekly_capacity_kg' => $capacity,
            'committed_weekly_capacity_kg' => $committed,
            'available_weekly_capacity_kg' => $available,
            'requested_weekly_kg' => $requestedWeeklyKg,
        ];
    }
}