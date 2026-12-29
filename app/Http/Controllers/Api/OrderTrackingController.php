<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderTrackingController extends Controller
{
    public function track(Request $request)
    {
        $code = $request->input('order_code');

        if (is_string($code)) {
            $code = strtoupper(trim($code));
        }

        $validator = Validator::make(
            ['order_code' => $code],
            [
                'order_code' => [
                    'required',
                    'string',
                    'regex:/\AWEB-[A-F0-9]{16}\z/'
                ],
            ]
        );

        if ($validator->fails()) {
            return ApiResponse::error(
                'Format kode pesanan tidak valid.',
                422,
                $validator->errors()
            )->header('Cache-Control', 'no-store, private');
        }

        $order = Order::query()
            ->whereNull('user_id')
            ->where('order_code', $code)
            ->first(['order_code', 'status']);

        if (!$order) {
            return ApiResponse::error(
                'Pesanan tidak ditemukan.',
                404
            )->header('Cache-Control', 'no-store, private');
        }

        return ApiResponse::success([
            'order_code' => $order->order_code,
            'order_status' => $order->status,
        ], 'Pesanan ditemukan.')
            ->header('Cache-Control', 'no-store, private');
    }
}
