<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stok produk jadi (pcs) pada tabel produk. Berkurang saat pesanan dibuat dan kembali bila pesanan dibatalkan.
     * Produk yang sudah ada diberi stok awal sementara 10.000 pcs agar katalog tetap bisa dipesan;
     * sesuaikan dengan stok sebenarnya lewat menu Kelola Produk. (Database baru: tabel masih kosong, stok diisi seeder.)
     */
    public function up(): void
    {
        if (Schema::hasColumn('produk', 'stok')) {
            return;
        }

        Schema::table('produk', function (Blueprint $table) {
            $table->unsignedInteger('stok')->default(0)->after('moq');
        });

        DB::table('produk')->update(['stok' => 10000]);
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn('stok');
        });
    }
};
