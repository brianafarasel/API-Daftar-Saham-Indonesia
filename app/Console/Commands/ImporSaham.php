<?php

namespace App\Console\Commands;

use App\Models\Saham;
use Illuminate\Console\Command;

class ImporSaham extends Command
{
    protected $signature = 'saham:impor {berkas=storage/app/DaftarSaham_Bersih.csv}';
    protected $description = 'Impor data daftar saham dari berkas CSV ke tabel saham';

    public function handle(): int
    {
        $path = base_path($this->argument('berkas'));
        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: $path");
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF"); // buang BOM bila ada

        $batch = [];
        $total = 0;

        while (($baris = fgetcsv($handle)) !== false) {
            $d = array_combine($header, $baris);

            $tanggal = substr($d['ListingDate'], 0, 10) ?: null;
            $harga   = $d['LastPrice'] === '' ? null : (float) $d['LastPrice'];

            $batch[] = [
                'kode'                => $d['Code'],
                'nama'                => $d['Name'],
                'tanggal_pencatatan'  => $tanggal,
                'tahun_pencatatan'    => $tanggal ? (int) substr($tanggal, 0, 4) : null,
                'jumlah_saham'        => (int) round((float) $d['Shares']),
                'papan_pencatatan'    => $d['ListingBoard'],
                'sektor'              => $d['Sector'],
                'harga_terakhir'      => $harga,
                'kapitalisasi_pasar'  => $d['MarketCap'] === '' ? null : (int) round((float) $d['MarketCap']),
                'terakhir_diperbarui' => substr($d['DailyLastUpdated'], 0, 10) ?: null,
            ];

            if (count($batch) === 200) {
                Saham::upsert($batch, ['kode'], array_keys($batch[0]));
                $total += count($batch);
                $batch = [];
            }
        }

        if ($batch) {
            Saham::upsert($batch, ['kode'], array_keys($batch[0]));
            $total += count($batch);
        }
        fclose($handle);

        $this->info("Selesai. $total baris diimpor.");
        return self::SUCCESS;
    }
}
