# Audit Keamanan dan Security Fix - Pertemuan 12

**Kelompok:** Kantinku.UBBG | **Pelaksanaan:** 20 Desember 2026  
**Anggota:** Mifthahul Jannah, Susilawati, Fazil Ikhram, Arzan Amin, Mirza Firdaus.  
**Backend:** https://github.com/kantinku-ubbg/kantinku-api | **Frontend:** https://github.com/kantinku-ubbg/kantinku-mobile  
**Branch:** `security/pertemuan-12`, dibuat dari kode perbaikan Pertemuan 11 `6f5dce6`.

## 1. Lingkup dan cara audit

Audit backend Laravel REST API dilakukan melalui review dependency lock file, 29 route, controller, request validation, resource, middleware, dan seeder; pengujian PHPUnit dalam SQLite memory serta Postman Runner pada database lab SQLite terpisah di localhost:8012. Tidak ada pengujian terhadap layanan pihak ketiga atau data produksi. Dokumen formatif/baseline: [security_milestone.md](security_milestone.md).

Kategori diperiksa berdasarkan OWASP API Security Top 10 (2023) dan kebutuhan proyek; bukan klaim sertifikasi OWASP. Skala risiko kualitatif: tinggi = potensi dampak penting pada autentikasi/integritas atau advisori high; sedang = risiko kondisional/pembatasan belum lengkap; rendah = informasi/hardening tambahan. Temuan kode yang belum diuji diberi status kandidat, bukan celah yang sudah berhasil dieksploitasi.

## 2. Audit 9 kategori

| No | Kategori | Bukti yang diperiksa | Hasil |
|---|---|---|---|
| 1 | Dependency/komponen | composer audit --locked | 41 advisori pada sembilan paket; belum di-update |
| 2 | Autentikasi & pembatasan login | AuthController, route login, A01 | Celah terbukti; sudah fix |
| 3 | Otorisasi fungsi/role | EnsureUserIsAdmin; kontrol Postman | Customer mendapat 403 pada status admin |
| 4 | Otorisasi objek (BOLA) | authorizeAccess, kontrol Postman | Customer lain mendapat 404 pada order |
| 5 | Validasi input | StoreOrderRequest, LoginRequest, RegisterRequest | Quantity 1–20 dan item distinct; batas panjang login/register tertentu belum eksplisit |
| 6 | Logika bisnis/integritas stok | addItem, removeItem, store, updateStatus | A02/A03 fixed; kandidat race/transisi status belum ditutup |
| 7 | Data sensitif dan token | UserResource, AuthController, Postman profil | Password dan remember_token tidak ada di profil; token direvoke saat logout/password berubah berdasarkan kode |
| 8 | Konfigurasi/deployment | UserSeeder, bootstrap/app.php, route publik | Password demo bersama tidak layak untuk produksi; konfigurasi produksi tidak diaudit |
| 9 | Penanganan error/response | bootstrap/app.php, Postman 401/403/404/422/429 | Respons sesuai skenario; Retry-After diperiksa setelah rate limit |

## 3. Daftar temuan dan triage

Temuan risiko berikut dipisahkan dari kontrol yang lulus. A01-A03 terbukti lewat uji sebelum/sesudah. R01-R05 adalah temuan review statis dengan scope dan keterbatasan. D01-D09 adalah temuan per paket, bukan 41 celah yang diklaim telah dieksploitasi.

| ID | Temuan | Risiko | Status / tindakan |
|---|---|---|---|
| A01 | Login berulang belum dibatasi; awal 422 bukan 429 | Tinggi | Fixed 289d959; throttle 5/menit per IP dan header HTTP |
| A02 | addItem menerima jumlah yang melebihi stok | Tinggi | Fixed 62a5cdf; transaksi dan validasi selisih |
| A03 | removeItem menerima penghapusan item paid; stok tidak dikembalikan pada penghapusan sah | Tinggi | Fixed 87e1f36; status pending dan transaksi stok |
| R01 | Register publik tanpa throttle eksplisit pada route yang diperiksa | Sedang | Terbuka; review/tes pembatasan register |
| R02 | Password demo sama pada admin dan customer dalam UserSeeder | Tinggi bersyarat | Hanya untuk lab; jangan seed credential demo di produksi; belum mengaudit deployment |
| R03 | store mengecek stok sebelum transaksi, tanpa lock stok | Tinggi kandidat | Terbuka; perlu uji konkurensi DB nyata terisolasi |
| R04 | updateStatus mengizinkan setiap nilai status yang valid tanpa aturan transisi dan kompensasi stok | Tinggi kandidat | Terbuka; audit transisi status dan cancel admin |
| R05 | LoginRequest tidak menentukan batas maksimum email/password; RegisterRequest tidak menentukan maksimum password eksplisit | Sedang kandidat | Terbuka; tetapkan batas sesuai kebijakan, uji payload wajar |
| D01 | guzzlehttp/guzzle: 3 advisori, 1 high | Tinggi | Terbuka; update kompatibel dan uji regresi |
| D02 | laravel/framework: 10 advisori medium | Sedang | Terbuka |
| D03 | nesbot/carbon: 2 advisori medium | Sedang | Terbuka |
| D04 | symfony/error-handler: 1 advisori medium | Sedang | Terbuka |
| D05 | symfony/http-foundation: 8 advisori, 3 high | Tinggi | Terbuka |
| D06 | symfony/http-kernel: 7 advisori, 1 high | Tinggi | Terbuka |
| D07 | symfony/mailer: 2 advisori, 1 medium | Sedang | Terbuka |
| D08 | symfony/mime: 5 advisori, 3 high | Tinggi | Terbuka |
| D09 | symfony/routing: 3 advisori, 2 medium | Sedang | Terbuka |

Total: **17 temuan risiko** (3 terkonfirmasi dan fixed, 5 review/kandidat, 9 paket terdampak). Bukti advisori lengkap: [dependency-audit-before.txt](evidence/dependency-audit-before.txt). Paket berisiko tinggi tetap perlu ditangani; pemilihan tiga celah aplikasi yang dapat diuji bukan pernyataan bahwa risiko dependency lebih rendah.

## 4. Tiga perbaikan prioritas

### A01 - Pembatasan login
**Sebelum:** lima request kredensial salah mendapat 422; request keenam juga mendapat 422 (seharusnya 429).  
**Akar:** tidak ada throttle login yang tampak dalam route; login controller langsung memeriksa password.  
**Fix:** middleware `throttle:5,1` pada login; response exception meneruskan header HTTP agar Retry-After tersedia.  
**Sesudah:** uji A01 1 passed (7 assertions); Postman request keenam dibatasi dengan HTTP 429 serta header Retry-After.  
**Commit:** [289d959](https://github.com/kantinku-ubbg/kantinku-api/commit/289d959).  
**Batas:** berdasarkan IP; pengguna di NAT kampus dapat berbagi kuota. Pertimbangkan limiter per akun/IP dan pemantauan untuk produksi.
![A01 sebelum patch](evidence/a01-login-before.webp)

### A02 - Validasi stok saat menambah item
**Sebelum:** menu stok awal 2, pesan 1, jumlah pengganti 3 diterima HTTP 200.  
**Fix:** kunci ulang pesanan dan menu di transaksi, periksa status pending, hitung selisih jumlah lama/baru, validasi semua item sebelum menulis, sesuaikan stok dan hitung total. Semantik updateOrCreate tetap dipertahankan.  
**Sesudah:** 422 untuk jumlah di atas stok; quantity dan stok tidak berubah; perubahan sah jumlah 2 diproses dan stok menjadi 0. Uji 1 passed (8 assertions).  
**Commit:** [62a5cdf](https://github.com/kantinku-ubbg/kantinku-api/commit/62a5cdf).  
![A02 sebelum patch](evidence/a02-stock-before.webp)

### A03 - Integritas pesanan paid
**Sebelum:** pemilik pesanan paid dengan dua item dapat menghapus satu item (200).  
**Fix:** periksa kepemilikan, transaksi dan row lock, hanya pending yang boleh menghapus, minimal satu item tetap, stok item yang dihapus pada kondisi sah dikembalikan, total dihitung ulang.  
**Sesudah:** pesanan paid ditolak dengan 422 dan data utuh; penghapusan item pending yang sah mengembalikan stok. Uji 1 passed (9 assertions).  
**Commit:** [87e1f36](https://github.com/kantinku-ubbg/kantinku-api/commit/87e1f36).  
![A03 sebelum patch](evidence/a03-paid-before.webp)

## 5. Regression baseline

| Fitur | Sebelum security fix | Sesudah |
|---|---|---|
| Login dan profil | PASS | PASS |
| Kategori publik | PASS | PASS |
| List dan detail menu | PASS | PASS |
| Buat pesanan valid | PASS | PASS |
| Riwayat dan detail pesanan | PASS | PASS |
| 4 tes lama (termasuk dua regresi stok P11) | 4 PASS | 4 PASS |
| 3 security attack tests | 3 FAIL | 3 PASS |

Suite gabungan: sebelum **3 failed, 9 passed (61 assertions)**; sesudah **12 passed (71 assertions), 4,15 detik**. Baseline tes detail pertama salah menggunakan ID alih-alih slug, diperbaiki pada test sebelum perubahan keamanan.

[Bukti transkripsi terminal sebelum](evidence/baseline-before.txt) | [Bukti transkripsi terminal sesudah dan commit](evidence/regression-after.txt).

## 6. Postman Attack Tests

Postman collection berisi **26 request**; dijalankan satu iterasi di localhost:8012 pada database fixture terisolasi. Hasil Runner tanggal 20 Desember 2026: **39 assertion PASS, 0 failed, 0 skipped, 0 errors**; durasi 44,869 detik dan rata-rata respons 1.493 ms. 39 adalah jumlah assertion, bukan jumlah request.

| Skenario | Hasil aktual (sesuai assertion Runner) |
|---|---|
| A01 - request login ke-6 (1 login admin + 4 login salah + permintaan keenam) | 429; Retry-After tersedia |
| A02 - tambah item melebihi stok | 422; quantity tetap 1, stok A tetap 1 |
| A03 - hapus item pada order paid | 422; status paid, dua item tetap, stok B tetap 4 |
| Akses pesanan tanpa token | 401 |
| Customer mencoba aksi khusus admin | 403 |
| Customer lain mencoba melihat order | 404 |
| Profil | 200; tidak memuat password/remember_token |

![Postman Runner: 39 PASS, nol gagal dan error](evidence/postman-result.webp)

Collection untuk reproduksi: [Kantinku P12 Attack Tests](postman/Kantinku_P12_Attack_Tests.postman_collection.json). [Panduan lab](postman/README.md). [Helper fixture SQLite](postman/prepare_security_lab.php). Hasil Postman sebelum fix **tidak dijalankan**; bukti sebelum perbaikan berasal dari PHPUnit yang benar-benar gagal. Tidak ada token runtime yang disertakan dalam repository.

## 7. Kesimpulan dan batasan

Audit mencakup 9 kategori, 17 temuan risiko/hasil review, dan tiga perbaikan aplikasi yang diuji. Lima baseline yang diukur tidak mengalami regresi. Hasil ini tidak menjamin sistem bebas celah: 41 advisori dependency belum diperbaiki, konfigurasi produksi/TLS belum diaudit, pengujian row lock pada DB produksi dan konkurensi nyata belum dilakukan, dan risiko transisi status/stok lain masih terbuka. Jangan deploy menggunakan credential demo atau dependency berisiko sebelum triage lanjutan.

## Referensi

- OWASP API Security Top 10 (2023): https://api-security.owasp.org/editions/2023/en/0x11-t10/
- Composer CLI audit: https://getcomposer.org/doc/03-cli.md#audit
- Laravel routing/rate limiting: https://laravel.com/php/docs/routing#rate-limiting
- Laravel query builder/pessimistic locking: https://laravel.com/php/docs/13.x/queries#pessimistic-locking
- Postman collection runner: https://learning.postman.com/latest-v-12/docs/tests-and-scripts/running-collections/intro-to-collection-runs/configure-collection-run
