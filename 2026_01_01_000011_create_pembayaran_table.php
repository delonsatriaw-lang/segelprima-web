<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->increments('id_pembayaran');
            $table->unsignedInteger('id_pesanan');
            $table->dateTime('tanggal_bayar');
            $table->string('metode_pembayaran', 56);
            $table->decimal('jumlah_bayar', 15, 2);
            $table->string('bukti_bayar', 255);
            $table->string('status_pembayaran', 32)->default('Menunggu');
            $table->text('alasan_penolakan')->nullable();
            $table->text('keterangan_pengembalian')->nullable();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
