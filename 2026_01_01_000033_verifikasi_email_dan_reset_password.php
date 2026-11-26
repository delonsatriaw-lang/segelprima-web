<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi email & lupa kata sandi untuk Klien.
 * 1) klien.email_verified_at: diisi saat Klien membuka tautan verifikasi di email.
 *    Klien lama (sudah terdaftar sebelum fitur ini) dianggap sudah terverifikasi.
 * 2) password_reset_tokens: token "Lupa kata sandi" (dipakai Password broker "klien" di config/auth.php).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('klien', 'email_verified_at')) {
            Schema::table('klien', function (Blueprint $table) {
                $table->dateTime('email_verified_at')->nullable()->after('email');
            });

            DB::table('klien')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email', 104)->primary();
                $table->string('token', 256);
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        if (Schema::hasColumn('klien', 'email_verified_at')) {
            Schema::table('klien', function (Blueprint $table) {
                $table->dropColumn('email_verified_at');
            });
        }
    }
};
