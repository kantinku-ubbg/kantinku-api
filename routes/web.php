<?php

use Illuminate\Support\Facades\Route;
use App\Models\Menu;
use App\Models\Category;

Route::get('/', function () {
    $categories = Category::where('is_active', true)->get();

    $menus = Menu::with('category')
        ->where('is_available', true)
        ->whereHas('category', fn ($q) => $q->where('is_active', true))
        ->orderBy('name')->get();

    $availableTables = \App\Models\DiningTable::where('is_active', true)
        ->orderBy('table_number')->get();

    return view('customer.menu', compact('categories', 'menus', 'availableTables'));
})->name('customer.menu');

Route::get('/meja/{token}', function (string $token) {

    $diningTable = \App\Models\DiningTable::where('qr_token', $token)
        ->where('is_active', true)
        ->firstOrFail();

    $categories = \App\Models\Category::where('is_active', true)
        ->get();

    $menus = \App\Models\Menu::with('category')
        ->where('is_available', true)
        ->whereHas('category', fn ($q) => $q->where('is_active', true))
        ->orderBy('name')
        ->get();

    return view('customer.menu', compact(
        'categories',
        'menus',
        'diningTable'
    ));

})->name('customer.table');



Route::post('/meja/{token}/checkout', [
    \App\Http\Controllers\GuestOrderController::class,
    'store'
])->middleware('throttle:20,1')->name('customer.checkout');


Route::get('/admin/login', [
    \App\Http\Controllers\WebAdminController::class,
    'login'
])->name('login');

Route::post('/admin/login', [
    \App\Http\Controllers\WebAdminController::class,
    'authenticate'
])->middleware('throttle:5,1')->name('admin.login.submit');

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::get('/', [
            \App\Http\Controllers\WebAdminController::class,
            'dashboard'
        ])->name('dashboard');

        Route::post('/logout', [
            \App\Http\Controllers\WebAdminController::class,
            'logout'
        ])->name('logout');

        Route::patch('/orders/{order}/status', [
            \App\Http\Controllers\WebAdminController::class,
            'changeStatus'
        ])->name('orders.status');

        Route::post('/menus', [
            \App\Http\Controllers\WebAdminController::class,
            'saveMenu'
        ])->name('menus.create');

        Route::put('/menus/{menu:id}', [
            \App\Http\Controllers\WebAdminController::class,
            'saveMenu'
        ])->name('menus.update');

        Route::post('/tables', [
            \App\Http\Controllers\WebAdminController::class,
            'addTable'
        ])->name('tables.create');

        Route::patch('/tables/{table}/toggle', [
            \App\Http\Controllers\WebAdminController::class,
            'toggleTable'
        ])->name('tables.toggle');

        Route::get('/tables/{table}/qr', [
            \App\Http\Controllers\WebAdminController::class,
            'qr'
        ])->name('tables.qr');
    });


Route::get('/pesan', function () {
    return redirect()->route('customer.menu');
})->name('customer.general');

Route::post('/checkout', [
    \App\Http\Controllers\GuestOrderController::class,
    'general'
])->middleware('throttle:20,1')->name('customer.general.checkout');


Route::get('/admin/qr-umum', function (
    \Illuminate\Http\Request $request
) {

    $data = $request->validate([
        'base' => ['required', 'url:http,https', 'max:500']
    ]);

    $url = rtrim($data['base'], '/').'/pesan';

    $qr = new \Endroid\QrCode\QrCode(
        data: $url,
        size: 500,
        margin: 25
    );

    $result = (new \Endroid\QrCode\Writer\SvgWriter())->write($qr);

    return response($result->getString(), 200, [
        'Content-Type' => 'image/svg+xml',
        'Cache-Control' => 'no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);

})->middleware(['auth', 'admin'])->name('admin.qr.general');

Route::view('/lacak-pesanan', 'customer.tracking')
    ->name('customer.tracking');
