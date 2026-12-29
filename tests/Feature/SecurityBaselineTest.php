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

class SecurityBaselineTest extends TestCase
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

    public function test_baseline_login_and_profile(): void
    {
        $credentials = [
            'email' => 'baseline-audit@kantinku.test',
            'password' => 'BaselineTestOnly123!',
        ];

        $this->postJson('/api/auth/register', $credentials + [
            'name' => 'Baseline Audit',
            'password_confirmation' => $credentials['password'],
        ])->assertCreated();

        $login = $this->postJson('/api/auth/login', $credentials)->assertOk();
        $token = $login->json('data.token');
        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()->assertJsonFragment(['email' => $credentials['email']]);
    }

    public function test_baseline_categories(): void
    {
        $this->getJson('/api/categories')->assertOk()
            ->assertJsonStructure(['status', 'message', 'data']);
    }

    public function test_baseline_menu_list_and_detail(): void
    {
        $menu = Menu::firstOrFail();
        $this->getJson('/api/menus')->assertOk()
            ->assertJsonStructure(['status', 'message', 'data']);
        $this->getJson("/api/menus/{$menu->slug}")->assertOk()
            ->assertJsonStructure(['status', 'message', 'data']);
    }

    public function test_baseline_create_order(): void
    {
        [$user, $menu] = $this->createOrderFixture();
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(1, $order->items()->firstOrFail()->quantity);
        $this->assertEquals(4, $menu->fresh()->stock);
        $this->assertEquals($menu->price, $order->total_price);
    }

    public function test_baseline_order_history_and_detail(): void
    {
        [$user, $menu] = $this->createOrderFixture();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->getJson('/api/orders')->assertOk()
            ->assertJsonFragment(['order_code' => $order->order_code]);
        $this->getJson("/api/orders/{$order->id}")->assertOk()
            ->assertJsonFragment(['order_code' => $order->order_code]);
    }

    private function createOrderFixture(): array
    {
        $user = User::where('email', 'susilawati@kantinku.test')->firstOrFail();
        Sanctum::actingAs($user);
        $menu = Menu::firstOrFail();
        $menu->update(['stock' => 5, 'is_available' => true]);

        $this->postJson('/api/orders', [
            'order_type' => 'take_away',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        return [$user, $menu];
    }
}
