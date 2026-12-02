<?php

namespace App\Services;

use App\Models\Komplain;
use App\Models\Pesanan;

/**
 * Angka penanda di menu samping Admin: jumlah pekerjaan yang masih menunggu tindakan Admin.
 * Kunci = nama rute menu. Gagal menghitung (mis. tabel belum siap) tidak boleh merusak halaman.
 */
class LencanaAdmin
{
    public static function hitung(): array
    {
        $hasil = [
            'admin.pesanan.index' => 0,
            'admin.pembayaran.index' => 0,
            'admin.pengiriman.index' => 0,
            'admin.komplain.index' => 0,
        ];

        try {
            // Pesanan baru menunggu penawaran harga + pembatalan yang dananya belum dikembalikan
            $hasil['admin.pesanan.index'] =
                Pesanan::where('status_pesanan', Pesanan::MENUNGGU_HARGA)->count()
                + Pesanan::where('status_pesanan', Pesanan::DIBATALKAN)->where('status_refund', Pesanan::REFUND_MENUNGGU)->count();

            // Bukti transfer menunggu diverifikasi
            $hasil['admin.pembayaran.index'] = Pesanan::where('status_pesanan', Pesanan::MENUNGGU_VERIFIKASI)->count();

            // Sudah dibayar (Diproses) tetapi belum diisi data pengiriman
            $hasil['admin.pengiriman.index'] = Pesanan::where('status_pesanan', Pesanan::DIPROSES)->whereDoesntHave('pengiriman')->count()
                + \App\Models\PengirimanUlang::whereNull('tanggal_kirim')->count();

            // Komplain baru yang belum ditanggapi
            $hasil['admin.komplain.index'] = Komplain::where('status_komplain', Komplain::DIAJUKAN)->count();
        } catch (\Throwable $e) {
            report($e);
        }

        return $hasil;
    }
}
