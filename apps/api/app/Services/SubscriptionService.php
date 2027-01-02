<?php

namespace App\Services;

use App\Models\HostSite;
use App\Models\Plan;
use App\Models\RestaurantProfile;
use App\Models\ServiceZone;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private HostCapacityService $capacityService
    ) {}

    // Ajukan Paket Restaurant
    public function request(User $user, int $planId): Subscription
    {
        return DB::transaction(function () use ($user, $planId) {
            // Kunci profil untuk mencegah pengajuan ganda
            $profile = RestaurantProfile::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$profile) {
                $this->fail(
                    'profile_required',
                    'Lengkapi profil usaha terlebih dahulu.'
                );
            }

            // Cegah satu Restaurant memiliki beberapa layanan berjalan
            $existing = Subscription::query()
                ->where('restaurant_profile_id', $profile->id)
                ->whereIn('status', ['requested', 'approved', 'active'])
                ->exists();

            if ($existing) {
                $this->fail(
                    'subscription_exists',
                    'Masih ada pengajuan atau layanan aktif pada usaha ini.'
                );
            }

            $plan = Plan::query()
                ->whereKey($planId)
                ->lockForUpdate()
                ->first();

            if (!$plan || !$plan->is_active) {
                $this->fail(
                    'plan_unavailable',
                    'Paket tidak tersedia.'
                );
            }

            // Validasi kebutuhan Restaurant
            $dailyWaste = (float) $profile->estimated_daily_waste_kg;

            if ($dailyWaste <= 0 || !is_finite($dailyWaste)) {
                $this->fail(
                    'waste_estimate_required',
                    'Estimasi limbah harian belum valid.'
                );
            }

            $weeklyWaste = $dailyWaste * 7;

            if ($profile->service_area_status !== 'within_zone') {
                $this->fail(
                    'service_zone_unavailable',
                    'Lokasi usaha belum masuk zona layanan.'
                );
            }

            if (
                $profile->pickup_latitude === null ||
                $profile->pickup_longitude === null ||
                !$profile->service_zone_id
            ) {
                $this->fail(
                    'location_not_verified',
                    'Lokasi usaha belum memiliki koordinat yang valid.'
                );
            }

            // Kunci Zona
            $zone = ServiceZone::query()
                ->whereKey($profile->service_zone_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$zone) {
                $this->fail(
                    'service_zone_unavailable',
                    'Zona layanan tidak aktif.'
                );
            }

            // Kunci Fasilitas Host
            $site = HostSite::query()
                ->whereKey($zone->host_site_id)
                ->lockForUpdate()
                ->first();

            if (
                !$site ||
                !$site->is_active ||
                $site->verification_status !== 'approved'
            ) {
                $this->fail(
                    'host_inactive',
                    'Fasilitas Host belum aktif atau belum terverifikasi.'
                );
            }

            // Validasi Jarak Aktual, Bukan Hanya Status Tersimpan
            $distance = $zone->distanceTo(
                (float) $profile->pickup_latitude,
                (float) $profile->pickup_longitude
            );

            if ($distance > (float) $zone->radius_km) {
                $this->fail(
                    'outside_zone',
                    'Lokasi usaha berada di luar radius zona layanan.'
                );
            }

            // Validasi Batas Kapasitas Paket
            $planCapacity = $plan->weekly_capacity_kg !== null
                ? (float) $plan->weekly_capacity_kg
                : null;

            if ($planCapacity === null && !$plan->dedicated_colony) {
                $this->fail(
                    'plan_capacity_not_configured',
                    'Kapasitas paket belum dikonfigurasi.'
                );
            }

            if (
                $planCapacity !== null &&
                $weeklyWaste > $planCapacity
            ) {
                $this->fail(
                    'plan_capacity_exceeded',
                    'Kebutuhan limbah melebihi kapasitas paket.'
                );
            }

            // Periksa Kapasitas Host Terakhir
            $capacity = $this->capacityService->check(
                $site,
                $weeklyWaste
            );

            if (!$capacity['is_available']) {
                $this->fail(
                    $capacity['status'],
                    'Kapasitas Host tidak mencukupi kebutuhan limbah usaha. Kekurangan '.$capacity['shortage_kg'].' kg/minggu.'
                );
            }

            // Reservasi Kapasitas dalam Transaksi yang Sama
            $site->committed_weekly_capacity_kg =
                (float) $site->committed_weekly_capacity_kg
                + $weeklyWaste;

            $site->save();

            // Buat Snapshot Paket
            $snapshot = [
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'service_mode' => $plan->service_mode,
                'weekly_capacity_kg' => $planCapacity,
                'billing_period' => $plan->billing_period,
                'requires_pickup' => $plan->requires_pickup,
                'includes_output_rights' => $plan->includes_output_rights,
                'includes_impact_report' => $plan->includes_impact_report,
                'dedicated_colony' => $plan->dedicated_colony,
            ];

            $subscription = new Subscription();

            $subscription->subscription_code =
                $this->generateCode();

            $subscription->restaurant_profile_id = $profile->id;
            $subscription->plan_id = $plan->id;
            $subscription->service_zone_id = $zone->id;
            $subscription->host_site_id = $site->id;

            $subscription->plan_snapshot = $snapshot;
            $subscription->daily_waste_kg = $dailyWaste;
            $subscription->weekly_waste_kg = $weeklyWaste;
            $subscription->reserved_weekly_capacity_kg = $weeklyWaste;

            $subscription->price_snapshot = $plan->price;
            $subscription->currency = 'IDR';
            $subscription->billing_period = $plan->billing_period;
            $subscription->service_mode = $plan->service_mode;

            $subscription->status = 'requested';
            $subscription->payment_status = $plan->price === null
                ? 'not_configured'
                : 'unpaid';

            $subscription->requested_at = now();
            $subscription->terms_accepted_at = now();

            $subscription->save();

            return $subscription->load([
                'plan',
                'hostSite',
                'serviceZone',
            ]);
        }, attempts: 3);
    }

    // Batalkan Pengajuan yang Masih Menunggu
    public function cancel(
        User $user,
        int $subscriptionId
    ): Subscription {
        return DB::transaction(function () use ($user, $subscriptionId) {
            $profile = RestaurantProfile::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $subscription = Subscription::query()
                ->where('restaurant_profile_id', $profile->id)
                ->whereKey($subscriptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($subscription->status !== 'requested') {
                $this->fail(
                    'subscription_not_cancellable',
                    'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.'
                );
            }

            $site = HostSite::query()
                ->whereKey($subscription->host_site_id)
                ->lockForUpdate()
                ->first();

            if ($site) {
                $reserved = (float) $subscription->reserved_weekly_capacity_kg;
                $committed = (float) $site->committed_weekly_capacity_kg;

                $site->committed_weekly_capacity_kg = max(
                    0,
                    $committed - $reserved
                );

                $site->save();
            }

            $subscription->status = 'cancelled';
            $subscription->cancelled_at = now();
            $subscription->reserved_weekly_capacity_kg = 0;
            $subscription->save();

            return $subscription;
        }, attempts: 3);
    }

    // Buat Kode Langganan
    private function generateCode(): string
    {
        do {
            $code = 'MG-'.now()->format('Ymd').'-'.Str::upper(
                Str::random(6)
            );
        } while (
            Subscription::where('subscription_code', $code)->exists()
        );

        return $code;
    }

    // Format Error Validasi
    private function fail(string $code, string $message): never
    {
        throw ValidationException::withMessages([
            $code => $message,
        ]);
    }
}