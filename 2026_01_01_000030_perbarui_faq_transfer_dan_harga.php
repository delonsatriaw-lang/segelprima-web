<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan FAQ chatbot dengan alur baru (harga dikonfirmasi setelah pesanan diajukan, pembayaran lewat transfer bank).
 * - FAQ "Metode bayar apa saja?" dan "Bagaimana cara memesan?" diperbarui (dibuat bila belum ada).
 * - FAQ lain yang masih menyebut Midtrans / pembayaran online, atau mencantumkan nominal harga (Rp ...),
 *   dinonaktifkan karena tidak sesuai alur baru (Admin dapat menulis ulang di menu FAQ lalu mengaktifkannya kembali).
 * Database baru (migrate --seed) tidak terpengaruh: tabel masih kosong, lalu diisi seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('faq') || ! Schema::hasTable('admin')) {
            return;
        }

        $idAdmin = DB::table('admin')->min('id_admin');

        $baru = [
            ['Pembayaran', 'Metode bayar apa saja?',
                'Pembayaran dilakukan lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi. Unggah bukti transfer di halaman pesanan untuk diverifikasi tim kami.',
                'transfer, bank, bayar, pembayaran, faktur, bukti, rekening'],
            ['Pemesanan', 'Bagaimana cara memesan?',
                'Pilih produk (bahan, ukuran, warna) di menu Produk, tentukan metode penyegelan dan opsi cetak, isi jumlah minimal sesuai MOQ lalu masukkan ke keranjang, checkout dan konfirmasi pesanan. Surat pemesanan (PDF) dibuat otomatis, lalu tim kami menetapkan harga dan menerbitkan faktur. Setelah itu transfer sesuai faktur dan unggah bukti transfer; pesanan diproses setelah pembayaran diverifikasi, lalu dikirim.',
                'cara, pesan, memesan, order, beli, checkout, surat, faktur'],
        ];

        foreach ($baru as [$kategori, $tanya, $jawab, $kunci]) {
            $q = DB::table('faq')->where('pertanyaan', $tanya);
            if ($q->exists()) {
                $q->update(['jawaban' => $jawab, 'kata_kunci' => $kunci, 'kategori_faq' => $kategori, 'status_aktif' => true]);
            } elseif ($idAdmin) {
                DB::table('faq')->insert([
                    'id_admin' => $idAdmin, 'kategori_faq' => $kategori, 'pertanyaan' => $tanya,
                    'jawaban' => $jawab, 'kata_kunci' => $kunci, 'status_aktif' => true,
                ]);
            }
        }

        // FAQ lain yang jawabannya bertentangan dengan alur baru dinonaktifkan (tabel FAQ kecil, jadi disaring di PHP)
        $pertanyaanBaru = array_column($baru, 1);
        $usang = DB::table('faq')->whereNotIn('pertanyaan', $pertanyaanBaru)->get(['id_faq', 'jawaban'])
            ->filter(fn ($f) => preg_match('/midtrans|virtual account|e-?wallet|qris|kartu kredit|bayar online|pembayaran online/i', $f->jawaban)
                || preg_match('/\bRp[\s.]*\d/u', $f->jawaban))
            ->pluck('id_faq')->all();

        if ($usang) {
            DB::table('faq')->whereIn('id_faq', $usang)->update(['status_aktif' => false]);
        }
    }

    public function down(): void
    {
        // Tidak ada yang dikembalikan: jawaban lama sudah tidak sesuai aplikasi.
    }
};
