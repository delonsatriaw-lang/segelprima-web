<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komplain', function (Blueprint $table) {
            $table->increments('id_komplain');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_admin')->nullable(); // admin yang menanggapi
            $table->string('alasan_komplain', 100);
            $table->dateTime('tanggal_komplain');
            $table->text('deskripsi');
            $table->string('bukti_pendukung', 255)->nullable();
            $table->string('status_komplain', 32)->default('Diajukan');
            $table->text('tanggapan_admin')->nullable();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_admin')->references('id_admin')->on('admin')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komplain');
    }
};
