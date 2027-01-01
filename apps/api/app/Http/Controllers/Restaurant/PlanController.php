<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Services\PlanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    // Tampilkan Paket yang Tersedia
    public function index(
        Request $request,
        PlanAvailabilityService $availability
    ): JsonResponse {
        $profile = $request->user()->restaurantProfile;

        if (!$profile) {
            return response()->json([
                'success' => false,
                'code' => 'profile_required',
                'message' => 'Lengkapi profil usaha terlebih dahulu.',
                'packages' => [],
            ], 422);
        }

        return response()->json(
            $availability->catalog($profile)
        );
    }
}