<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    // Tampilkan Status Langganan Restaurant
    public function index(Request $request): JsonResponse
    {
        $profile = RestaurantProfile::query()
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$profile) {
            return response()->json([
                'success' => false,
                'code' => 'profile_required',
                'message' => 'Lengkapi profil usaha terlebih dahulu.',
                'subscription' => null,
            ], 422);
        }

        $subscription = Subscription::query()
            ->with([
                'plan',
                'hostSite',
                'serviceZone',
            ])
            ->where('restaurant_profile_id', $profile->id)
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'subscription' => $subscription,
        ]);
    }

    // Ajukan Paket
    public function store(
        Request $request,
        SubscriptionService $service
    ): JsonResponse {
        $validated = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],
            'terms_accepted' => [
                'required',
                'accepted',
            ],
        ], [
            'plan_id.required' => 'Pilih paket yang ingin diajukan.',
            'terms_accepted.accepted' => 'Persetujuan ketentuan layanan wajib diberikan.',
        ]);

        $subscription = $service->request(
            $request->user(),
            (int) $validated['plan_id']
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan paket berhasil dikirim dan menunggu persetujuan operator MAGGORA.',
            'subscription' => $subscription,
        ], 201);
    }

    // Batalkan Pengajuan
    public function cancel(
        Request $request,
        int $subscription,
        SubscriptionService $service
    ): JsonResponse {
        $result = $service->cancel(
            $request->user(),
            $subscription
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil dibatalkan. Kapasitas Host telah dikembalikan.',
            'subscription' => $result,
        ]);
    }
}