<?php
// Local-only, disposable SQLite fixture for Postman. Run from the Laravel project.
declare(strict_types=1);

use App\Models\Menu;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$root = getcwd();
$expected = getenv('KANTINKU_AUDIT_DB');

if (!is_file($root.'/artisan') || !is_file($root.'/vendor/autoload.php')
    || !$expected || !is_file($expected) || filesize($expected) !== 0
    || !str_starts_with(basename(dirname($expected)), 'kantinku-p12-lab-')
    || basename($expected) !== 'security.sqlite') {
    fwrite(STDERR, "STOP: gunakan file SQLite lab baru dari perintah yang disediakan.\n");
    exit(1);
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();

if ($connection->getDriverName() !== 'sqlite'
    || realpath($connection->getDatabaseName()) !== realpath($expected)
    || config('cache.default') !== 'database') {
    fwrite(STDERR, "STOP: koneksi tidak cocok dengan database lab. Tidak ada migrasi yang dijalankan.\n");
    exit(1);
}

echo "DATABASE UJI TERISOLASI: ".$connection->getDatabaseName().PHP_EOL;

function runCommand(string $command, array $arguments): void
{
    $exit = Artisan::call($command, $arguments);
    echo Artisan::output();
    if ($exit !== 0) {
        throw new RuntimeException($command.' gagal: '.$exit);
    }
}

runCommand('migrate', ['--force' => true]);
foreach ([
    Database\Seeders\UserSeeder::class,
    Database\Seeders\CategorySeeder::class,
    Database\Seeders\MenuSeeder::class,
] as $seeder) {
    runCommand('db:seed', ['--class' => $seeder, '--force' => true]);
}

// The persistent rate-limit cache may already be created by Laravel migrations.
if (!Schema::hasTable('cache')) {
    Schema::create('cache', function (Blueprint $table) {
        $table->string('key')->primary();
        $table->mediumText('value');
        $table->integer('expiration')->index();
    });
}
if (!Schema::hasTable('cache_locks')) {
    Schema::create('cache_locks', function (Blueprint $table) {
        $table->string('key')->primary();
        $table->string('owner');
        $table->integer('expiration')->index();
    });
}

$menus = Menu::query()->orderBy('id')->take(2)->get();
if ($menus->count() !== 2) {
    throw new RuntimeException('Seeder perlu menyediakan minimal dua menu.');
}
$menus[0]->update(['slug' => 'audit-menu-p12-a', 'stock' => 2, 'is_available' => true]);
$menus[1]->update(['slug' => 'audit-menu-p12-b', 'stock' => 5, 'is_available' => true]);

echo "LAB SIAP: audit-menu-p12-a (stok 2), audit-menu-p12-b (stok 5).\n";
echo "Database utama tidak digunakan, tidak menjalankan migrate:fresh.\n";
