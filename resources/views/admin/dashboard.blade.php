<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin - Kantinku</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>

<aside class="sidebar">
    <div class="brand">Kantinku<span>.</span></div>
    <p class="side-label">ADMIN PANEL</p>

    <nav>
        <a class="{{ $tab === 'orders' ? 'active' : '' }}"
           href="{{ route('admin.dashboard', ['tab'=>'orders']) }}">
            Pesanan Masuk
        </a>

        <a class="{{ $tab === 'menus' ? 'active' : '' }}"
           href="{{ route('admin.dashboard', ['tab'=>'menus']) }}">
            Kelola Menu
        </a>

        <a class="{{ $tab === 'tables' ? 'active' : '' }}"
           href="{{ route('admin.dashboard', ['tab'=>'tables']) }}">
            Meja dan QR Code
        </a>

        <a href="/" target="_blank">Website Pelanggan</a>
    </nav>

    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button class="logout">Keluar</button>
    </form>
</aside>

<main class="main">

    <header class="topbar">
        <div>
            <p class="muted">Dashboard Admin</p>
            <h1>Pengelolaan Kantinku</h1>
        </div>
        <div class="admin-name">{{ auth()->user()->name }}</div>
    </header>

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <section class="stats">

        <div class="stat">
            <small>Total Pesanan</small>
            <strong>{{ $stats['orders'] }}</strong>
        </div>

        <div class="stat">
            <small>Menunggu Pembayaran</small>
            <strong>{{ $stats['pending'] }}</strong>
        </div>

        <div class="stat">
            <small>Jumlah Menu</small>
            <strong>{{ $stats['menus'] }}</strong>
        </div>

        <div class="stat">
            <small>Meja Aktif</small>
            <strong>{{ $stats['tables'] }}</strong>
        </div>

        <div class="stat revenue">
            <small>Pendapatan Pesanan Selesai</small>
            <strong>Rp {{ number_format($stats['revenue'],0,',','.') }}</strong>
        </div>
    </section>

    @if($tab === 'orders')

    <section class="panel">
        <div class="panel-heading">
            <h2>Daftar Pesanan</h2>

            <form method="GET">
                <input type="hidden" name="tab" value="orders">
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\Order::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>
                            {{ ucfirst($s) }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Meja</th>
                    <th>Menu</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>
                        <strong>{{ $order->order_code }}</strong>
                        <small>{{ $order->created_at?->format('d/m/Y') }}</small>
                    </td>
                    <td>{{ $order->customer_name ?? $order->user?->name ?? 'Pelanggan' }}</td>
                    <td>{{ $tableNumbers[$order->dining_table_id] ?? '-' }}</td>
                    <td>
                        @foreach($order->items as $item)
                            <div>{{ $item->quantity }}x {{ $item->menu?->name }}</div>
                        @endforeach
                        @if($order->note)
                            <small>Catatan: {{ $order->note }}</small>
                        @endif
                    </td>
                    <td>Rp {{ number_format($order->total_price,0,',','.') }}</td>
                    <td>
                        <span class="status {{ $order->status }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </td>
                    <td>
                        @if(!empty($transitions[$order->status]))
                            <form method="POST"
                                  action="{{ route('admin.orders.status', $order) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" required>
                                    @foreach($transitions[$order->status] as $next)
                                        <option value="{{ $next }}">
                                            {{ ucfirst($next) }}
                                        </option>
                                    @endforeach
                                </select>
                                <button class="primary small">Simpan</button>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>

        <div class="pagination">
            @if($orders->previousPageUrl())
                <a href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if($orders->nextPageUrl())
                <a href="{{ $orders->nextPageUrl() }}">Selanjutnya</a>
            @endif
        </div>

    </section>

    @elseif($tab === 'menus')

    <section class="panel">
        <h2>Kelola Menu</h2>

        <div class="menu-admin-grid">

        @foreach(collect([null])->concat($menus) as $m)

        <form class="edit-card" method="POST"
              action="{{ $m ? route('admin.menus.update', ['menu'=>$m->id]) : route('admin.menus.create') }}">

            @csrf

            @if($m)
                @method('PUT')
            @endif

            <h3>{{ $m?->name ?? 'Tambah Menu Baru' }}</h3>

            <label>Nama Menu</label>
            <input name="name" value="{{ $m?->name }}" required>

            <label>Kategori</label>
            <select name="category_id" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected($m?->category_id == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <label>Deskripsi</label>
            <textarea name="description">{{ $m?->description }}</textarea>

            <label>Harga</label>
            <input name="price" type="number" min="1"
                   value="{{ $m?->price }}" required>

            <label>Stok</label>
            <input name="stock" type="number" min="0"
                   value="{{ $m?->stock ?? 0 }}" required>

            <label>URL Foto (opsional)</label>
            <input name="image_url" type="url"
                   value="{{ $m?->image_url }}">

            <label class="check">
                <input type="checkbox" name="is_available" value="1"
                       @checked($m?->is_available ?? true)>
                Menu tersedia
            </label>

            <button class="primary full">Simpan Menu</button>

        </form>

        @endforeach
        </div>

    </section>

    @elseif($tab === 'tables')

    <section class="panel">

        <h2>Kelola Meja dan QR Code</h2>

        <form class="inline-form" method="POST"
              action="{{ route('admin.tables.create') }}">
            @csrf
            <input name="table_number"
                   placeholder="Nomor meja baru" required>
            <button class="primary">Tambah Meja</button>
        </form>

        <form class="inline-form" method="GET">
            <input type="hidden" name="tab" value="tables">
            <input name="qr_base" type="url"
                   value="{{ $qrBase }}" required>
            <button class="primary">Perbarui Alamat QR</button>
        </form>

                <div class="universal-qr">

            <div class="qr-brand">
                Kantinku<span>.</span>
            </div>

            <p>KANTIN UBBG</p>

            <h2>SCAN UNTUK PESAN</h2>

            <img src="{{ route('admin.qr.general', ['base'=>$qrBase]) }}"
                 alt="QR Code Umum Kantinku">

            <p>Satu QR Code untuk seluruh pembeli.</p>

            <a class="primary"
               href="{{ route('admin.qr.general', ['base'=>$qrBase]) }}"
               download="QR-Kantinku.svg">
                Unduh QR Code Kantinku
            </a>

        </div>

        <h2>Daftar Meja</h2>

        <div class="qr-grid">

        @foreach($tables as $table)
            <article class="qr-card">
                <h3>Meja {{ $table->table_number }}</h3>

                <span class="status {{ $table->is_active ? 'completed' : 'cancelled' }}">
                    {{ $table->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>



                <form method="POST"
                      action="{{ route('admin.tables.toggle', $table) }}">
                    @csrf
                    @method('PATCH')
                    <button class="secondary full">
                        {{ $table->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>
            </article>
        @endforeach

        </div>

    </section>

    @endif

</main>

</body>
</html>
