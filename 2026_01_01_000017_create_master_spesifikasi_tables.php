<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar pilihan (master) untuk dropdown spesifikasi produk.
     * Admin mengelolanya lewat menu Bahan, Ukuran, Warna, Metode Penyegelan, dan Opsi Cetak.
     * Kolom spesifikasi di tabel produk tetap berisi nilai (teks/angka) sehingga data lama tidak berubah.
     */
    public function up(): void
    {
        Schema::create('bahan', function (Blueprint $table) {
            $table->increments('id_bahan');
            $table->string('nama_bahan', 100)->unique();
        });
        Schema::create('ukuran', function (Blueprint $table) {
            $table->increments('id_ukuran');
            $table->decimal('nilai_mm', 8, 2)->unique();
        });
        Schema::create('warna', function (Blueprint $table) {
            $table->increments('id_warna');
            $table->string('nama_warna', 56)->unique();
        });
        Schema::create('metode_penyegelan', function (Blueprint $table) {
            $table->increments('id_metode');
            $table->string('nama_metode', 100)->unique();
        });
        Schema::create('opsi_cetak', function (Blueprint $table) {
            $table->increments('id_opsi');
            $table->string('nama_opsi', 100)->unique();
        });

        // Database lama: isi daftar pilihan dari nilai yang sudah dipakai produk
        if (Schema::hasTable('produk')) {
            $salin = [
                ['bahan', 'bahan', 'nama_bahan'],
                ['ukuran_mm', 'ukuran', 'nilai_mm'],
                ['warna', 'warna', 'nama_warna'],
                ['metode_penyegelan', 'metode_penyegelan', 'nama_metode'],
                ['opsi_cetak', 'opsi_cetak', 'nama_opsi'],
            ];
            foreach ($salin as [$kolomProduk, $tabel, $kolom]) {
                foreach (DB::table('produk')->distinct()->pluck($kolomProduk) as $nilai) {
                    if ($nilai !== null && $nilai !== '') {
                        DB::table($tabel)->insert([$kolom => $nilai]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['opsi_cetak', 'metode_penyegelan', 'warna', 'ukuran', 'bahan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
