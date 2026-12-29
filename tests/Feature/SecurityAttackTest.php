<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAttackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite' ||
            DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Pengujian wajib menggunakan SQLite memory.');
        }

        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed([UserSeeder::class, CategorySeeder::class, MenuSeeder::class]);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        // Six bounded attempts against a synthetic account in this isolated test.
        $payload = ['email' => 'audit-nonexisting@kantinku.test', 'password' => 'InvalidTestOnly!'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', $payload)->assertStatus(422);
        }

        $this->postJson('/api/auth/login', $payload)->assertStatus(429);
    }

    public function test_add_item_cannot_exceed_available_stock(): void
    {
        $user = User::where('email', 'susilawati@kantinku.test')->firstOrFail();
        Sanctum::actingAs($user);
        $menu = Menu::firstOrFail();
        $menu->update(['stock' => 2, 'is_available' => true]);

        $this->postJson('/api/orders', [
            'order_type' => 'take_away',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $item = $order->items()->firstOrFail();
        $url = "/api/orders/{$order->id}/items";

        $this->postJson($url, [
            'order_type' => 'take_away',
            'items' => [['menu_id' => $menu->id, 'quantity' => 3]],
        ])->assertStatus(422);

        $this->assertEquals(1, $item->fresh()->quantity);
        $this->assertEquals(1, $menu->fresh()->stock);

        // Legitimate replacement remains allowed and reserves the extra unit.
        $this->postJson($url, [
            'order_type' => 'take_away',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertOk();

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertEquals(0, $menu->fresh()->stock);
    }

    public function test_paid_order_items_cannot_be_removed(): void
    {
        $user = User::where('email', 'susilawati@kantinku.test')->firstOrFail();
        Sanctum::actingAs($user);
        $menus = Menu::query()->orderBy('id')->take(2)->get();
        $this->assertCount(2, $menus);

        foreach ($menus as $menu) {
            $menu->update(['stock' => 5, 'is_available' => true]);
        }

        $this->postJson('/api/orders', [
            'order_type' => 'take_away',
            'items' => $menus->map(fn ($menu) => [
                'menu_id' => $menu->id, 'quantity' => 1,
            ])->all(),
        ])->assertCreated();

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $menu = $menus->first();
        $item = $order->items()->where('menu_id', $menu->id)->firstOrFail();
        $url = "/api/orders/{$order->id}/items/{$item->id}";

        // Establish paid status directly as a test fixture, not an API bypass.
        $order->update(['status' => 'paid']);
        $this->deleteJson($url)->assertStatus(422);
        $this->assertEquals(2, $order->items()->count());
        $this->assertEquals(4, $menu->fresh()->stock);

        // A legitimate pending order may remove a non-last item.
        $order->update(['status' => 'pending']);
        $this->deleteJson($url)->assertOk();
        $this->assertEquals(1, $order->items()->count());
        $this->assertEquals(5, $menu->fresh()->stock);
    }
}
