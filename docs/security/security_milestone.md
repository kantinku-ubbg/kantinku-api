# Milestone Formatif Pertemuan 12 - Kantinku.UBBG

**Tanggal pelaksanaan:** 20 Desember 2026  
**Anggota:** Mifthahul Jannah, Susilawati, Fazil Ikhram, Arzan Amin, Mirza Firdaus.  
**Repository backend:** https://github.com/kantinku-ubbg/kantinku-api  
**Repository frontend:** https://github.com/kantinku-ubbg/kantinku-mobile

## 1. Ruang lingkup

Audit awal dilakukan pada REST API Laravel proyek Kantinku, menggunakan PHP 8.4.28, kode perbaikan Pertemuan 11 sebagai baseline (commit `6f5dce6`), dan branch `security/pertemuan-12`. Pengujian PHPUnit menggunakan SQLite `:memory:`; tidak menargetkan data pelanggan nyata. Dokumen ini dirangkum setelah proses dilaksanakan dari bukti aktual sebelum patch, bukan klaim bahwa dokumentasi dibuat lebih dahulu.

## 2. Dependency audit sebelum perbaikan

Perintah: `composer audit --locked`. Hasil asli mendeteksi **41 advisori pada 9 paket** (8 high, 27 medium, 6 low). Advisori menunjukkan risiko pada versi dependency; exploitability di Kantinku belum seluruhnya diverifikasi. Tidak ada pembaruan dependency dalam tiga patch keamanan ini.

| Paket | High | Medium | Low | Total |
|---|---:|---:|---:|---:|
| guzzlehttp/guzzle | 1 | 0 | 2 | 3 |
| laravel/framework | 0 | 10 | 0 | 10 |
| nesbot/carbon | 0 | 2 | 0 | 2 |
| symfony/error-handler | 0 | 1 | 0 | 1 |
| symfony/http-foundation | 3 | 4 | 1 | 8 |
| symfony/http-kernel | 1 | 6 | 0 | 7 |
| symfony/mailer | 0 | 1 | 1 | 2 |
| symfony/mime | 3 | 1 | 1 | 5 |
| symfony/routing | 0 | 2 | 1 | 3 |
| **Total** | **8** | **27** | **6** | **41** |

[Bukti asli dependency audit](evidence/dependency-audit-before.txt).

## 3. Auth-route review (sebelum patch)

`php artisan route:list --path=api -v`: **29 route**. Endpoint register/login dan katalog bersifat publik; profile, password, logout, dan seluruh pesanan memakai Sanctum. Tujuh endpoint perubahan kategori/menu dan status pesanan memakai middleware admin. Controller juga memeriksa kepemilikan order. Pembatasan login belum terlihat pada route atau konfigurasi middleware yang diperiksa.

| Kelompok | Contoh | Keputusan awal |
|---|---|---|
| Publik | POST /api/auth/login; GET /api/menus | Login perlu rate limit; katalog memang publik |
| Autentikasi | GET /api/auth/me; GET/POST /api/orders | Sanctum sudah terpasang |
| Admin | PATCH /api/orders/{order}/status; POST /api/menus | Middleware EnsureUserIsAdmin tersedia |
| Pemilik objek | GET /api/orders/{order} | authorizeAccess membatasi selain admin/pemilik |

[Bukti daftar route asli](evidence/route-list-before.txt).

## 4. Risk triage awal

Kategori risiko dinilai secara kualitatif dari dampak dan kemungkinan berdasarkan bukti kode dan pengujian terisolasi. Tiga prioritas perbaikan aplikasi dipilih karena dapat direproduksi secara langsung; advisori dependency tetap terbuka dan harus ditriase segera sebelum deployment yang menghadapi pengguna nyata.

| ID | Temuan | Bukti sebelum patch | Prioritas |
|---|---|---|---|
| A01 | Login tidak dibatasi | Percobaan ke-6 mendapat 422 bukan 429 | Tinggi |
| A02 | Penambahan item melebihi stok | HTTP 200 bukan 422 | Tinggi |
| A03 | Item pesanan paid dapat dihapus | HTTP 200 bukan 422 | Tinggi |
| D01-D09 | 41 advisori dependency | composer audit --locked | Tinggi jika advisori high; tinjau seluruh paket |
| R01 | Register publik tanpa throttle eksplisit | routes/api.php | Sedang, review kode |
| R02 | Seeder menggunakan password demo bersama | UserSeeder.php; risiko jika dipakai produksi | Tinggi bersyarat |
| R03 | Pemeriksaan stok store di luar transaksi | OrderController::store | Tinggi kandidat race condition |
| R04 | Status admin dapat berubah tanpa aturan transisi eksplisit | OrderController::updateStatus | Tinggi kandidat integritas |

![Bukti A01 sebelum](evidence/a01-login-before.webp)
![Bukti A02 sebelum](evidence/a02-stock-before.webp)
![Bukti A03 sebelum](evidence/a03-paid-before.webp)

## 5. Baseline 5 fitur sebelum security fix

| Fitur | Hasil yang diharapkan | Hasil aktual sebelum patch |
|---|---|---|
| Login dan profil | 200, token dan profil tersedia | PASS |
| Kategori publik | 200, data tersedia | PASS |
| List dan detail menu | 200 | PASS |
| Buat pesanan | 201, quantity/stok/total benar | PASS |
| Riwayat dan detail pesanan | 200, pesanan sendiri tampil | PASS |

`php artisan test --filter SecurityBaselineTest` menghasilkan **5 passed (32 assertions), 2,40 detik**. Uji pertama detail menu gagal 404 karena test menggunakan ID sementara route binding memakai slug. Koreksi dilakukan pada pengujian, bukan pada aplikasi, sebelum security patch. Empat tes lama lulus (15 assertions). Sesudah test baseline dikoreksi namun sebelum patch, seluruh suite menghasilkan 9 passed dan 3 failed (61 assertions).

[Bukti hasil terminal asli](evidence/baseline-before.txt); [screenshot uji awal dengan fixture URL salah](evidence/baseline-initial-404.webp).

Commit pencatatan baseline dan tests: [239936b](https://github.com/kantinku-ubbg/kantinku-api/commit/239936b).

**Kesimpulan milestone:** dependency audit, route review, temuan awal beserta risk triage, dan baseline 5 fitur telah dilakukan sebelum patch. Hasil security fix dan verifikasi ada pada [laporan audit utama](security_audit.md).

## Referensi metodologi
- OWASP API Security Top 10 (2023): https://api-security.owasp.org/editions/2023/en/0x11-t10/
- Composer CLI audit: https://getcomposer.org/doc/03-cli.md#audit
