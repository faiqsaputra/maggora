<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Services\ServiceAreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ServiceAreaController extends Controller
{
    // Periksa Jangkauan Layanan
    public function check(
        Request $request,
        ServiceAreaService $service
    ): JsonResponse {
        $profile = $request->user()->restaurantProfile;

        if (!$profile) {
            return response()->json([
                'success' => false,
                'code' => 'profile_required',
                'message' => 'Lengkapi profil usaha sebelum memeriksa zona layanan.',
            ], 422);
        }

        try {
            return response()->json(
                $service->check($profile)
            );
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'success' => false,
                'code' => 'location_service_unavailable',
                'message' => 'Pemeriksaan lokasi gagal. Silakan coba kembali.',
            ], 503);
        }
    }
}