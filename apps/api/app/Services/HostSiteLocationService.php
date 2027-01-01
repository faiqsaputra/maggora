<?php

namespace App\Services;

use App\Models\HostSite;
use RuntimeException;

class HostSiteLocationService
{
    public function __construct(
        private GeocodingService $geocoding
    ) {}

    // Temukan dan Simpan Koordinat Fasilitas Host
    public function locate(HostSite $site): array
    {
        $location = $this->geocoding->locate(
            $site->facility_address
        );

        if (!$location) {
            throw new RuntimeException(
                'Alamat fasilitas Host tidak ditemukan.'
            );
        }

        // Pastikan hasil geocoding berada di wilayah pilot
        $addressData = $location['address'] ?? [];

        $locationText = mb_strtolower(implode(' ', [
            $location['display_name'] ?? '',
            $addressData['city'] ?? '',
            $addressData['municipality'] ?? '',
            $addressData['state'] ?? '',
        ]));

        if (
            !str_contains($locationText, 'semarang') ||
            !str_contains($locationText, 'jawa tengah')
        ) {
            throw new RuntimeException(
                'Lokasi fasilitas Host harus berada di wilayah Semarang, Jawa Tengah.'
            );
        }

        $site->latitude = $location['latitude'];
        $site->longitude = $location['longitude'];
        $site->save();

        return $location;
    }
}