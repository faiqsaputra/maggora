<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\RestaurantProfile;
use App\Models\ServiceZone;

class PlanAvailabilityService
{
    public function __construct(
        private HostCapacityService $capacityService
    ) {}

    // Periksa Kelayakan Satu Paket
    public function check(
        RestaurantProfile $profile,
        Plan $plan
    ): array {
        if (!$plan->is_active) {
            return $this->unavailable('plan_inactive', 'Paket belum tersedia.');
        }

        if (
            $profile->service_area_status !== 'within_zone' ||
            !$profile->service_zone_id
        ) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Lokasi belum terkonfirmasi dalam zona layanan aktif.'
            );
        }

        $zone = ServiceZone::with('hostSite')
            ->whereKey($profile->service_zone_id)
            ->where('is_active', true)
            ->first();

        if (!$zone) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Zona layanan tidak aktif atau tidak ditemukan.'
            );
        }

        $site = $zone->hostSite;

        if (!$site || !$site->is_active) {
            return $this->unavailable(
                'host_inactive',
                'Fasilitas Host belum aktif.'
            );
        }

        if (
            $profile->estimated_daily_waste_kg === null ||
            (float) $profile->estimated_daily_waste_kg <= 0
        ) {
            return $this->unavailable(
                'waste_estimate_required',
                'Estimasi limbah harian belum tersedia.'
            );
        }

        $requestedWeeklyKg =
            (float) $profile->estimated_daily_waste_kg * 7;

        $capacity = $this->capacityService->check(
            $site,
            $requestedWeeklyKg
        );

        if (!$capacity['is_available']) {
            return [
                'available' => false,
                'code' => $capacity['status'],
                'message' => 'Kapasitas pengolahan Host belum mencukupi.',
                'capacity' => $capacity,
            ];
        }

        $planLimit = $plan->weekly_capacity_kg !== null
            ? (float) $plan->weekly_capacity_kg
            : null;

        // Paket reguler wajib memiliki batas kapasitas
        if ($planLimit === null && !$plan->dedicated_colony) {
            return $this->unavailable(
                'plan_capacity_not_configured',
                'Batas kapasitas paket belum dikonfigurasi.'
            );
        }

        if (
            $planLimit !== null &&
            $requestedWeeklyKg > $planLimit
        ) {
            return $this->unavailable(
                'plan_capacity_exceeded',
                'Estimasi limbah melebihi kapasitas paket.'
            );
        }

        return [
            'available' => true,
            'code' => 'available',
            'message' => 'Paket memenuhi syarat wilayah dan kapasitas.',
            'requested_weekly_kg' => round($requestedWeeklyKg, 2),
            'plan_capacity_kg' => $planLimit,
            'host_available_capacity_kg' =>
                $capacity['available_weekly_capacity_kg'],
            'zone' => [
                'id' => $zone->id,
                'name' => $zone->name,
            ],
            'host_site' => [
                'id' => $site->id,
                'name' => $site->name,
            ],
        ];
    }

    // Ambil Paket yang Memenuhi Syarat
    public function catalog(RestaurantProfile $profile): array
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($plans->isEmpty()) {
            return [
                'success' => true,
                'available' => false,
                'code' => 'no_active_plans',
                'message' => 'Belum ada paket MAGGORA yang diaktifkan.',
                'packages' => [],
            ];
        }

        $availablePlans = [];
        $firstReason = null;

        foreach ($plans as $plan) {
            $result = $this->check($profile, $plan);

            if (!$result['available']) {
                $firstReason ??= [
                    'code' => $result['code'],
                    'message' => $result['message'],
                ];

                continue;
            }

            $availablePlans[] = [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'service_mode' => $plan->service_mode,
                'weekly_capacity_kg' => $plan->weekly_capacity_kg,
                'price' => $plan->price,
                'billing_period' => $plan->billing_period,
                'requires_pickup' => $plan->requires_pickup,
                'includes_output_rights' =>
                    $plan->includes_output_rights,
                'includes_impact_report' =>
                    $plan->includes_impact_report,
                'dedicated_colony' => $plan->dedicated_colony,
                'availability' => $result,
            ];
        }

        return [
            'success' => true,
            'available' => count($availablePlans) > 0,
            'code' => count($availablePlans) > 0
                ? 'packages_available'
                : ($firstReason['code'] ?? 'no_eligible_plans'),
            'message' => count($availablePlans) > 0
                ? 'Paket yang sesuai tersedia.'
                : ($firstReason['message'] ?? 'Belum ada paket yang memenuhi syarat.'),
            'packages' => $availablePlans,
        ];
    }

    private function unavailable(
        string $code,
        string $message
    ): array {
        return [
            'available' => false,
            'code' => $code,
            'message' => $message,
        ];
    }
}