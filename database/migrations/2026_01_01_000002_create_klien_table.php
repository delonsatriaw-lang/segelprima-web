<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klien', function (Blueprint $table) {
            $table->increments('id_klien');
            $table->string('nama_perusahaan', 100);
            $table->string('npwp_nib', 32);
            $table->text('alamat_lengkap');
            $table->string('contact_person', 100);
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('nomor_telepon', 16);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klien');
    }
};
