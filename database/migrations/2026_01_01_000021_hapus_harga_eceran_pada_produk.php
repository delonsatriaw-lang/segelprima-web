<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistem ini khusus B2B: harga eceran dan batas grosir dihapus, harga grosir menjadi satu-satunya harga (`harga`).
     * Aman dijalankan pada database lama; database baru sudah memakai kolom `harga` sejak migrasi produk sehingga dilewati.
     */
    public function up(): void
    {
        if (Schema::hasTable('produk') && Schema::hasColumn('produk', 'harga_grosir')) {
            Schema::table('produk', function ($table) {
                $table->renameColumn('harga_grosir', 'harga');
            });
            Schema::table('produk', function ($table) {
                $table->dropColumn(['harga_eceran', 'batas_kuantitas_grosir']);
            });
        }

        // FAQ lama masih menyebut harga grosir otomatis mulai 1.000 pcs
        if (Schema::hasTable('faq')) {
            DB::table('faq')->where('pertanyaan', 'Berapa minimal pemesanan?')->update([
                'jawaban' => 'Minimal pemesanan (MOQ) umumnya 100 pcs per produk. Angka pastinya tertera di halaman detail produk.',
            ]);
        }
    }

    public function down(): void
    {
        // tidak dikembalikan: harga eceran tidak lagi digunakan
    }
};
