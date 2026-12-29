<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak Pesanan - Kantinku UBBG</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:Arial,sans-serif;background:#faf7f2;color:#25211e}
        .header{background:#fff;padding:20px 5%;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #eee}
        .brand{font-size:26px;font-weight:900;color:#e66a12}
        .back{color:#ad4d13;text-decoration:none;font-weight:bold}
        .container{max-width:620px;margin:45px auto;padding:0 20px}
        .hero{background:linear-gradient(120deg,#c44b0e,#fb963b);color:white;padding:35px;border-radius:24px}
        .hero h1{margin:0 0 12px;font-size:32px}
        .hero p{line-height:1.5;margin:0}
        .card{background:white;border:1px solid #eee;border-radius:24px;padding:28px;margin-top:22px;box-shadow:0 8px 30px #70401009}
        label{display:block;font-weight:bold;margin-bottom:10px}
        input{width:100%;padding:16px;border:1px solid #ddd;border-radius:12px;font-size:16px;text-transform:uppercase}
        button{width:100%;padding:16px;margin-top:15px;background:#f47920;border:0;border-radius:12px;color:white;font-weight:bold;font-size:16px;cursor:pointer}
        button:disabled{opacity:.6;cursor:wait}
        .status{padding:18px;background:#fff2e5;color:#a44b0e;border-radius:14px;font-size:21px;font-weight:bold}
        .error{color:#b91c1c;margin-top:15px;line-height:1.5}
        .code{color:#777;font-size:14px;overflow-wrap:anywhere}
        [hidden]{display:none!important}
        @media(max-width:500px){.container{margin:24px auto}.hero{padding:24px}.hero h1{font-size:27px}.card{padding:22px}}
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">Kantinku.</div>
        <a class="back" href="{{ url('/') }}">Kembali ke Menu</a>
    </header>

    <main class="container">
        <section class="hero">
            <h1>Lacak Pesanan Kamu</h1>
            <p>Pantau status makanan favoritmu tanpa perlu login.</p>
        </section>

        <section class="card">
            <form id="trackingForm">
                <label for="orderCode">Kode Pesanan</label>
                <input id="orderCode" type="text"
                    placeholder="WEB-1234567890ABCDEF"
                    maxlength="20" required autocomplete="off">
                <button id="trackButton" type="submit">Lacak Pesanan</button>
            </form>
            <p id="errorMessage" class="error" role="alert" hidden></p>
        </section>

        <section class="card" id="result" aria-live="polite" hidden>
            <p class="code" id="resultCode"></p>
            <h2>Status Pesanan</h2>
            <div class="status" id="resultStatus"></div>
        </section>
    </main>

    <script>
        const statusLabels = {
            pending: 'Menunggu konfirmasi',
            paid: 'Sudah dibayar',
            preparing: 'Sedang disiapkan',
            ready: 'Pesanan siap diambil',
            completed: 'Pesanan selesai',
            cancelled: 'Pesanan dibatalkan'
        };

        const form = document.getElementById('trackingForm');
        const button = document.getElementById('trackButton');
        const error = document.getElementById('errorMessage');
        const result = document.getElementById('result');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            error.hidden = true;
            result.hidden = true;
            button.disabled = true;
            button.textContent = 'Mencari pesanan...';

            try {
                const response = await fetch(
                    @json(url('/api/guest/order-tracking')),
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            order_code: document.getElementById('orderCode').value.trim()
                        })
                    }
                );

                const data = await response.json();

                if (response.status === 429) {
                    throw new Error('Terlalu banyak pencarian. Coba lagi sebentar.');
                }

                if (!response.ok) {
                    throw new Error(data.message || 'Pesanan tidak ditemukan.');
                }

                document.getElementById('resultCode').textContent =
                    data.data.order_code;

                document.getElementById('resultStatus').textContent =
                    statusLabels[data.data.order_status] || 'Status tidak diketahui';

                result.hidden = false;
            } catch (e) {
                error.textContent = e.message || 'Gagal menghubungi server.';
                error.hidden = false;
            } finally {
                button.disabled = false;
                button.textContent = 'Lacak Pesanan';
            }
        });
    </script>
</body>
</html>
