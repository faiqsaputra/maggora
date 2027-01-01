<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleDashboardController extends Controller
{
    // Dashboard Restaurant
    public function restaurant(Request $request): JsonResponse
    {
        return $this->response(
            $request,
            'restaurant',
            'Dashboard Restaurant berhasil dimuat.'
        );
    }

    // Dashboard Collector
    public function collector(Request $request): JsonResponse
    {
        return $this->response(
            $request,
            'collector',
            'Dashboard Collector berhasil dimuat.'
        );
    }

    // Dashboard Host
    public function host(Request $request): JsonResponse
    {
        return $this->response(
            $request,
            'host',
            'Dashboard Host berhasil dimuat.'
        );
    }

    // Dashboard Offtaker
    public function offtaker(Request $request): JsonResponse
    {
        return $this->response(
            $request,
            'offtaker',
            'Dashboard Offtaker berhasil dimuat.'
        );
    }

    // Respons Dashboard
    private function response(
        Request $request,
        string $role,
        string $message
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'role' => $role,
            'user' => $request->user()->only([
                'id',
                'name',
                'email',
                'role',
            ]),
        ]);
    }
}