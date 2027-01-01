<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\PlanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CapacityController extends Controller
{
    // Periksa Kapasitas untuk Paket Tertentu
    public function check(
        Request $request,
        PlanAvailabilityService $availability
    ): JsonResponse {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $profile = $request->user()->restaurantProfile;

        if (!$profile) {
            return response()->json([
                'success' => false,
                'code' => 'profile_required',
                'message' => 'Lengkapi profil usaha terlebih dahulu.',
            ], 422);
        }

        $plan = Plan::findOrFail($validated['plan_id']);

        $result = $availability->check($profile, $plan);

        return response()->json([
            'success' => true,
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
            ],
            ...$result,
        ]);
    }
}