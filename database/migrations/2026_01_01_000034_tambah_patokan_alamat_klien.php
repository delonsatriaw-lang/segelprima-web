<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail / patokan alamat Klien (mis. "Gedung biru sebelah minimarket, lantai 2").
 * Diisi saat registrasi di bawah alamat lengkap (opsional).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('klien', 'patokan_alamat')) {
            Schema::table('klien', function (Blueprint $table) {
                $table->string('patokan_alamat', 256)->nullable()->after('alamat_lengkap');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('klien', 'patokan_alamat')) {
            Schema::table('klien', function (Blueprint $table) {
                $table->dropColumn('patokan_alamat');
            });
        }
    }
};
