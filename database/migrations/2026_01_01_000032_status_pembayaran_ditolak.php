<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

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
