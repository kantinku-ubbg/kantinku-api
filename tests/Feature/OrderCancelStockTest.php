<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderCancelStockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (
            DB::connection()->getDriverName() !== 'sqlite' ||
            DB::connection()->getDatabaseName() !== ':memory:'
        ) {
            throw new \RuntimeException('Pengujian wajib menggunakan database memory.');
        }

        $this->artisan('migrate:fresh')->assertExitCode(0);

        $this->seed([
            UserSeeder::class,
            CategorySeeder::class,
            MenuSeeder::class,
        ]);
    }

    public function test_cancelled_order_restores_stock_only_once(): void
    {
        $user = User::where('email', 'susilawati@kantinku.test')->firstOrFail();

        Sanctum::actingAs($user);

        $menu = Menu::firstOrFail();
        $menu->update([
            'stock' => 2,
            'is_available' => true,
        ]);

        $this->postJson('/api/orders', [
            'order_type' => 'take_away',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 1],
            ],
        ])->assertCreated();

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $item = $order->items()->firstOrFail();

        $this->assertEquals(1, $menu->fresh()->stock);

        $this->patchJson("/api/orders/{$order->id}/cancel")
            ->assertOk();

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(2, $menu->fresh()->stock);

        $this->patchJson("/api/orders/{$order->id}/cancel")
            ->assertStatus(422);

        $this->assertEquals(2, $menu->fresh()->stock);
    }
}