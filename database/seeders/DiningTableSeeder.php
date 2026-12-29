<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DiningTableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            DiningTable::firstOrCreate(
                [
                    'table_number' => sprintf('%02d', $i),
                ],
                [
                    'qr_token' => Str::random(48),
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('10 meja berhasil disiapkan.');

        $table = DiningTable::where('table_number', '01')->first();

        $this->command->info(
            'Link pengujian: http://127.0.0.1:8000/meja/'.$table->qr_token
        );
    }
}
