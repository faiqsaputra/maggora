<?php

namespace App\Services;

use App\Models\HostSite;
use InvalidArgumentException;

class HostCapacityService
{
    // Periksa Kapasitas Pengolahan Host
    public function check(
        HostSite $site,
        float $requestedWeeklyKg
    ): array {
        if (!is_finite($requestedWeeklyKg) || $requestedWeeklyKg <= 0) {
            throw new InvalidArgumentException(
                'Kebutuhan limbah mingguan harus lebih besar dari nol.'
            );
        }

        $total = (float) $site->weekly_capacity_kg;
        $committed = (float) $site->committed_weekly_capacity_kg;
        $available = max(0, $total - $committed);

        if (!$site->is_active || $site->verification_status !== 'approved') {
            $status = 'host_inactive';
        } elseif ($total <= 0 || $committed > $total) {
            $status = 'capacity_not_configured';
        } elseif ($available < $requestedWeeklyKg) {
            $status = 'insufficient_capacity';
        } else {
            $status = 'available';
        }

        return [
            'status' => $status,
            'is_available' => $status === 'available',
            'total_capacity_kg' => round($total, 2),
            'committed_capacity_kg' => round($committed, 2),
            'available_capacity_kg' => round($available, 2),
            'requested_weekly_kg' => round($requestedWeeklyKg, 2),
            'shortage_kg' => round(
                max(0, $requestedWeeklyKg - $available),
                2
            ),
        ];
    }
}