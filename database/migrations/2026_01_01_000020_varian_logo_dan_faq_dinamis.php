<?php

use App\Services\FaqOtomatis;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1) Opsi cetak logo: setiap produk foil "Polos" yang belum punya kembaran "Cetak logo 1 warna" dibuatkan varian logonya
     *    (harga +Rp15 dari produk polos, mengikuti selisih Seal Foil 28 mm Logo). Harga bisa diubah Admin di menu Produk.
     * 2) FAQ logo diperbarui (klien mengunggah logo) dan FAQ ukuran disusun dari tabel ukuran.
     * Aman dijalankan pada database lama; database baru (migrate --seed) tidak terpengaruh karena tabel masih kosong.
     */
    public function up(): void
    {
        $this->tambahVarianLogo();
        $this->perbaruiFaq();
    }

    private function tambahVarianLogo(): void
    {
        if (! Schema::hasTable('produk') || ! Schema::hasTable('opsi_cetak')) {
            return;
        }

        $opsiLogo = 'Cetak logo 1 warna';
        if (! DB::table('opsi_cetak')->where('nama_opsi', $opsiLogo)->exists()) {
            return;
        }

        $dasar = DB::table('produk')->where('opsi_cetak', 'Polos')->where('bahan', 'Aluminium foil')->where('status_aktif', true)->get();

        foreach ($dasar as $p) {
            $sudahAda = DB::table('produk')->where([
                'bahan' => $p->bahan, 'ukuran_mm' => $p->ukuran_mm, 'warna' => $p->warna,
                'metode_penyegelan' => $p->metode_penyegelan, 'opsi_cetak' => $opsiLogo,
            ])->exists();
            if ($sudahAda) {
                continue;
            }

            $mm = rtrim(rtrim(number_format((float) $p->ukuran_mm, 2, '.', ''), '0'), '.');
            // database lama masih memakai kolom harga_grosir; database baru memakai kolom harga
            $kolomHarga = Schema::hasColumn('produk', 'harga') ? 'harga' : 'harga_grosir';
            $dataLama = $kolomHarga === 'harga_grosir'
                ? ['harga_eceran' => $p->harga_eceran + 20, 'batas_kuantitas_grosir' => $p->batas_kuantitas_grosir]
                : [];

            DB::table('produk')->insert($dataLama + [
                'id_admin' => $p->id_admin,
                'nama_produk' => mb_substr($p->nama_produk.' Logo', 0, 100),
                'bahan' => $p->bahan, 'ukuran_mm' => $p->ukuran_mm, 'warna' => $p->warna,
                'metode_penyegelan' => $p->metode_penyegelan, 'opsi_cetak' => $opsiLogo,
                $kolomHarga => $p->{$kolomHarga} + 15, 'moq' => $p->moq,
                'deskripsi' => "Seal foil {$mm} mm dengan cetak logo 1 warna milik klien.",
                'foto_produk' => $p->foto_produk, 'status_aktif' => true,
            ]);
        }
    }

    private function perbaruiFaq(): void
    {
        if (! Schema::hasTable('faq') || ! Schema::hasTable('admin')) {
            return;
        }

        $jawabanLogo = 'Bisa. Pilih opsi cetak "Cetak logo 1 warna" pada detail produk, lalu unggah file logo Anda (PNG, JPG, atau JPEG, maksimal 2 MB) sebelum menambahkan ke keranjang. Admin dapat melihat logo Anda pada detail pesanan.';
        $logo = DB::table('faq')->where('pertanyaan', 'Apakah bisa cetak logo perusahaan?');
        if ($logo->exists()) {
            $logo->update(['jawaban' => $jawabanLogo, 'kata_kunci' => 'logo, cetak, sablon, print, unggah, upload']);
        } elseif ($idAdmin = DB::table('admin')->min('id_admin')) {
            DB::table('faq')->insert([
                'id_admin' => $idAdmin, 'kategori_faq' => 'Produk', 'pertanyaan' => 'Apakah bisa cetak logo perusahaan?',
                'jawaban' => $jawabanLogo, 'kata_kunci' => 'logo, cetak, sablon, print, unggah, upload', 'status_aktif' => true,
            ]);
        }

        FaqOtomatis::sinkronUkuran();
    }

    public function down(): void
    {
        // Varian produk dan jawaban FAQ tidak dikembalikan.
    }
};
