<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyamakan jawaban FAQ chatbot dengan aplikasi: pembayaran HANYA lewat Midtrans.
     * - FAQ "Metode bayar apa saja?" dan "Bagaimana cara memesan?" diperbarui (dibuat bila belum ada).
     * - FAQ lama kategori Pembayaran (atau kategori lain, kecuali Komplain) yang masih menyebut unggah bukti / transfer manual dinonaktifkan.
     * Database baru (migrate --seed) tidak terpengaruh: tabel masih kosong, lalu diisi seeder.
     */
    public function up(): void
    {
        if (! Schema::hasTable('faq') || ! Schema::hasTable('admin')) {
            return;
        }

        $idAdmin = DB::table('admin')->min('id_admin');

        $baru = [
            ['Pembayaran', 'Metode bayar apa saja?',
                'Pembayaran dilakukan online melalui Midtrans. Setelah pesanan dikonfirmasi, buka halaman Pembayaran, klik "Bayar sekarang", lalu pilih metode yang tersedia di jendela Midtrans: virtual account bank, e-wallet, QRIS, atau kartu kredit. Status pembayaran dan pesanan diperbarui otomatis, jadi Anda tidak perlu mengunggah bukti transfer.',
                'transfer, va, bayar, pembayaran, ewallet, midtrans, qris, kartu, kredit, bukti'],
            ['Pemesanan', 'Bagaimana cara memesan?',
                'Pilih produk dan spesifikasi di menu Produk, masukkan ke keranjang dengan jumlah minimal sesuai MOQ, checkout dan konfirmasi pesanan, lalu bayar online lewat Midtrans. Status pembayaran terverifikasi otomatis sehingga pesanan langsung diproses, lalu dikirim.',
                'cara, pesan, memesan, order, beli, checkout'],
            ['Pemesanan', 'Berapa minimal pemesanan?',
                'Minimal pemesanan (MOQ) umumnya 100 pcs per produk. Angka pastinya tertera di halaman detail produk.',
                'moq, minimal, minimum, pesan'],
        ];

        foreach ($baru as [$kategori, $tanya, $jawab, $kunci]) {
            $q = DB::table('faq')->where('pertanyaan', $tanya);
            if ($q->exists()) {
                $q->update(['jawaban' => $jawab, 'kata_kunci' => $kunci, 'status_aktif' => true]);
            } elseif ($idAdmin) {
                DB::table('faq')->insert([
                    'id_admin' => $idAdmin, 'kategori_faq' => $kategori, 'pertanyaan' => $tanya,
                    'jawaban' => $jawab, 'kata_kunci' => $kunci, 'status_aktif' => true,
                ]);
            }
        }

        $pertanyaanBaru = array_column($baru, 1);
        DB::table('faq')
            ->whereNotIn('pertanyaan', $pertanyaanBaru)
            ->where('kategori_faq', '!=', 'Komplain')
            ->where(function ($q) {
                $q->where('jawaban', 'like', '%unggah bukti%')
                    ->orWhere('jawaban', 'like', '%transfer manual%')
                    ->orWhere(fn ($w) => $w->where('kategori_faq', 'Pembayaran')->where('jawaban', 'like', '%transfer%'));
            })
            ->update(['status_aktif' => false]);
    }

    public function down(): void
    {
        // Tidak ada yang dikembalikan: jawaban lama sudah tidak sesuai aplikasi.
    }
};
