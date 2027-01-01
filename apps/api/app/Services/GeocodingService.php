<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class GeocodingService
{
    private const CACHE_NOT_FOUND = 'not_found';

    private const CACHE_DURATION_DAYS = 30;

    private const NOT_FOUND_CACHE_DURATION_DAYS = 1;

    private const REQUEST_INTERVAL_SECONDS = 1.05;

    // Ubah Alamat Menjadi Koordinat
    public function locate(string $address): ?array
    {
        $query = $this->buildQuery($address);

        $cacheKey = 'geocoding:'.hash(
            'sha256',
            mb_strtolower($query)
        );

        $cached = $this->getCachedLocation($cacheKey);

        if ($cached['hit']) {
            return $cached['location'];
        }

        try {
            return Cache::lock('nominatim:request-lock', 30)->block(
                20,
                function () use ($query, $cacheKey) {
                    // Periksa kembali cache setelah memperoleh lock
                    $cached = $this->getCachedLocation($cacheKey);

                    if ($cached['hit']) {
                        return $cached['location'];
                    }

                    return $this->requestLocation($query, $cacheKey);
                }
            );
        } catch (ConnectionException $error) {
            throw new RuntimeException(
                'Tidak dapat terhubung ke layanan pencarian lokasi.',
                previous: $error
            );
        }
    }

    // Normalisasi Alamat Pencarian
    private function buildQuery(string $address): string
    {
        $address = trim(preg_replace('/\s+/u', ' ', $address) ?? '');

        if ($address === '') {
            throw new InvalidArgumentException(
                'Alamat penjemputan tidak boleh kosong.'
            );
        }

        // Hapus bagian alamat yang kosong dan duplikat
        $parts = array_filter(
            array_map('trim', explode(',', $address))
        );

        $uniqueParts = [];
        $seenParts = [];

        foreach ($parts as $part) {
            $normalizedPart = mb_strtolower($part);

            if (isset($seenParts[$normalizedPart])) {
                continue;
            }

            $seenParts[$normalizedPart] = true;
            $uniqueParts[] = $part;
        }

        $query = implode(', ', $uniqueParts);
        $normalizedQuery = mb_strtolower($query);

        // Tambahkan konteks wilayah yang belum tersedia
        if (!preg_match('/\bsemarang\b/u', $normalizedQuery)) {
            $uniqueParts[] = 'Semarang';
            $normalizedQuery .= ', semarang';
        }

        if (!str_contains($normalizedQuery, 'jawa tengah')) {
            $uniqueParts[] = 'Jawa Tengah';
            $normalizedQuery .= ', jawa tengah';
        }

        if (!str_contains($normalizedQuery, 'indonesia')) {
            $uniqueParts[] = 'Indonesia';
        }

        return implode(', ', $uniqueParts);
    }

    // Ambil Hasil dari Cache
    private function getCachedLocation(string $cacheKey): array
    {
        if (!Cache::has($cacheKey)) {
            return [
                'hit' => false,
                'location' => null,
            ];
        }

        $cached = Cache::get($cacheKey);

        if ($cached === self::CACHE_NOT_FOUND) {
            return [
                'hit' => true,
                'location' => null,
            ];
        }

        if (
            is_array($cached) &&
            isset($cached['latitude'], $cached['longitude']) &&
            is_numeric($cached['latitude']) &&
            is_numeric($cached['longitude'])
        ) {
            return [
                'hit' => true,
                'location' => $cached,
            ];
        }

        // Hapus data cache yang formatnya tidak valid
        Cache::forget($cacheKey);

        return [
            'hit' => false,
            'location' => null,
        ];
    }

    // Kirim Permintaan ke Nominatim
    private function requestLocation(string $query, string $cacheKey): ?array
    {
        $url = config('services.nominatim.url');
        $userAgent = trim((string) config('services.nominatim.user_agent'));

        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException(
                'URL layanan geocoding belum dikonfigurasi dengan benar.'
            );
        }

        if ($userAgent === '') {
            throw new RuntimeException(
                'Identitas layanan geocoding belum dikonfigurasi.'
            );
        }

        $this->waitForRateLimit();

        // Simpan waktu permintaan untuk membatasi request berikutnya
        Cache::put(
            'nominatim:last-request-at',
            microtime(true),
            now()->addMinutes(2)
        );

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept-Language' => 'id,en',
            ])
                ->connectTimeout(5)
                ->timeout(12)
                ->get($url, [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'countrycodes' => 'id',
                    'limit' => 1,
                ]);
        } catch (ConnectionException $error) {
            throw $error;
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Layanan pencarian lokasi sedang tidak tersedia. Kode HTTP: '.$response->status()
            );
        }

        $results = $response->json();

        $result = is_array($results)
            ? ($results[0] ?? null)
            : null;

        if (
            !is_array($result) ||
            !isset($result['lat'], $result['lon']) ||
            !is_numeric($result['lat']) ||
            !is_numeric($result['lon'])
        ) {
            $this->cacheNotFound($cacheKey);

            return null;
        }

        $latitude = (float) $result['lat'];
        $longitude = (float) $result['lon'];

        // Pastikan koordinat berada dalam rentang geografis yang valid
        if (
            $latitude < -90 ||
            $latitude > 90 ||
            $longitude < -180 ||
            $longitude > 180
        ) {
            throw new RuntimeException(
                'Layanan geocoding mengembalikan koordinat yang tidak valid.'
            );
        }

        $location = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'display_name' => $result['display_name'] ?? $query,
            'address' => $result['address'] ?? [],
        ];

        Cache::put(
            $cacheKey,
            $location,
            now()->addDays(self::CACHE_DURATION_DAYS)
        );

        return $location;
    }

    // Batasi Permintaan Nominatim
    private function waitForRateLimit(): void
    {
        $lastRequest = Cache::get('nominatim:last-request-at');

        if ($lastRequest === null) {
            return;
        }

        $elapsed = microtime(true) - (float) $lastRequest;

        $remaining = self::REQUEST_INTERVAL_SECONDS - $elapsed;

        if ($remaining > 0) {
            usleep((int) ceil($remaining * 1_000_000));
        }
    }

    // Simpan Hasil Pencarian yang Tidak Ditemukan
    private function cacheNotFound(string $cacheKey): void
    {
        Cache::put(
            $cacheKey,
            self::CACHE_NOT_FOUND,
            now()->addDays(self::NOT_FOUND_CACHE_DURATION_DAYS)
        );
    }
}