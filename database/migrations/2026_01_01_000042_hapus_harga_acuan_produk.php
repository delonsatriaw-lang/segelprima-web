<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Harga tidak lagi melekat pada produk: harga per pcs ditetapkan Admin untuk setiap pesanan
 * (detail_pesanan.harga_satuan) sesuai keputusan Owner. Kolom produk.harga dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('produk', 'harga')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->dropColumn('harga');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('produk', 'harga')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->decimal('harga', 15, 2)->default(0)->after('cocok_untuk');
            });
        }
    }
};
