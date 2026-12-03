<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/* Cek koneksi chatbot ke Groq: php artisan chatbot:tes */
Artisan::command('chatbot:tes', function () {
    $groq = app(\App\Services\Groq::class);
    $this->info('AI aktif : '.(config('services.groq.enabled') ? 'true' : 'false'));
    $this->info('Penyedia : '.$groq->penyedia());
    $this->info('Model    : '.$groq->namaModel());
    if (! filled(config('services.groq.key'))) {
        $this->error('GROQ_API_KEY belum diisi.');
    }
    $this->line('Mengirim pertanyaan uji...');
    $jawab = $groq->kirimPrompt('Apa fungsi seal tutup botol? Jawab singkat.', 'Jawab dalam Bahasa Indonesia.');
    $jawab ? $this->info("BERHASIL:\n".$jawab)
        : $this->error('GAGAL. Periksa GROQ_API_KEY, GROQ_MODEL, dan kuota Groq. Lihat storage/logs/laravel.log');
})->purpose('Tes koneksi chatbot ke Groq');

/*
 * Mengosongkan data transaksi: pesanan, pembayaran, komplain (beserta detail pesanan & pengiriman yang menempel pada pesanan)
 * dan berkas unggahannya. Data lain (admin, klien, produk, spesifikasi, FAQ, laporan) tidak disentuh.
 * Jalankan: php artisan segelprima:kosongkan-transaksi   (tambahkan --force untuk melewati konfirmasi)
 */
Artisan::command('segelprima:kosongkan-transaksi {--force : Lewati konfirmasi}', function () {
    $tabel = ['notifikasi', 'komplain', 'pembayaran', 'pengiriman', 'detail_pesanan', 'pesanan'];

    $this->line('Jumlah data saat ini:');
    foreach ($tabel as $t) {
        $this->line(sprintf('  %-15s %d', $t, \Illuminate\Support\Facades\DB::table($t)->count()));
    }

    if (! $this->option('force') && ! $this->confirm('Kosongkan semua data di atas? Tindakan ini tidak dapat dibatalkan.')) {
        $this->warn('Dibatalkan.');

        return;
    }

    \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
    foreach ($tabel as $t) {
        \Illuminate\Support\Facades\DB::table($t)->truncate(); // sekaligus mengembalikan nomor urut ke 1
    }
    \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

    // berkas unggahan yang menempel pada data tadi: bukti bayar (lama), bukti transfer, surat pemesanan, faktur, bukti komplain, logo pesanan
    foreach (['bukti-bayar', 'bukti-transfer', 'surat-pemesanan', 'faktur', 'komplain', 'logo-pesanan'] as $folder) {
        \Illuminate\Support\Facades\Storage::disk('public')->deleteDirectory($folder);
    }

    $this->info('Selesai: pesanan, pembayaran, pengiriman, komplain, dan detail pesanan sudah kosong.');
})->purpose('Kosongkan data pesanan, pembayaran, dan komplain');

/* Pesanan yang sudah sampai >3 hari dan belum ditekan "selesai" oleh klien jadi Selesai otomatis */
Artisan::command('pesanan:selesai-otomatis', function () {
    $n = \App\Models\Pesanan::where('status_pesanan', \App\Models\Pesanan::DITERIMA)
        ->whereHas('pengiriman', fn ($q) => $q->where('tanggal_terima', '<=', now()->subDays(3)))
        ->update(['status_pesanan' => \App\Models\Pesanan::SELESAI]);
    $this->info("$n pesanan diselesaikan otomatis.");
})->purpose('Selesaikan otomatis pesanan yang sudah sampai lebih dari 3 hari');

\Illuminate\Support\Facades\Schedule::command('pesanan:selesai-otomatis')->daily();