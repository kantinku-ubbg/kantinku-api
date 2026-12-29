# API Contract - Order Tracking

## Endpoint
POST /api/guest/order-tracking

## Authentication
Tidak memerlukan login.

## Request Body
{
  "order_code": "WEB-1234567890ABCDEF"
}

## Success Response - HTTP 200
{
  "status": "success",
  "message": "Pesanan ditemukan.",
  "data": {
    "order_code": "WEB-1234567890ABCDEF",
    "order_status": "pending"
  }
}

## Status Pesanan
- pending: Menunggu konfirmasi
- paid: Sudah dibayar
- preparing: Sedang disiapkan
- ready: Siap diambil
- completed: Selesai
- cancelled: Dibatalkan

## Error Response
- 422: Format kode tidak valid.
- 404: Pesanan tidak ditemukan.
- 429: Terlalu banyak permintaan.

## Keamanan
- Hanya pesanan pelanggan tanpa akun.
- Kode harus sesuai format WEB diikuti 16 karakter heksadesimal.
- Rate limit 10 permintaan per menit.
- Response tidak memuat nama, email, nomor telepon,
  catatan pelanggan atau data pribadi lainnya.
- Response pelacakan tidak disimpan dalam cache.

## ERD
Tidak ada perubahan struktur database.
Menggunakan tabel orders yang sudah tersedia.
