<?php

namespace App\Console\Commands;

use App\Models\DiningTable;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateTableQr extends Command
{
    protected $signature = 'kantinku:qr {baseUrl}';

    protected $description = 'Generate QR Code meja Kantinku';

    public function handle(): int
    {
        $baseUrl = rtrim($this->argument('baseUrl'), '/');

        if (!filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            $this->error('Alamat URL tidak valid.');
            return self::FAILURE;
        }

        $directory = storage_path('app/private/kantinku-qr');

        File::ensureDirectoryExists($directory);

        $writer = new SvgWriter();

        $tables = DiningTable::where('is_active', true)
            ->orderBy('table_number')
            ->get();

        $cards = '';

        foreach ($tables as $table) {

            $url = $baseUrl.'/meja/'.$table->qr_token;

            $qrCode = new QrCode(
                data: $url,
                size: 320,
                margin: 20
            );

            $filename = 'meja-'.$table->id.'.svg';

            $result = $writer->write($qrCode);

            File::put(
                $directory.'/'.$filename,
                $result->getString()
            );

            $number = htmlspecialchars($table->table_number);

            $cards .= '
                <article class="qr-card">
                    <h1>Kantinku.</h1>
                    <p>KANTIN UBBG</p>
                    <h2>MEJA '.$number.'</h2>
                    <img src="'.$filename.'" alt="QR Code">
                    <h3>Scan untuk Pesan</h3>
                    <p>Tanpa login, langsung pilih menu.</p>
                </article>
            ';

            $this->info('QR Meja '.$number.' berhasil dibuat.');
        }

        $html = '
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>QR Code Kantinku UBBG</title>
            <style>
                * { box-sizing: border-box; }
                body {
                    background: #faf9f6;
                    font-family: Arial, sans-serif;
                    margin: 25px;
                }
                main {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 20px;
                    max-width: 800px;
                    margin: auto;
                }
                .qr-card {
                    background: white;
                    border: 3px solid #f97316;
                    border-radius: 22px;
                    text-align: center;
                    padding: 20px;
                    break-inside: avoid;
                }
                h1 { color: #c2410c; }
                h2 { color: #333; }
                p { color: #777; font-size: 13px; }
                img { width: 100%; max-width: 250px; }
                button {
                    display: block;
                    margin: 0 auto 25px;
                    background: #f97316;
                    color: white;
                    padding: 12px 24px;
                    border: 0;
                    border-radius: 10px;
                    cursor: pointer;
                }
                @media print {
                    button { display: none; }
                    body { background: white; margin: 0; }
                }
            </style>
        </head>
        <body>
            <button onclick="window.print()">Cetak QR Code</button>
            <main>'.$cards.'</main>
        </body>
        </html>';

        File::put($directory.'/index.html', $html);

        $this->info('Semua QR Code berhasil dibuat.');
        $this->info($directory);

        return self::SUCCESS;
    }
}
