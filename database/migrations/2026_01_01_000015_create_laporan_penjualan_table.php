<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_penjualan', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_admin');
            $table->date('periode_awal');
            $table->date('periode_akhir');
            $table->decimal('total_penjualan', 15, 2)->default(0);
            $table->unsignedInteger('jumlah_pesanan')->default(0);
            $table->dateTime('tanggal_dibuat');
            $table->string('format_file', 16);
            $table->string('file_laporan', 255)->nullable();

            $table->foreign('id_admin')->references('id_admin')->on('admin')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_penjualan');
    }
};
