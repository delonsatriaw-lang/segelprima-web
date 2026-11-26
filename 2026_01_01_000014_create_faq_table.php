<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq', function (Blueprint $table) {
            $table->increments('id_faq');
            $table->unsignedInteger('id_admin');
            $table->string('kategori_faq', 64);
            $table->text('pertanyaan');
            $table->text('jawaban');
            $table->string('kata_kunci', 255)->nullable();
            $table->boolean('status_aktif')->default(true);

            $table->foreign('id_admin')->references('id_admin')->on('admin')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq');
    }
};
