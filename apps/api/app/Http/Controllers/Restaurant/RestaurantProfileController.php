<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\RestaurantProfileRequest;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantProfileController extends Controller
{
    // Ambil Profil Restaurant
    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->restaurantProfile;

        return response()->json([
            'success' => true,
            'has_profile' => $profile !== null,
            'profile' => $this->formatProfile($profile),
        ]);
    }

    // Simpan atau Perbarui Profil
    public function update(RestaurantProfileRequest $request): JsonResponse
    {
        $data = $request->validated();

        $profile = $request->user()
            ->restaurantProfile()
            ->firstOrNew();

        $profile->business_name = $data['business_name'];
        $profile->business_type = $data['business_type'];
        $profile->phone = $data['phone'];
        $profile->business_address = $data['business_address'];
        $profile->pickup_address = $data['pickup_address'];
        $profile->estimated_daily_waste_kg = $data['estimated_daily_waste_kg'];

        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil Restaurant berhasil disimpan.',
            'has_profile' => true,
            'profile' => $this->formatProfile($profile),
        ]);
    }

    // Format Respons Profil
    private function formatProfile(?RestaurantProfile $profile): ?array
    {
        if (!$profile) {
            return null;
        }

        return [
            'id' => $profile->id,
            'business_name' => $profile->business_name,
            'business_type' => $profile->business_type,
            'phone' => $profile->phone,
            'business_address' => $profile->business_address,
            'pickup_address' => $profile->pickup_address,
            'estimated_daily_waste_kg' => (float) $profile->estimated_daily_waste_kg,
            'created_at' => $profile->created_at,
            'updated_at' => $profile->updated_at,
        ];
    }
}