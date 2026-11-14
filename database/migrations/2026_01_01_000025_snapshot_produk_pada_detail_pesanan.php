<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat pesanan menyimpan salinan (snapshot) spesifikasi produk saat dipesan: nama, bahan, ukuran, warna, foto.
     * Jadi bila Admin mengubah spesifikasi produk (misalnya bahan aluminium foil -> plastik), pesanan lama tetap
     * menampilkan spesifikasi yang dulu dipesan klien.
     * Baris pesanan yang sudah ada disalin dari data produk saat ini (satu-satunya data yang tersisa).
     */
    public function up(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_pesanan', 'nama_produk')) {
                $table->string('nama_produk', 100)->nullable()->after('id_produk');
                $table->string('bahan', 100)->nullable()->after('nama_produk');
                $table->decimal('ukuran_mm', 8, 2)->nullable()->after('bahan');
                $table->string('warna', 56)->nullable()->after('ukuran_mm');
                $table->string('foto_produk', 255)->nullable()->after('warna');
            }
        });

        DB::table('detail_pesanan as d')
            ->join('produk as p', 'p.id_produk', '=', 'd.id_produk')
            ->whereNull('d.nama_produk')
            ->update([
                'd.nama_produk' => DB::raw('p.nama_produk'),
                'd.bahan' => DB::raw('p.bahan'),
                'd.ukuran_mm' => DB::raw('p.ukuran_mm'),
                'd.warna' => DB::raw('p.warna'),
                'd.foto_produk' => DB::raw('p.foto_produk'),
            ]);
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropColumn(['nama_produk', 'bahan', 'ukuran_mm', 'warna', 'foto_produk']);
        });
    }
};
