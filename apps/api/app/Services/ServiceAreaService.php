<?php

namespace App\Services;

use App\Models\RestaurantProfile;
use App\Models\ServiceZone;

class ServiceAreaService
{
    public function __construct(
        private readonly GeocodingService $geocoding
    ) {}

    // Periksa Jangkauan Layanan
    public function check(RestaurantProfile $profile): array
    {
        $location = $this->geocoding->locate(
            $profile->pickup_address
        );

        $profile->service_checked_at = now();

        // Lokasi Tidak Ditemukan
        if (!$location) {
            $profile->service_zone_id = null;
            $profile->pickup_latitude = null;
            $profile->pickup_longitude = null;
            $profile->service_area_status = 'needs_review';
            $profile->save();

            return [
                'success' => true,
                'status' => 'needs_review',
                'message' => 'Alamat belum dapat ditemukan. Periksa kembali alamat penjemputan.',
                'location' => null,
                'zone' => null,
            ];
        }

        $latitude = $location['latitude'];
        $longitude = $location['longitude'];

        $profile->pickup_latitude = $latitude;
        $profile->pickup_longitude = $longitude;

        // Ambil Zona Aktif
        $zones = ServiceZone::query()
            ->with('hostSite')
            ->where('is_active', true)
            ->whereHas('hostSite', function ($query) {
                $query
                    ->where('is_active', true)
                    ->where('verification_status', 'approved')
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude');
            })
            ->get();

        // Belum Ada Zona
        if ($zones->isEmpty()) {
            $profile->service_zone_id = null;
            $profile->service_area_status = 'not_configured';
            $profile->save();

            return [
                'success' => true,
                'status' => 'not_configured',
                'message' => 'Zona layanan MAGGORA belum dikonfigurasi.',
                'location' => $location,
                'zone' => null,
            ];
        }

        $nearestZone = null;
        $nearestDistance = null;

        // Cari Zona Terdekat
        foreach ($zones as $zone) {
            $distance = $zone->distanceTo($latitude, $longitude);

            if (
                $nearestDistance === null ||
                $distance < $nearestDistance
            ) {
                $nearestZone = $zone;
                $nearestDistance = $distance;
            }
        }

        $withinZone = $nearestDistance <= (float) $nearestZone->radius_km;

        if ($withinZone) {
            $profile->service_zone_id = $nearestZone->id;
            $profile->service_area_status = 'within_zone';
        } else {
            $profile->service_zone_id = null;
            $profile->service_area_status = 'outside_zone';
        }

        $profile->save();

        return [
            'success' => true,
            'status' => $withinZone ? 'within_zone' : 'outside_zone',
            'message' => $withinZone
                ? 'Alamat berada dalam zona jangkauan MAGGORA.'
                : 'Alamat berada di luar zona jangkauan saat ini.',
            'location' => $location,
            'zone' => [
                'id' => $nearestZone->id,
                'name' => $nearestZone->name,
                'city' => $nearestZone->city,
                'radius_km' => (float) $nearestZone->radius_km,
                'distance_km' => round($nearestDistance, 2),
            ],
        ];
    }
}