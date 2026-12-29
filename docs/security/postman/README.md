# Postman Attack Tests - Lab lokal

Collection JSON v2.1 memuat 26 request yang menghasilkan 39 assertion. Hanya jalankan terhadap fixture SQLite baru pada http://127.0.0.1:8012. Pada Postman v12 Local Mode, konversi salinan JSON ke v3 YAML di folder terpisah bila diminta. Jangan ekspor collection yang menyimpan token runtime ke repository.

## Persiapan (PowerShell di root Laravel)

```powershell
$lab = Join-Path $env:TEMP ("kantinku-p12-lab-" + [guid]::NewGuid().ToString("N"))
New-Item -ItemType Directory -Path $lab | Out-Null
$db = Join-Path $lab "security.sqlite"
New-Item -ItemType File -Path $db | Out-Null
$env:KANTINKU_AUDIT_DB = $db
$env:DB_CONNECTION = "sqlite"
$env:DB_DATABASE = $db
$env:DB_URL = "null"
$env:CACHE_STORE = "database"
$env:DB_CACHE_CONNECTION = "sqlite"
$env:DB_CACHE_LOCK_CONNECTION = "sqlite"
$env:SESSION_DRIVER = "array"
$env:QUEUE_CONNECTION = "sync"
$env:APP_ENV = "local"
$env:APP_DEBUG = "false"
$env:APP_URL = "http://127.0.0.1:8012"
$env:APP_CONFIG_CACHE = Join-Path $lab "config.php"
$env:APP_ROUTES_CACHE = Join-Path $lab "routes.php"
php docs/security/postman/prepare_security_lab.php
if ($LASTEXITCODE -ne 0) { throw "Persiapan lab gagal" }
php artisan serve --host=127.0.0.1 --port=8012 --no-reload
```

Gunakan PHP CLI sesuai proyek. Helper menolak migrasi jika koneksi bukan file SQLite baru yang dibuat untuk lab. Tidak menggunakan migrate:fresh maupun menyentuh database utama. Buka collection, Functional > Local, Iterations 1, Delay 0. Jalankan sekali berurutan (enam percobaan login termasuk login admin; rate limit satu menit). Jalankan lab baru dari awal apabila perlu rerun. Setelah selesai hentikan server dengan Ctrl+C dan buka terminal baru untuk kembali ke konfigurasi normal.
