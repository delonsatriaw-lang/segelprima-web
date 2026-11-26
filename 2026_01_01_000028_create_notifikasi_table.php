<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->string('penerima', 10);               // 'klien' atau 'admin'
            $table->unsignedInteger('id_klien')->nullable(); // terisi bila penerima = klien
            $table->string('jenis', 30);
            $table->string('judul', 120);
            $table->string('pesan', 255);
            $table->string('tautan', 255)->nullable();
            $table->boolean('sudah_dibaca')->default(false);
            $table->dateTime('dibuat_pada')->useCurrent();

            $table->index(['penerima', 'id_klien', 'sudah_dibaca']);
            $table->foreign('id_klien')->references('id_klien')->on('klien')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};