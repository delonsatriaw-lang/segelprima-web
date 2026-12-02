<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Foto produk diperbarui lagi: tulisan "Bottle Cap Seal" tepat di bawah "SEGEL PRIMA" (seperti posisi logo asli).
 * Berkas unggahan di disk public (storage/app/public/produk) dicocokkan lewat MD5 dengan foto lama;
 * yang cocok ditimpa dengan foto baru dari database/seeders/foto-produk (nama berkas & data produk tidak berubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        $peta = json_decode((string) @file_get_contents(database_path('seeders/foto-produk/md5-foto-lama.json')), true) ?: [];
        if (! $peta) {
            return;
        }

        $disk = Storage::disk('public');
        $diganti = 0;
        foreach ($disk->files('produk') as $path) {
            $md5 = @md5_file($disk->path($path));
            $baru = $md5 ? ($peta[$md5] ?? null) : null;
            $sumber = $baru ? database_path('seeders/foto-produk/'.$baru) : null;
            if ($sumber && is_file($sumber)) {
                $disk->put($path, file_get_contents($sumber));
                $diganti++;
            }
        }

        Log::info('Foto produk logo lama diganti: '.$diganti.' berkas.');
    }

    public function down(): void
    {
        // Tidak dibalik.
    }
};
