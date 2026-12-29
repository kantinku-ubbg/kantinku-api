<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuestOrderController extends Controller
{
    public function store(Request $request, string $token)
    {
        $table = DiningTable::where('qr_token', $token)
            ->where('is_active', true)
            ->firstOrFail();

        return $this->createOrder($request, $table, $token);
    }

    public function general(Request $request)
    {
        return $this->createOrder($request, null, 'general');
    }

    private function createOrder(
        Request $request,
        ?DiningTable $fixedTable,
        string $scope
    ) {
        $rules = [
            'customer_name' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
            'checkout_key' => ['required', 'regex:/^[a-f0-9]{32}$/'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.menu_id' => [
                'required', 'integer', 'distinct', 'exists:menus,id'
            ],
            'items.*.quantity' => [
                'required', 'integer', 'min:1', 'max:20'
            ],
        ];

        if (!$fixedTable) {
            $rules['order_type'] = ['required', 'in:dine_in,take_away'];
            $rules['dining_table_id'] = [
                'nullable',
                'required_if:order_type,dine_in',
                'prohibited_if:order_type,take_away',
                'integer',
                'exists:dining_tables,id',
            ];
        }

        $data = $request->validate($rules);

        $type = $fixedTable ? 'dine_in' : $data['order_type'];

        $tableId = $fixedTable?->id ??
            ($type === 'dine_in' ? $data['dining_table_id'] : null);

        $code = 'WEB-'.strtoupper(substr(
            hash('sha256', $scope.':'.$data['checkout_key']),
            0,
            16
        ));

        $order = DB::transaction(function () use (
            $data, $code, $tableId, $type
        ) {

            $inserted = DB::table('orders')->insertOrIgnore([
                'order_code' => $code,
                'user_id' => null,
                'customer_name' => $data['customer_name'],
                'dining_table_id' => $tableId,
                'order_type' => $type,
                'status' => 'pending',
                'total_price' => 0,
                'note' => $data['note'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $order = Order::where('order_code', $code)->firstOrFail();

            abort_unless(
                $order->user_id === null &&
                $order->dining_table_id == $tableId &&
                $order->order_type === $type,
                409
            );

            if (!$inserted) {
                return $order;
            }

            if ($tableId && !DiningTable::whereKey($tableId)
                ->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'dining_table_id' => 'Meja tidak aktif.'
                ]);
            }

            $total = 0;

            foreach (collect($data['items'])->sortBy('menu_id') as $item) {

                $quantity = (int) $item['quantity'];

                $menu = Menu::whereKey($item['menu_id'])
                    ->where('is_available', true)
                    ->whereHas('category', fn ($q) =>
                        $q->where('is_active', true))
                    ->lockForUpdate()
                    ->first();

                if (!$menu) {
                    throw ValidationException::withMessages([
                        'items' => 'Menu tidak tersedia.'
                    ]);
                }

                $updated = Menu::whereKey($menu->id)
                    ->where('stock', '>=', $quantity)
                    ->where('is_available', true)
                    ->decrement('stock', $quantity);

                if (!$updated) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$menu->name.' tidak mencukupi.'
                    ]);
                }

                $subtotal = $menu->price * $quantity;

                $order->items()->create([
                    'menu_id' => $menu->id,
                    'quantity' => $quantity,
                    'price' => $menu->price,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $order->update(['total_price' => $total]);

            return $order;

        }, 3);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'order_code' => $order->order_code,
            'total_price' => $order->total_price,
            'order_type' => $order->order_type,
            'table_number' => $tableId
                ? DiningTable::find($tableId)?->table_number
                : null,
        ]);
    }
}