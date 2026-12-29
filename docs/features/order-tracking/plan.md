# Rencana Fitur Order Tracking

## Tujuan
Pelanggan dapat melacak status pesanan menggunakan
kode pesanan tanpa login.

## Branch
feature/order-tracking -> dev

## Rencana Implementasi
1. Verifikasi commit baseline.
2. Uji lima alur baseline.
3. Buat branch dan dokumentasi fitur.
4. Perbarui kontrak API.
5. Implementasikan endpoint pelacakan pesanan.
6. Validasi kode pesanan dan batasi akses data pribadi.
7. Integrasikan Repository dan ViewModel Flutter.
8. Buat tampilan pelacakan website dan Flutter.
9. Uji fitur baru dan regresi setelah setiap commit.
10. Buat PR, review lokal dan merge ke dev.

## File yang Boleh Diubah
- routes/api.php
- routes/web.php
- Controller terkait order tracking
- View terkait order tracking
- Repository Flutter
- ViewModel dan screen terkait
- File pengujian
- Dokumentasi fitur dan kontrak API

## Bagian yang Tidak Boleh Diubah
- .env
- Autentikasi admin
- Logika transaksi pemesanan
- Perhitungan harga
- Logika pengurangan dan pengembalian stok
- Struktur database yang tidak diperlukan

## Ketentuan
- Minimal 6 commit atomik.
- Setiap anggota berkontribusi minimal satu commit.
- Lima baseline diuji setelah setiap commit.
- Seluruh baseline harus PASS sebelum merge.
