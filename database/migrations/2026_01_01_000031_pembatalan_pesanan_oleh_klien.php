<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembatalan pesanan oleh Klien (dengan alasan) + pengembalian dana bila pesanan sudah dibayar.
 * Admin wajib mengembalikan dana paling lambat 1x24 jam sejak pembatalan.
 *
 * status_refund: null = tidak ada dana yang perlu dikembalikan | 'Menunggu Pengembalian' | 'Sudah Dikembalikan'
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->text('alasan_pembatalan')->nullable()->after('catatan_verifikasi');
            $table->dateTime('tanggal_pembatalan')->nullable()->after('alasan_pembatalan');
            $table->string('status_refund', 32)->nullable()->after('tanggal_pembatalan');
            $table->dateTime('batas_refund')->nullable()->after('status_refund');
            $table->dateTime('tanggal_refund')->nullable()->after('batas_refund');
            $table->string('keterangan_refund', 255)->nullable()->after('tanggal_refund');
            $table->string('bukti_refund', 255)->nullable()->after('keterangan_refund');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'alasan_pembatalan', 'tanggal_pembatalan', 'status_refund', 'batas_refund',
                'tanggal_refund', 'keterangan_refund', 'bukti_refund',
            ]);
        });
    }
};
