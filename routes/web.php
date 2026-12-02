<?php

use App\Http\Controllers\ManajerAdminController;
use App\Http\Controllers\ManajerChatbotController;
use App\Http\Controllers\ManajerFAQController;
use App\Http\Controllers\ManajerKlienController;
use App\Http\Controllers\ManajerKomplainController;
use App\Http\Controllers\ManajerLaporanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ManajerPembayaranController;
use App\Http\Controllers\ManajerPengirimanController;
use App\Http\Controllers\ManajerPesananController;
use App\Http\Controllers\ManajerProdukController;
use App\Http\Controllers\ManajerSpesifikasiController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Nama controller mengikuti class diagram:
| ManajerKlien, ManajerAdmin, ManajerProduk, ManajerPesanan,
| ManajerPembayaran, ManajerPengiriman, ManajerKomplain, ManajerFAQ,
| ManajerChatbot, ManajerLaporan
|--------------------------------------------------------------------------
*/

/* ---------- Berkas unggahan (/storage/...) ----------
   Di Railway tautan simbolis public/storage tidak ada (dan tidak ikut di git), sehingga alamat /storage/... jadi 404.
   Rute ini melayani berkas langsung dari disk "public". Bila tautan simbolis ada, server web yang melayani lebih dulu.
   Foto produk terbuka untuk umum (dipakai di beranda); bukti transfer, logo, komplain, dsb. hanya untuk yang sudah login. */
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..') || str_contains($path, "\0")) {
        abort(404);
    }
    if (! str_starts_with($path, 'produk/') && ! auth('klien')->check() && ! auth('admin')->check()) {
        abort(404);
    }
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('storage.berkas');

/* ---------- Halaman yang boleh dilihat tamu: beranda & daftar produk ----------
   Tamu bisa melihat daftar produk; saat memilih salah satu produk baru diarahkan ke halaman masuk,
   lalu otomatis kembali ke detail produk tersebut setelah masuk. */
Route::middleware('tanpa.admin')->group(function () {
    Route::get('/', [ManajerProdukController::class, 'tampilBeranda'])->name('beranda');
    Route::get('/produk', [ManajerProdukController::class, 'filterProduk'])->name('produk.index');
});

/* ---------- Detail produk & Chatbot (khusus klien): tamu otomatis diarahkan ke halaman masuk ---------- */
Route::middleware('auth:klien')->group(function () {
    Route::get('/produk/{produk}', [ManajerProdukController::class, 'tampilDetailProduk'])->name('produk.show');
    Route::get('/produk/{produk}/spesifikasi', [ManajerProdukController::class, 'pilihSpesifikasi'])->name('produk.spesifikasi');

    Route::get('/chatbot', [ManajerChatbotController::class, 'menggunakanChatbot'])->name('chatbot');
    Route::post('/chatbot', [ManajerChatbotController::class, 'kirimPertanyaan'])->name('chatbot.kirim');
    Route::post('/chatbot/reset', [ManajerChatbotController::class, 'reset'])->name('chatbot.reset');
});

/* ---------- Autentikasi (satu halaman masuk untuk Klien & Admin) ---------- */
Route::middleware('guest:klien,admin')->group(function () {
    Route::get('/registrasi', [ManajerKlienController::class, 'tampilRegistrasi'])->name('registrasi');
    Route::post('/registrasi', [ManajerKlienController::class, 'registrasi'])->name('registrasi.simpan');
    Route::get('/login', [ManajerKlienController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [ManajerKlienController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');

    // Lupa kata sandi (Klien): kirim tautan reset ke email -> form kata sandi baru
    Route::get('/lupa-password', [ManajerKlienController::class, 'tampilLupaPassword'])->name('password.request');
    Route::post('/lupa-password', [ManajerKlienController::class, 'kirimTautanReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [ManajerKlienController::class, 'tampilResetPassword'])->name('password.reset');
    Route::post('/reset-password', [ManajerKlienController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

/* ---------- Verifikasi email Klien (tautan bertanda tangan dari email; bisa dibuka tanpa login) ---------- */
Route::get('/email/verifikasi/{id}/{hash}', [ManajerKlienController::class, 'verifikasiEmail'])
    ->middleware(['signed', 'throttle:10,1'])->whereNumber('id')->name('verifikasi.email');
Route::post('/email/verifikasi/kirim-ulang', [ManajerKlienController::class, 'kirimUlangVerifikasi'])
    ->middleware(['auth:klien', 'throttle:3,1'])->name('verifikasi.kirim-ulang');
Route::middleware('auth:klien,admin')->group(function () {
    Route::get('/logout', [ManajerKlienController::class, 'tampilKonfirmasiLogout'])->name('logout.konfirmasi');
    Route::post('/logout', [ManajerKlienController::class, 'logout'])->name('logout');
});

/* ---------- Halaman Klien ---------- */
Route::middleware('auth:klien')->group(function () {
    // Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/cek', [NotifikasiController::class, 'cek'])->name('notifikasi.cek');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->whereNumber('id')->name('notifikasi.baca');
    Route::delete('/notifikasi', [NotifikasiController::class, 'hapusSemua'])->name('notifikasi.hapus-semua');
    Route::delete('/notifikasi/pesanan/{idPesanan}', [NotifikasiController::class, 'hapusGrup'])->whereNumber('idPesanan')->name('notifikasi.hapus-grup');
    Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'hapus'])->whereNumber('id')->name('notifikasi.hapus');

    // Akun saya & hapus akun
    Route::get('/akun', [ManajerKlienController::class, 'tampilAkun'])->name('akun');
    Route::get('/akun/ubah', [ManajerKlienController::class, 'tampilUbahAkun'])->name('akun.ubah');
    Route::put('/akun', [ManajerKlienController::class, 'ubahAkun'])->name('akun.update');
    Route::put('/akun/password', [ManajerKlienController::class, 'ubahPassword'])->middleware('throttle:5,1')->name('akun.password');
    Route::get('/akun/hapus', [ManajerKlienController::class, 'tampilKonfirmasiHapusAkun'])->name('akun.hapus.konfirmasi');
    Route::delete('/akun', [ManajerKlienController::class, 'hapusAkun'])->middleware('throttle:5,1')->name('akun.hapus');

    // Keranjang & pemesanan
    Route::get('/keranjang', [ManajerPesananController::class, 'tampilKeranjang'])->name('keranjang');
    Route::post('/keranjang', [ManajerPesananController::class, 'tambahKeranjang'])->name('keranjang.tambah');
    Route::post('/keranjang/pilih', [ManajerPesananController::class, 'pilihKeranjang'])->name('keranjang.pilih');
    Route::patch('/keranjang/{baris}', [ManajerPesananController::class, 'ubahKeranjang'])->name('keranjang.ubah');
    Route::delete('/keranjang/{baris}', [ManajerPesananController::class, 'hapusKeranjang'])->name('keranjang.hapus');
    Route::post('/keranjang/{baris}/logo', [ManajerPesananController::class, 'ubahLogo'])->name('keranjang.logo');
    // Membuat pesanan hanya untuk Klien yang emailnya sudah diverifikasi
    Route::middleware('email.terverifikasi')->group(function () {
        Route::get('/checkout', [ManajerPesananController::class, 'tampilCheckout'])->name('checkout');
        Route::post('/checkout', [ManajerPesananController::class, 'simpanCheckout'])->name('checkout.simpan');
        Route::get('/checkout/konfirmasi', [ManajerPesananController::class, 'tampilKonfirmasiPesanan'])->name('checkout.konfirmasi');
        Route::post('/checkout/konfirmasi', [ManajerPesananController::class, 'membuatPesanan'])->name('pesanan.buat');
    });

    // Pesanan saya
    Route::get('/pesanan', [ManajerPesananController::class, 'tampilDaftarPesanan'])->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', [ManajerPesananController::class, 'tampilDetailPesanan'])->name('pesanan.show');
    Route::get('/pesanan/{pesanan}/berhasil', [ManajerPesananController::class, 'tampilPesananBerhasil'])->name('pesanan.berhasil');
    Route::get('/pesanan/{pesanan}/surat', [ManajerPesananController::class, 'unduhSurat'])->name('pesanan.surat');
    Route::get('/pesanan/{pesanan}/faktur', [ManajerPesananController::class, 'unduhFaktur'])->name('pesanan.faktur');
    Route::get('/pesanan/{pesanan}/terima', [ManajerPesananController::class, 'tampilKonfirmasiPenerimaan'])->name('pesanan.terima');
    Route::get('/pesanan/{pesanan}/batal', [ManajerPesananController::class, 'tampilFormBatal'])->name('pesanan.batal');
    Route::post('/pesanan/{pesanan}/batal', [ManajerPesananController::class, 'batalkanPesanan'])->name('pesanan.batal.simpan');
    Route::post('/pesanan/{pesanan}/terima', [ManajerPesananController::class, 'menerimaPesanan'])->name('pesanan.terima.simpan');

    // Pembayaran transfer bank: lihat rekening & faktur, unggah bukti transfer
    Route::get('/pesanan/{pesanan}/bayar', [ManajerPembayaranController::class, 'tampilPembayaran'])->name('pembayaran.form');
    Route::post('/pesanan/{pesanan}/bayar', [ManajerPembayaranController::class, 'melakukanPembayaran'])->name('pembayaran.unggah');

    // Komplain
    Route::get('/komplain', [ManajerKomplainController::class, 'tampilStatusKomplain'])->name('komplain.index');
    Route::get('/komplain/ajukan', [ManajerKomplainController::class, 'tampilFormKomplain'])->name('komplain.form');
    Route::post('/komplain', [ManajerKomplainController::class, 'mengajukanKomplain'])->name('komplain.simpan');
    Route::get('/komplain/{komplain}/berhasil', [ManajerKomplainController::class, 'tampilKonfirmasiKomplain'])->name('komplain.berhasil');
});

/* ---------- Login Admin (terpisah dari login klien) ---------- */
Route::middleware('guest:klien,admin')->group(function () {
    Route::get('/admin/login', [ManajerAdminController::class, 'tampilLogin'])->name('admin.login');
    Route::post('/admin/login', [ManajerAdminController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.proses');
});

/* ---------- Panel Admin ---------- */
Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::get('/', [ManajerAdminController::class, 'tampilDashboard'])->name('dashboard');

    // Notifikasi
    Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('notifikasi/cek', [NotifikasiController::class, 'cek'])->name('notifikasi.cek');
    Route::get('notifikasi/diagnosa', [NotifikasiController::class, 'diagnosa'])->name('notifikasi.diagnosa');
    Route::post('notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->whereNumber('id')->name('notifikasi.baca');
    Route::delete('notifikasi', [NotifikasiController::class, 'hapusSemua'])->name('notifikasi.hapus-semua');
    Route::delete('notifikasi/pesanan/{idPesanan}', [NotifikasiController::class, 'hapusGrup'])->whereNumber('idPesanan')->name('notifikasi.hapus-grup');
    Route::delete('notifikasi/{id}', [NotifikasiController::class, 'hapus'])->whereNumber('id')->name('notifikasi.hapus');

    // Produk
    Route::get('produk', [ManajerProdukController::class, 'tampilDaftarProduk'])->name('produk.index');
    Route::post('produk', [ManajerProdukController::class, 'simpanProduk'])->name('produk.store');
    Route::get('produk/{produk}/edit', [ManajerProdukController::class, 'tampilUbahProduk'])->name('produk.edit');
    Route::put('produk/{produk}', [ManajerProdukController::class, 'ubahProduk'])->name('produk.update');
    Route::delete('produk/{produk}', [ManajerProdukController::class, 'hapusProduk'])->name('produk.destroy');
    Route::post('urungkan', [\App\Http\Controllers\UrungkanController::class, 'urungkan'])->name('urungkan');

    // Master spesifikasi produk (dropdown di halaman Produk): Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak
    foreach (ManajerSpesifikasiController::JENIS as $jenis => $cfg) {
        Route::get($cfg['slug'], [ManajerSpesifikasiController::class, 'daftar'])->defaults('jenis', $jenis)->name($cfg['slug'].'.index');
        Route::post($cfg['slug'], [ManajerSpesifikasiController::class, 'simpan'])->defaults('jenis', $jenis)->name($cfg['slug'].'.store');
        Route::put($cfg['slug'].'/{id}', [ManajerSpesifikasiController::class, 'ubah'])->defaults('jenis', $jenis)->whereNumber('id')->name($cfg['slug'].'.update');
        Route::delete($cfg['slug'].'/{id}', [ManajerSpesifikasiController::class, 'hapus'])->defaults('jenis', $jenis)->whereNumber('id')->name($cfg['slug'].'.destroy');
        if ($cfg['pakai'][0] === 'produk') {
            Route::patch($cfg['slug'].'/{id}/ketersediaan', [ManajerSpesifikasiController::class, 'ubahKetersediaan'])->defaults('jenis', $jenis)->whereNumber('id')->name($cfg['slug'].'.ketersediaan');
        }
    }

    // Pesanan
    Route::get('pesanan', [ManajerPesananController::class, 'mengelolaPesanan'])->name('pesanan.index');
    Route::patch('pesanan/{pesanan}/pengembalian-dana', [ManajerPesananController::class, 'kembalikanDana'])->name('pesanan.pengembalian-dana');
    Route::get('pesanan/{pesanan}/surat', [ManajerPesananController::class, 'unduhSuratAdmin'])->name('pesanan.surat');
    Route::get('pesanan/{pesanan}/faktur', [ManajerPesananController::class, 'unduhFakturAdmin'])->name('pesanan.faktur');

    // Penawaran harga (Admin mengisi harga per pcs sesuai keputusan Owner) -> faktur
    Route::patch('pesanan/{pesanan}/harga', [ManajerPesananController::class, 'tetapkanHarga'])->name('pesanan.harga');

    // Daftar pembayaran (bukti transfer) + verifikasi
    Route::get('pembayaran', [ManajerPembayaranController::class, 'mengelolaPembayaran'])->name('pembayaran.index');
    Route::patch('pesanan/{pesanan}/verifikasi-pembayaran', [ManajerPembayaranController::class, 'verifikasiPembayaran'])->name('pesanan.verifikasi-pembayaran');
    Route::patch('pesanan/{pesanan}/tolak-pembayaran', [ManajerPembayaranController::class, 'tolakPembayaran'])->name('pesanan.tolak-pembayaran');

    // Pengiriman
    Route::get('pengiriman', [ManajerPengirimanController::class, 'mengelolaPengiriman'])->name('pengiriman.index');
    Route::post('pengiriman', [ManajerPengirimanController::class, 'simpanPengiriman'])->name('pengiriman.store');
    Route::put('pengiriman/{pengiriman}', [ManajerPengirimanController::class, 'ubahPengiriman'])->name('pengiriman.update');
    Route::post('pengiriman/{pengiriman}/tiba', [ManajerPengirimanController::class, 'tandaiTiba'])->name('pengiriman.tiba');
    Route::put('pengiriman-ulang/{pengirimanUlang}', [ManajerPengirimanController::class, 'ubahPengirimanUlang'])->name('pengiriman.ulang.update');
    Route::post('pengiriman-ulang/{pengirimanUlang}/tiba', [ManajerPengirimanController::class, 'tandaiTibaUlang'])->name('pengiriman.ulang.tiba');

    // Komplain
    Route::get('komplain', [ManajerKomplainController::class, 'mengelolaKomplain'])->name('komplain.index');
    Route::put('komplain/{komplain}', [ManajerKomplainController::class, 'tanggapiKomplain'])->name('komplain.update');
    Route::post('komplain/{komplain}/refund', [ManajerKomplainController::class, 'refundKomplain'])->name('komplain.refund');
    Route::post('komplain/{komplain}/kirim-ulang', [ManajerKomplainController::class, 'kirimUlangKomplain'])->name('komplain.kirim-ulang');
    Route::post('komplain/{komplain}/selesai', [ManajerKomplainController::class, 'selesaikanKomplain'])->name('komplain.selesai');

    // FAQ
    Route::get('faq', [ManajerFAQController::class, 'mengelolaFAQ'])->name('faq.index');
    Route::post('faq', [ManajerFAQController::class, 'tambah'])->name('faq.store');
    Route::put('faq/{faq}', [ManajerFAQController::class, 'ubah'])->name('faq.update');
    Route::delete('faq/{faq}', [ManajerFAQController::class, 'hapus'])->name('faq.destroy');

    // Laporan penjualan
    Route::get('laporan', [ManajerLaporanController::class, 'tampilFormLaporan'])->name('laporan.index');
    Route::post('laporan', [ManajerLaporanController::class, 'membuatLaporanPenjualan'])->name('laporan.buat');
    Route::get('laporan/{laporan}', [ManajerLaporanController::class, 'tampilHasilLaporan'])->name('laporan.show');
    Route::get('laporan/{laporan}/unduh/{format}', [ManajerLaporanController::class, 'unduhLaporan'])
        ->whereIn('format', ['pdf', 'excel'])->name('laporan.unduh');
    Route::delete('laporan/{laporan}', [ManajerLaporanController::class, 'hapusLaporan'])->name('laporan.destroy');
});
