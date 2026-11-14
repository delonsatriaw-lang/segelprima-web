<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Spesifikasi (bahan, ukuran, warna, metode penyegelan, opsi cetak) disimpan langsung di tabel produk
        Schema::create('produk', function (Blueprint $table) {
            $table->increments('id_produk');
            $table->unsignedInteger('id_admin');
            $table->string('nama_produk', 100);
            $table->string('bahan', 100);
            $table->decimal('ukuran_mm', 8, 2);
            $table->string('warna', 56);
            $table->string('metode_penyegelan', 100);
            $table->string('opsi_cetak', 100);
            $table->decimal('harga', 15, 2); // harga per pcs (B2B, satu harga untuk semua klien)
            $table->unsignedInteger('moq');
            $table->text('deskripsi')->nullable();
            $table->string('foto_produk', 255)->nullable();
            $table->boolean('status_aktif')->default(true);

            $table->foreign('id_admin')->references('id_admin')->on('admin')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
