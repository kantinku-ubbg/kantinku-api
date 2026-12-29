<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class WebAdminController extends Controller
{
    public const TRANSITIONS = [
        'pending' => ['paid', 'cancelled'],
        'paid' => ['preparing', 'cancelled'],
        'preparing' => ['ready'],
        'ready' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function login()
    {
        if (Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin',
        ])) {
            return back()->withErrors([
                'email' => 'Email atau password admin tidak sesuai.'
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function dashboard(Request $request)
    {
        $tab = $request->query('tab', 'orders');

        if (!in_array($tab, ['orders', 'menus', 'tables'], true)) {
            $tab = 'orders';
        }

        $status = $request->query('status');

        $orders = Order::with(['items.menu', 'user'])
            ->when(in_array($status, Order::STATUSES, true),
                fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->simplePaginate(20)
            ->withQueryString();

        $menus = Menu::with('category')->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $tables = DiningTable::orderBy('table_number')->get();
        $tableNumbers = $tables->pluck('table_number', 'id');

        $stats = [
            'orders' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'menus' => Menu::count(),
            'tables' => DiningTable::where('is_active', true)->count(),
            'revenue' => Order::where('status', 'completed')->sum('total_price'),
        ];

        $transitions = self::TRANSITIONS;

        $qrBase = $request->query(
            'qr_base',
            'http://10.140.167.209:8000'
        );

        if (!is_string($qrBase) ||
            !filter_var($qrBase, FILTER_VALIDATE_URL)) {
            $qrBase = $request->root();
        }

        return view('admin.dashboard', compact(
            'tab', 'orders', 'menus', 'categories',
            'tables', 'tableNumbers', 'stats',
            'transitions', 'qrBase', 'status'
        ));
    }

    public function changeStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', 'in:paid,preparing,ready,completed,cancelled']
        ]);

        $next = $data['status'];
        $old = $order->status;

        if (!in_array($next, self::TRANSITIONS[$old] ?? [], true)) {
            return back()->withErrors([
                'status' => 'Perubahan status tidak diizinkan.'
            ]);
        }

        DB::transaction(function () use ($order, $old, $next) {

            $updated = Order::whereKey($order->id)
                ->where('status', $old)
                ->update(['status' => $next]);

            if (!$updated) {
                throw ValidationException::withMessages([
                    'status' => 'Status sudah berubah. Muat ulang halaman.'
                ]);
            }

            if ($next === 'cancelled') {
                foreach ($order->items()->orderBy('menu_id')->get() as $item) {
                    Menu::whereKey($item->menu_id)
                        ->increment('stock', $item->quantity);
                }
            }

        }, 3);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function saveMenu(Request $request, ?Menu $menu = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'image_url' => ['nullable', 'url:http,https', 'max:1000'],
        ]);

        $slug = Str::slug($data['name']);

        if (!$slug || Menu::where('slug', $slug)
            ->when($menu, fn ($q) => $q->where('id', '!=', $menu->id))
            ->exists()) {
            return back()->withErrors([
                'name' => 'Nama menu tidak valid atau sudah digunakan.'
            ]);
        }

        $data['slug'] = $slug;
        $data['is_available'] = $request->boolean('is_available');

        if ($menu) {
            $menu->update($data);
        } else {
            Menu::create($data);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'menus'])
            ->with('success', 'Menu berhasil disimpan.');
    }

    public function addTable(Request $request)
    {
        $data = $request->validate([
            'table_number' => ['required', 'string', 'max:30', 'unique:dining_tables,table_number']
        ]);

        DiningTable::create([
            'table_number' => $data['table_number'],
            'qr_token' => Str::random(48),
            'is_active' => true,
        ]);

        return back()->with('success', 'Meja berhasil ditambahkan.');
    }

    public function toggleTable(DiningTable $table)
    {
        $table->update([
            'is_active' => !$table->is_active
        ]);

        return back()->with('success', 'Status meja berhasil diperbarui.');
    }

    public function qr(Request $request, DiningTable $table)
    {
        $data = $request->validate([
            'base' => ['required', 'url:http,https', 'max:500']
        ]);

        $url = rtrim($data['base'], '/').'/meja/'.$table->qr_token;

        $qr = new QrCode(
            data: $url,
            size: 320,
            margin: 20
        );

        $result = (new SvgWriter())->write($qr);

        return response($result->getString(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}