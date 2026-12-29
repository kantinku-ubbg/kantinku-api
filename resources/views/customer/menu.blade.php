<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kantinku UBBG</title>
<link rel="stylesheet" href="{{ asset('css/kantinku.css') }}">
</head>
<body>

<header>
<div class="nav">
    <a href="/" class="brand">
        <span class="logo">K</span>
        <div>Kantinku<span class="orange">.</span>
        <small>KANTIN UBBG</small></div>
    </a>
    <a href="#cart" class="cart-link">
        Keranjang (<span id="count">0</span>)
    </a>
</div>
</header>
<div style="display:flex;justify-content:flex-end;padding:12px 3%">
    <a href="{{ route('customer.tracking') }}"
       style="background:#fff0e3;color:#ad4d13;padding:12px 20px;border-radius:12px;text-decoration:none;font-weight:bold">
        Lacak Pesanan
    </a>
</div>


<main>
<section class="hero hero-with-food">
    <div>
        <span class="tag">KANTINKU UBBG</span>
        <h1>Lapar? Pesan aja<br>di Kantinku!</h1>
        <p>Makanan favoritmu, tanpa ribet dan tanpa antre.</p>
        <a href="#catalog" class="hero-btn">Pesan Sekarang &rarr;</a>
    </div>
    <div class="hero-icon">&#127869;</div>
</section>

@isset($diningTable)
<div class="table-banner">
    <div>
        <small>LOKASI PEMESANAN</small>
        <h3>Meja {{ $diningTable->table_number }}</h3>
        <p>Pesanan akan diantarkan ke meja ini.</p>
    </div>
    <span class="table-active">Meja Aktif</span>
</div>
@endisset

<div class="layout">
<section id="catalog">
    <div class="heading">
        <div>
            <small class="orange">PILIH FAVORITMU</small>
            <h2>Daftar Menu</h2>
        </div>
        <span>{{ $menus->count() }} Menu</span>
    </div>

    <input type="search" id="search" placeholder="Cari makanan atau minuman...">

    <div class="categories">
        <button class="category active" data-category="all">Semua</button>
        @foreach($categories as $category)
        <button class="category" data-category="{{ $category->id }}">
            {{ $category->name }}
        </button>
        @endforeach
    </div>

    <div class="menu-grid">
        @foreach($menus as $menu)
        <article class="menu-card"
            data-category="{{ $menu->category_id }}"
            data-name="{{ strtolower($menu->name) }}">

            <div class="food-image{{ (!$menu->image_url && !file_exists(public_path("images/menus/".$menu->slug.".jpg"))) ? " has-catalog" : "" }}" data-slug="{{ $menu->slug }}">
                <span>&#127860;</span>
                @if($menu->image_url || file_exists(public_path("images/menus/".$menu->slug.".jpg")))
                <img src="{{ $menu->image_url ?: asset("images/menus/".$menu->slug.".jpg") }}"
                     alt="{{ $menu->name }}"
                     onerror="this.remove()">
                @endif
                <small class="stock">
                    {{ $menu->stock > 0 ? 'Tersedia' : 'Habis' }}
                </small>
            </div>

            <div class="menu-body">
                <small class="orange">{{ $menu->category->name }}</small>
                <h3>{{ $menu->name }}</h3>
                <p>{{ $menu->description }}</p>

                <div class="price-row">
                    <strong>Rp {{ number_format($menu->price,0,',','.') }}</strong>
                    <button class="add" data-id="{{ $menu->id }}"
                        @disabled($menu->stock <= 0)>+</button>
                </div>
            </div>
        </article>
        @endforeach
    </div>

    <p id="emptySearch" hidden>Menu tidak ditemukan.</p>
</section>

<aside id="cart">
    <h2>Pesanan Kamu</h2>
    <p class="muted">Pilih menu favoritmu.</p>
    <div id="cartItems"></div>
    <div class="total">
        <span>Total Pesanan</span>
        <strong id="total">Rp 0</strong>
    </div>
    <button id="checkout" disabled>Lanjut Pemesanan</button>
    <p class="note">Tidak perlu membuat akun pelanggan.</p>
</aside>
</div>
</main>

<footer>Kantinku UBBG &copy; {{ date('Y') }} | Foto menu merupakan ilustrasi.</footer>

<script>
window.menuData = {{ Illuminate\Support\Js::from(
    $menus->map->only(['id','name','price','stock'])->values()
) }};
</script>
<script src="{{ asset('js/kantinku.js') }}"></script>
<dialog id="guestCheckout" class="checkout-dialog">

    <div class="checkout-header">
        <h2>Konfirmasi Pesanan</h2>
        <button type="button" id="closeCheckout">&times;</button>
    </div>

    <form id="guestOrderForm">

        <label for="customerName">Nama Pelanggan</label>
        <input id="customerName" maxlength="100"
               placeholder="Masukkan nama kamu" required>

        @isset($diningTable)

            <div class="checkout-table">
                Makan di tempat - Meja {{ $diningTable->table_number }}
            </div>
            <input id="orderType" type="hidden" value="dine_in">

        @else

            <label for="orderType">Tipe Pesanan</label>

            <select id="orderType" required>
                <option value="dine_in">Makan di Tempat</option>
                <option value="take_away">Bawa Pulang</option>
            </select>

            <div id="tableSelectGroup">

                <label for="tableId">Nomor Meja</label>

                <select id="tableId" required>
                    <option value="">Pilih nomor meja</option>

                    @foreach($availableTables ?? [] as $table)
                        <option value="{{ $table->id }}">
                            Meja {{ $table->table_number }}
                        </option>
                    @endforeach

                </select>

            </div>

        @endisset

        <label for="orderNote">Catatan Pesanan (opsional)</label>
        <textarea id="orderNote" maxlength="255"
                  placeholder="Contoh: sambal dipisah"></textarea>

        <div class="total">
            <span>Total Pesanan</span>
            <strong id="checkoutTotal">Rp 0</strong>
        </div>

        <button type="submit" id="submitOrder">
            Konfirmasi Pesanan
        </button>

        <p id="checkoutMessage" role="status"></p>

    </form>
</dialog>

<script>
window.guestCheckoutConfig = {
    url: {{ Illuminate\Support\Js::from(
        isset($diningTable)
            ? route('customer.checkout', ['token' => $diningTable->qr_token], false)
            : route('customer.general.checkout', [], false)
    ) }},
    csrf: {{ Illuminate\Support\Js::from(csrf_token()) }},
    fixedTable: {{ isset($diningTable) ? 'true' : 'false' }}
};
</script>

<script src="{{ asset('js/guest-checkout.js') }}"></script>

</body>
</html>
