<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\HostSite;
use App\Services\HostSiteLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class HostSiteController extends Controller
{
    // Tampilkan Fasilitas Host
    public function show(Request $request): JsonResponse
    {
        $site = $request->user()->hostSites()->first();

        return response()->json([
            'success' => true,
            'site' => $site,
        ]);
    }

    // Simpan Fasilitas dan Periksa Lokasinya
    public function update(
        Request $request,
        HostSiteLocationService $locationService
    ): JsonResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'facility_address' => ['required', 'string', 'min:5', 'max:2000'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'weekly_capacity_kg' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
        ], [
            'name.required' => 'Nama fasilitas wajib diisi.',
            'facility_address.required' => 'Alamat fasilitas wajib diisi.',
            'city.required' => 'Kota wajib diisi.',
            'province.required' => 'Provinsi wajib diisi.',
            'weekly_capacity_kg.required' => 'Kapasitas mingguan wajib diisi.',
            'weekly_capacity_kg.gt' => 'Kapasitas harus lebih besar dari nol.',
        ]);

        $site = $request->user()->hostSites()->first();

        if (!$site) {
            $site = new HostSite();
            $site->user_id = $request->user()->id;
            $site->committed_weekly_capacity_kg = 0;
        }

        $addressChanged = $site->exists &&
            $site->facility_address !== $validated['facility_address'];

        $operationalDataChanged = !$site->exists ||
            $addressChanged ||
            $site->name !== $validated['name'] ||
            $site->city !== $validated['city'] ||
            $site->province !== $validated['province'] ||
            (float) $site->weekly_capacity_kg !==
                (float) $validated['weekly_capacity_kg'];

        if ($operationalDataChanged) {
            $site->is_active = false;
            $site->verification_status = 'pending';
            $site->verification_notes = null;
            $site->verified_at = null;
            $site->verified_by = null;

            if ($addressChanged) {
                $site->latitude = null;
                $site->longitude = null;
            }

            if ($site->exists) {
                $site->serviceZones()->update([
                    'is_active' => false,
                ]);
            }
        }

        if (!$site->exists || $addressChanged) {
            // Fasilitas baru atau pindah lokasi wajib diverifikasi ulang
            $site->latitude = null;
            $site->longitude = null;
            $site->is_active = false;

            if ($site->exists) {
                $site->serviceZones()->update([
                    'is_active' => false,
                ]);
            }
        }

        $site->name = $validated['name'];
        $site->facility_address = $validated['facility_address'];
        $site->city = $validated['city'];
        $site->province = $validated['province'];
        $site->weekly_capacity_kg = $validated['weekly_capacity_kg'];
        $site->save();

        try {
            $location = $locationService->locate($site);

            return response()->json([
                'success' => true,
                'message' => 'Data fasilitas tersimpan dan lokasi berhasil ditemukan. Fasilitas menunggu verifikasi operasional.',
                'site' => $site->fresh(),
                'location' => $location,
            ]);
        } catch (RuntimeException $error) {
            report($error);

            return response()->json([
                'success' => false,
                'code' => 'facility_location_failed',
                'message' => $error->getMessage(),
                'site' => $site->fresh(),
            ], 422);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'success' => false,
                'code' => 'facility_service_unavailable',
                'message' => 'Fasilitas tersimpan, tetapi pemeriksaan lokasi gagal. Silakan coba kembali.',
            ], 503);
        }
    }
}