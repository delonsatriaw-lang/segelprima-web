<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status baru "Pembayaran Ditolak" (pesanan.status_pesanan, string(32)).
 * Dulu bukti transfer yang ditolak mengembalikan status ke "Menunggu Pembayaran" dan hanya ditandai lewat catatan_verifikasi.
 * Pesanan lama dengan kondisi itu dipindahkan ke status baru agar tidak sama dengan pesanan yang belum pernah mengirim bukti.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pesanan')
            ->where('status_pesanan', 'Menunggu Pembayaran')
            ->whereNotNull('catatan_verifikasi')
            ->where('catatan_verifikasi', '!=', '')
            ->update(['status_pesanan' => 'Pembayaran Ditolak']);
    }

    public function down(): void
    {
        DB::table('pesanan')
            ->where('status_pesanan', 'Pembayaran Ditolak')
            ->update(['status_pesanan' => 'Menunggu Pembayaran']);
    }
};
