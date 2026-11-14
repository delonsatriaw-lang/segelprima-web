<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Logo yang diunggah klien untuk produk dengan opsi cetak logo (disimpan di storage/app/public/logo-pesanan). */
    public function up(): void
    {
        if (! Schema::hasColumn('detail_pesanan', 'file_logo')) {
            Schema::table('detail_pesanan', function (Blueprint $table) {
                $table->string('file_logo', 255)->nullable()->after('harga_satuan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('detail_pesanan', 'file_logo')) {
            Schema::table('detail_pesanan', function (Blueprint $table) {
                $table->dropColumn('file_logo');
            });
        }
    }
};
