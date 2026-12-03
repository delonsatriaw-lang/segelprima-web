<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Bahan;
use App\Models\Faq;
use App\Models\Klien;
use App\Models\MetodePenyegelan;
use App\Models\OpsiCetak;
use App\Models\Produk;
use App\Models\Ukuran;
use App\Models\Warna;
use App\Services\FaqOtomatis;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data awal aplikasi (php artisan migrate:fresh --seed): admin, klien, master spesifikasi, produk, dan FAQ.
 * Data transaksi (pesanan, pembayaran, pengiriman, komplain) sengaja tidak diisi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        /* ---------------- Admin & Klien ---------------- */
        $admin = Admin::create([
            'nama_admin' => 'Admin Segel Prima', 'email' => 'admin@segelprima.test',
            'password' => Hash::make('password123'), 'nomor_telepon' => '081200000001',
        ]);

        $klien = collect([
            ['PT Sinar Botol Nusantara', '01.234.567.8-901.000', 'Jl. Industri Raya No. 12, Tangerang, Banten 15710', 'Rina Wijaya', 'klien@segelprima.test', '081234567890'],
            ['CV Maju Kemasan', '02.345.678.9-012.000', 'Jl. Raya Bekasi Km 22, Cakung, Jakarta Timur 13910', 'Hendra Saputra', 'majukemasan@segelprima.test', '081398765432'],
            ['PT Tirta Jaya', '03.456.789.0-123.000', 'Kawasan Industri Jababeka Blok C5, Cikarang 17530', 'Dewi Lestari', 'tirtajaya@segelprima.test', '081511223344'],
            ['UD Berkah', '9120001234567', 'Jl. Pahlawan No. 45, Sidoarjo, Jawa Timur 61213', 'Ahmad Fauzi', 'udberkah@segelprima.test', '085677889900'],
        ])->map(fn ($k) => tap(Klien::create([
            'nama_perusahaan' => $k[0], 'npwp_nib' => $k[1], 'alamat_lengkap' => $k[2],
            'contact_person' => $k[3], 'email' => $k[4], 'nomor_telepon' => $k[5],
            'password' => Hash::make('password123'),
        ]), fn ($klien) => $klien->forceFill(['email_verified_at' => now()])->save())); // akun contoh dianggap sudah terverifikasi

        /* ---------------- Produk ---------------- */
        // Produk dibentuk dari bahan, ukuran, dan warna. Metode penyegelan & opsi cetak dipilih klien saat memesan.
        $foil = 'Aluminium foil';
        $pulp = 'Kertas pulp board';
        $induksi = 'Induction sealing';
        $tekanan = 'Pressure sensitive';
        $metalik = 'Abu-abu metalik';
        $abu = 'Abu-abu';
        $polos = 'Polos';
        $logo = 'Cetak logo 1 warna';

        // Daftar pilihan (dikelola admin lewat menu Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak)
        foreach ([$foil, $pulp] as $nama) {
            Bahan::firstOrCreate(['nama_bahan' => $nama]);
        }
        foreach ([20, 28, 32, 38, 45] as $mm) {
            Ukuran::firstOrCreate(['nilai_mm' => $mm]);
        }
        foreach ([$metalik, $abu] as $nama) {
            Warna::firstOrCreate(['nama_warna' => $nama]);
        }
        foreach ([$induksi, $tekanan] as $nama) {
            MetodePenyegelan::firstOrCreate(['nama_metode' => $nama]);
        }
        foreach ([$polos, $logo] as $nama) {
            OpsiCetak::firstOrCreate(['nama_opsi' => $nama]);
        }

        // Produk = bahan + ukuran + warna. Nama dibentuk otomatis: "Seal Aluminium foil 28 mm Abu-abu metalik".
        // Metode penyegelan & opsi cetak tidak melekat pada produk: klien memilihnya sendiri saat memesan.
        $buatProduk = function ($bahan, $mm, $warna, $harga, $desk) use ($admin) {
            $produk = Produk::create([
                'id_admin' => $admin->id_admin, 'nama_produk' => Produk::namaBaku($bahan, $mm, $warna),
                'bahan' => $bahan, 'ukuran_mm' => $mm, 'warna' => $warna,
                'harga' => $harga, 'moq' => Produk::MOQ_STANDAR, 'cocok_untuk' => $desk, 'deskripsi' => Produk::deskripsiBaku($bahan, $mm, $warna, $desk), 'status_aktif' => true,
                'stok' => 50000, // stok produk jadi awal (pcs)
            ]);

            // foto produk bawaan (database/seeders/foto-produk/<bahan>_<ukuran>mm_<warna>.jpg), bila tersedia
            $nama = Str::slug($bahan).'_'.$mm.'mm_'.Str::slug($warna).'.jpg';
            $sumber = database_path('seeders/foto-produk/'.$nama);
            if (is_file($sumber)) {
                Storage::disk('public')->put('produk/'.$nama, file_get_contents($sumber));
                $produk->update(['foto_produk' => 'produk/'.$nama]);
            }

            return $produk;
        };

        $buatProduk($foil, 20, $metalik, 120, ['Botol plastik PET', 'Botol plastik HDPE', 'Botol kaca']);
        $buatProduk($foil, 28, $metalik, 120, ['Botol plastik PET', 'Botol plastik HDPE', 'Botol kaca']);
        $buatProduk($foil, 32, $abu, 120, ['Botol plastik PET', 'Botol plastik HDPE', 'Botol kaca']);
        $buatProduk($foil, 38, $metalik, 140, ['Botol plastik PET', 'Botol plastik HDPE', 'Botol kaca']);
        $buatProduk($foil, 45, $abu, 155, ['Toples (jar)', 'Botol kaca']);
        $buatProduk($pulp, 28, $abu, 90, ['Botol plastik PET', 'Botol plastik HDPE', 'Botol plastik PP']);

        /* ---------------- FAQ ---------------- */
        $faq = [
            ['Pemesanan', 'Berapa minimal pemesanan?', 'Minimal pemesanan (MOQ) umumnya 100 pcs per produk. Angka pastinya tertera di halaman detail produk.', 'moq, minimal, minimum, pesan'],
            ['Produk', 'Apakah stok produk selalu tersedia?', 'Stok produk jadi tertera di halaman produk dan detail produk. Jumlah pesanan tidak boleh melebihi stok yang tersedia; bila stok habis, produk belum dapat dipesan sampai Admin mengisi ulang stoknya.', 'stok, tersedia, habis, ready, sisa'],
            ['Produk', FaqOtomatis::PERTANYAAN_BAHAN, FaqOtomatis::jawabanBahan(), 'bahan, material, aluminium, foil, pulp, board, kertas, tersedia'],
            ['Produk', FaqOtomatis::PERTANYAAN_WARNA, FaqOtomatis::jawabanWarna(), 'warna, abu, abu-abu, metalik, metalic, tersedia'],
            ['Produk', FaqOtomatis::PERTANYAAN_UKURAN, FaqOtomatis::jawabanUkuran(), 'ukuran, mm, diameter, tersedia'],
            ['Produk', FaqOtomatis::PERTANYAAN_METODE, FaqOtomatis::jawabanMetode(), 'metode, penyegelan, segel, induksi, induction, pressure, tersedia'],
            ['Produk', FaqOtomatis::PERTANYAAN_CETAK, FaqOtomatis::jawabanCetak(), 'opsi, cetak, logo, polos, print, sablon, tersedia'],
            ['Pembayaran', 'Metode bayar apa saja?', 'Pembayaran dilakukan lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi. Unggah bukti transfer di halaman pesanan untuk diverifikasi tim kami.', 'transfer, bank, bayar, pembayaran, faktur, bukti, rekening'],
            ['Produk', 'Apa bedanya induction sealing dan pressure sensitive?', 'Induction sealing direkatkan dengan mesin induksi sehingga segel sangat rapat dan tahan bocor. Pressure sensitive cukup ditekan oleh tutup botol tanpa mesin.', 'induction, induksi, pressure, metode, segel'],
            ['Produk', 'Apakah bisa cetak logo perusahaan?', 'Bisa. Pilih opsi cetak "Cetak logo 1 warna" pada detail produk, lalu unggah file logo Anda (PNG, JPG, atau JPEG, maksimal 2 MB) sebelum menambahkan ke keranjang. Admin dapat melihat logo Anda pada detail pesanan.', 'logo, cetak, sablon, print, unggah, upload'],
            ['Pengiriman', 'Berapa lama pesanan dikirim?', 'Pesanan diproses 2–5 hari kerja setelah pembayaran diterima, lalu diantar langsung oleh kurir internal Segel Prima. Pengiriman hanya melayani wilayah Jabodetabek (Jakarta, Bogor, Depok, Tangerang, Bekasi).', 'kirim, pengiriman, lama, kurir, antar'],
            ['Produk', 'Apa fungsi seal tutup botol?', 'Seal tutup botol menutup rapat mulut botol agar isi tidak bocor, tidak terkontaminasi debu atau udara, tetap segar, dan menjadi segel keaslian (tanda bahwa kemasan belum pernah dibuka).', 'fungsi, kegunaan, manfaat, guna, seal'],
            ['Pemesanan', 'Bagaimana cara memesan?', 'Pilih produk (bahan, ukuran, warna) di menu Produk, tentukan metode penyegelan dan opsi cetak, isi jumlah minimal sesuai MOQ lalu masukkan ke keranjang, checkout dan konfirmasi pesanan. Surat pemesanan (PDF) dibuat otomatis, lalu tim kami menetapkan harga dan menerbitkan faktur. Setelah itu transfer sesuai faktur dan unggah bukti transfer; pesanan diproses setelah pembayaran diverifikasi, lalu dikirim.', 'cara, pesan, memesan, order, beli, checkout, surat, faktur'],
            ['Komplain', 'Bagaimana jika barang rusak atau kurang?', 'Ajukan komplain dari halaman detail pesanan dengan menyertakan foto bukti. Setiap pesanan hanya dapat dikomplain satu kali, jadi tuliskan semua masalah sekaligus. Admin akan meninjau dan memberikan penyelesaian.', 'rusak, kurang, komplain, retur, cacat'],
        ];
        foreach ($faq as $f) {
            Faq::create([
                'id_admin' => $admin->id_admin, 'kategori_faq' => $f[0], 'pertanyaan' => $f[1],
                'jawaban' => $f[2], 'kata_kunci' => $f[3], 'status_aktif' => true,
            ]);
        }

        // Data pesanan, pembayaran, pengiriman, dan komplain sengaja dikosongkan:
        // semuanya akan terisi dari transaksi nyata klien lewat aplikasi.
    }
}
