<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id_pesanan');
            $table->unsignedInteger('id_klien');
            $table->date('tanggal_pesan');
            $table->text('alamat_pengiriman');
            $table->text('catatan')->nullable();
            $table->string('status_pesanan', 32)->default('Menunggu Pembayaran');

            $table->foreign('id_klien')->references('id_klien')->on('klien')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
