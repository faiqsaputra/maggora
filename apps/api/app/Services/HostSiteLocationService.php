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

    // Periksa Kelayakan Paket
    public function check(
        RestaurantProfile $profile,
        Plan $plan
    ): array {
        if (!$plan->is_active) {
            return $this->unavailable(
                'plan_inactive',
                'Paket belum dipublikasikan.'
            );
        }

        if (
            $profile->service_area_status !== 'within_zone' ||
            !$profile->service_zone_id
        ) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Lokasi usaha belum masuk zona layanan aktif.'
            );
        }

        $zone = ServiceZone::query()
            ->with('hostSite')
            ->whereKey($profile->service_zone_id)
            ->where('is_active', true)
            ->whereHas('hostSite', function ($query) {
                $query
                    ->where('is_active', true)
                    ->where('verification_status', 'approved')
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude');
            })
            ->first();

        if (!$zone || !$zone->hostSite) {
            return $this->unavailable(
                'service_zone_unavailable',
                'Zona layanan atau fasilitas Host tidak tersedia.'
            );
        }

        $dailyWaste = (float) $profile->estimated_daily_waste_kg;

        if (!is_finite($dailyWaste) || $dailyWaste <= 0) {
            return $this->unavailable(
                'waste_estimate_required',
                'Estimasi limbah harian belum tersedia.'
            );
        }

        // Hitung Kebutuhan Limbah Mingguan
        $requestedWeeklyKg = $dailyWaste * 7;

        // Periksa Kapasitas Host
        $hostCapacity = $this->capacityService->check(
            $zone->hostSite,
            $requestedWeeklyKg
        );

        $planCapacity = $plan->weekly_capacity_kg !== null
            ? (float) $plan->weekly_capacity_kg
            : null;

        $capacitySummary = [
            'daily_waste_kg' => round($dailyWaste, 2),
            'requested_weekly_kg' => round($requestedWeeklyKg, 2),
            'plan_capacity_kg' => $planCapacity,
            'host' => $hostCapacity,
        ];

        // Kapasitas Host Harus Mencukupi
        if (!$hostCapacity['is_available']) {
            return [
                'is_available' => false,
                'code' => $hostCapacity['status'],
                'message' => $this->capacityMessage(
                    $hostCapacity['status']
                ),
                'capacity' => $capacitySummary,
                'zone' => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                ],
                'host_site' => [
                    'id' => $zone->hostSite->id,
                    'name' => $zone->hostSite->name,
                ],
            ];
        }

        // Batas Kapasitas Paket Harus Dikonfigurasi
        if ($planCapacity === null || $planCapacity <= 0) {
            return [
                'is_available' => false,
                'code' => 'plan_capacity_not_configured',
                'message' => 'Batas kapasitas paket belum dikonfigurasi.',
                'capacity' => $capacitySummary,
                'zone' => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                ],
                'host_site' => [
                    'id' => $zone->hostSite->id,
                    'name' => $zone->hostSite->name,
                ],
            ];
        }

        // Kebutuhan Tidak Boleh Melebihi Batas Paket
        if ($requestedWeeklyKg > $planCapacity) {
            return [
                'is_available' => false,
                'code' => 'plan_capacity_exceeded',
                'message' => 'Estimasi limbah melebihi kapasitas paket.',
                'capacity' => $capacitySummary,
                'zone' => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                ],
                'host_site' => [
                    'id' => $zone->hostSite->id,
                    'name' => $zone->hostSite->name,
                ],
            ];
        }

        return [
            'is_available' => true,
            'code' => 'available',
            'message' => 'Paket memenuhi syarat wilayah dan kapasitas.',
            'capacity' => $capacitySummary,
            'zone' => [
                'id' => $zone->id,
                'name' => $zone->name,
            ],
            'host_site' => [
                'id' => $zone->hostSite->id,
                'name' => $zone->hostSite->name,
            ],
        ];
    }

    // Tampilkan Semua Paket Aktif Beserta Status Kelayakan
    public function catalog(RestaurantProfile $profile): array
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requirements = $this->requirements($profile);

        if ($plans->isEmpty()) {
            return [
                'success' => true,
                'available' => false,
                'code' => 'no_active_plans',
                'message' => 'Belum ada paket yang dipublikasikan.',
                'requirements' => $requirements,
                'host_capacity' => null,
                'packages' => [],
            ];
        }

        // Evaluasi Setiap Paket Tanpa Menghilangkan Paket Tidak Tersedia
        $packages = $plans->map(function (Plan $plan) use ($profile) {
            $availability = $this->check($profile, $plan);

            return [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'service_mode' => $plan->service_mode,
                'weekly_capacity_kg' => $plan->weekly_capacity_kg,
                'price' => $plan->price,
                'billing_period' => $plan->billing_period,
                'requires_pickup' => $plan->requires_pickup,
                'includes_output_rights' => $plan->includes_output_rights,
                'includes_impact_report' => $plan->includes_impact_report,
                'dedicated_colony' => $plan->dedicated_colony,
                'is_available' => $availability['is_available'],
                'availability' => $availability,
            ];
        });

        $availablePackages = $packages
            ->where('is_available', true)
            ->count();

        $firstUnavailable = $packages
            ->firstWhere('is_available', false);

        $hostCapacity = $packages
            ->first()['availability']['capacity']['host'] ?? null;

        return [
            'success' => true,
            'available' => $availablePackages > 0,
            'code' => $availablePackages > 0
                ? 'packages_available'
                : 'no_eligible_packages',
            'message' => $availablePackages > 0
                ? 'Paket yang memenuhi syarat tersedia.'
                : ($firstUnavailable['availability']['message']
                    ?? 'Belum ada paket yang memenuhi syarat.'),
            'requirements' => $requirements,
            'host_capacity' => $hostCapacity,
            'packages' => $packages->values()->all(),
        ];
    }

    // Ringkasan Kebutuhan Restaurant
    private function requirements(RestaurantProfile $profile): array
    {
        $dailyWaste = (float) $profile->estimated_daily_waste_kg;

        return [
            'daily_waste_kg' => round($dailyWaste, 2),
            'weekly_waste_kg' => round($dailyWaste * 7, 2),
            'service_area_status' => $profile->service_area_status,
        ];
    }

    // Pesan Status Kapasitas
    private function capacityMessage(string $status): string
    {
        return match ($status) {
            'host_inactive' =>
                'Fasilitas Host belum aktif atau belum terverifikasi.',
            'capacity_not_configured' =>
                'Kapasitas pengolahan Host belum dikonfigurasi dengan benar.',
            'insufficient_capacity' =>
                'Kapasitas Host tidak mencukupi kebutuhan limbah mingguan usaha.',
            default =>
                'Kapasitas Host belum dapat dipastikan.',
        };
    }

    // Format Respons Paket Tidak Tersedia
    private function unavailable(
        string $code,
        string $message
    ): array {
        return [
            'is_available' => false,
            'code' => $code,
            'message' => $message,
        ];
    }
}