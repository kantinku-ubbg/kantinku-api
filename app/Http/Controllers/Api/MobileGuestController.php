<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GuestOrderController;
use App\Models\DiningTable;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class MobileGuestController extends Controller
{
    public function tables()
    {
        return ApiResponse::success(
            DiningTable::where('is_active', true)
                ->orderBy('table_number')
                ->get(['id', 'table_number'])
        );
    }

    public function table(string $token)
    {
        $table = DiningTable::where('qr_token', $token)
            ->where('is_active', true)
            ->firstOrFail();

        return ApiResponse::success([
            'id' => $table->id,
            'table_number' => $table->table_number,
            'is_active' => true,
        ]);
    }

    public function checkout(Request $request, string $token)
    {
        $response = app(GuestOrderController::class)
            ->store($request, $token);

        return ApiResponse::created(
            $response->getData(true),
            'Pesanan berhasil dibuat.'
        );
    }

    public function generalCheckout(Request $request)
    {
        $response = app(GuestOrderController::class)
            ->general($request);

        return ApiResponse::created(
            $response->getData(true),
            'Pesanan berhasil dibuat.'
        );
    }
}