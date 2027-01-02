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
        $dailyWaste = (float) ($profile->estimated_daily_waste_kg ?? 0);
        $weeklyWaste = $dailyWaste * 7;

        $capacity = [
            'daily_waste_kg' => round($dailyWaste, 2),
            'requested_weekly_kg' => round($weeklyWaste, 2),
            'plan_capacity_kg' => $plan->weekly_capacity_kg !== null
                ? (float) $plan->weekly_capacity_kg
                : null,
            'host' => null,
        ];

        if (!$plan->is_active) {
            return $this->unavailable(
                'plan_inactive',
                'Paket belum tersedia.',
                $capacity
            );
        }

        if ($dailyWaste <= 0) {
            return $this->unavailable(
                'waste_estimate_required',
                'Estimasi limbah harian belum tersedia.',
                $capacity
            );
        }

        if (
            $profile->service_area_status !== 'within_zone' ||
            !$profile->service_zone_id
        ) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Lokasi belum terkonfirmasi dalam zona layanan aktif.',
                $capacity
            );
        }

        $zone = ServiceZone::with('hostSite')
            ->whereKey($profile->service_zone_id)
            ->where('is_active', true)
            ->first();

        if (!$zone) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Zona layanan tidak aktif atau tidak ditemukan.',
                $capacity
            );
        }

        $site = $zone->hostSite;

        if (!$site || !$site->is_active) {
            return $this->unavailable(
                'host_inactive',
                'Fasilitas Host belum aktif.',
                $capacity
            );
        }

        $hostCapacity = $this->capacityService->check(
            $site,
            $weeklyWaste
        );

        $capacity['host'] = $hostCapacity;

        if (!$hostCapacity['is_available']) {
            return $this->unavailable(
                $hostCapacity['status'],
                $this->capacityMessage($hostCapacity['status']),
                $capacity
            );
        }

        $planLimit = $capacity['plan_capacity_kg'];

        if ($planLimit === null && !$plan->dedicated_colony) {
            return $this->unavailable(
                'plan_capacity_not_configured',
                'Batas kapasitas paket belum dikonfigurasi.',
                $capacity
            );
        }

        if (
            $planLimit !== null &&
            $weeklyWaste > $planLimit
        ) {
            return $this->unavailable(
                'plan_capacity_exceeded',
                'Estimasi limbah melebihi kapasitas paket.',
                $capacity
            );
        }

        return [
            'available' => true,
            'is_available' => true,
            'code' => 'available',
            'message' => 'Paket memenuhi syarat wilayah dan kapasitas.',
            'capacity' => $capacity,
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

    // Ambil Seluruh Paket Aktif
    public function catalog(RestaurantProfile $profile): array
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $dailyWaste = (float) ($profile->estimated_daily_waste_kg ?? 0);
        $weeklyWaste = $dailyWaste * 7;

        $requirements = [
            'daily_waste_kg' => round($dailyWaste, 2),
            'weekly_waste_kg' => round($weeklyWaste, 2),
            'service_area_status' => $profile->service_area_status,
        ];

        $hostCapacity = $this->getHostCapacity(
            $profile,
            $weeklyWaste
        );

        $packages = $plans->map(function (Plan $plan) use ($profile) {
            $result = $this->check($profile, $plan);

            return [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'service_mode' => $plan->service_mode,
                'weekly_capacity_kg' => $plan->weekly_capacity_kg !== null
                    ? (float) $plan->weekly_capacity_kg
                    : null,
                'price' => $plan->price !== null
                    ? (float) $plan->price
                    : null,
                'billing_period' => $plan->billing_period,
                'requires_pickup' => (bool) $plan->requires_pickup,
                'includes_output_rights' => (bool) $plan->includes_output_rights,
                'includes_impact_report' => (bool) $plan->includes_impact_report,
                'dedicated_colony' => (bool) $plan->dedicated_colony,
                'is_available' => $result['is_available'],
                'availability' => $result,
            ];
        })->values()->all();

        $availableCount = count(array_filter(
            $packages,
            fn ($plan) => $plan['is_available']
        ));

        $packageCount = count($packages);

        if ($packageCount === 0) {
            $code = 'no_active_plans';
            $message = 'Belum ada paket MAGGORA yang diaktifkan.';
        } elseif ($availableCount > 0) {
            $code = 'packages_available';
            $message = 'Paket yang sesuai kebutuhan tersedia.';
        } else {
            $code = $this->catalogUnavailableCode(
                $packages
            );

            $message = $this->catalogUnavailableMessage(
                $packages
            );
        }

        return [
            'success' => true,
            'available' => $availableCount > 0,
            'code' => $code,
            'message' => $message,
            'requirements' => $requirements,
            'host_capacity' => $hostCapacity,
            'available_package_count' => $availableCount,
            'total_package_count' => $packageCount,
            'packages' => $packages,
        ];
    }

    // Ambil Kapasitas Host Berdasarkan Zona
    private function getHostCapacity(
        RestaurantProfile $profile,
        float $weeklyWaste
    ): ?array {
        if (
            $weeklyWaste <= 0 ||
            $profile->service_area_status !== 'within_zone' ||
            !$profile->service_zone_id
        ) {
            return null;
        }

        $zone = ServiceZone::with('hostSite')
            ->whereKey($profile->service_zone_id)
            ->where('is_active', true)
            ->first();

        $site = $zone?->hostSite;

        if (!$site) {
            return null;
        }

        return $this->capacityService->check(
            $site,
            $weeklyWaste
        );
    }

    // Pesan Status Kapasitas
    private function capacityMessage(string $status): string
    {
        return match ($status) {
            'host_inactive' =>
                'Fasilitas Host belum aktif atau belum diverifikasi.',
            'capacity_not_configured' =>
                'Kapasitas pengolahan Host belum dikonfigurasi.',
            'insufficient_capacity' =>
                'Kapasitas pengolahan Host belum mencukupi kebutuhan limbah usaha.',
            default =>
                'Kapasitas Host belum dapat dikonfirmasi.',
        };
    }

    // Format Paket Tidak Tersedia
    private function unavailable(
        string $code,
        string $message,
        array $capacity = []
    ): array {
        return [
            'available' => false,
            'is_available' => false,
            'code' => $code,
            'message' => $message,
            'capacity' => $capacity,
        ];
    }

    // Tentukan Alasan Utama Katalog
    private function catalogUnavailableCode(array $packages): string
    {
        $priority = [
            'service_zone_unavailable',
            'host_inactive',
            'capacity_not_configured',
            'insufficient_capacity',
            'waste_estimate_required',
            'plan_capacity_not_configured',
            'plan_capacity_exceeded',
        ];

        $codes = array_column(
            array_column($packages, 'availability'),
            'code'
        );

        foreach ($priority as $code) {
            if (in_array($code, $codes, true)) {
                return $code;
            }
        }

        return 'no_eligible_plans';
    }

    private function catalogUnavailableMessage(array $packages): string
    {
        $code = $this->catalogUnavailableCode($packages);

        return match ($code) {
            'service_zone_unavailable' =>
                'Lokasi usaha belum terkonfirmasi dalam zona layanan aktif.',
            'host_inactive' =>
                'Fasilitas Host belum aktif atau belum diverifikasi.',
            'capacity_not_configured' =>
                'Kapasitas fasilitas Host belum dikonfigurasi.',
            'insufficient_capacity' =>
                'Kapasitas pengolahan Host belum mencukupi kebutuhan limbah usaha.',
            'waste_estimate_required' =>
                'Lengkapi estimasi limbah harian pada profil usaha.',
            'plan_capacity_not_configured' =>
                'Batas kapasitas paket belum dikonfigurasi operator.',
            'plan_capacity_exceeded' =>
                'Kebutuhan limbah melebihi kapasitas paket yang tersedia.',
            default =>
                'Belum ada paket yang memenuhi persyaratan.',
        };
    }
}