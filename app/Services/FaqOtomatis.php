<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * FAQ yang jawabannya mengikuti data master, supaya chatbot selalu sesuai kondisi aplikasi.
 * - "Bahan apa yang tersedia?"             disusun dari tabel `bahan`
 * - "Warna apa yang tersedia?"             disusun dari tabel `warna`
 * - "Ukuran apa yang tersedia?"            disusun dari tabel `ukuran` (diameter dalam mm)
 * - "Metode penyegelan apa yang tersedia?" disusun dari tabel `metode_penyegelan`
 * - "Opsi cetak apa yang tersedia?"        disusun dari tabel `opsi_cetak`
 * Diperbarui otomatis setiap Admin menambah, mengubah, atau menghapus data master terkait.
 */
class FaqOtomatis
{
    public const PERTANYAAN_BAHAN = 'Bahan apa yang tersedia?';
    public const PERTANYAAN_WARNA = 'Warna apa yang tersedia?';
    public const PERTANYAAN_UKURAN = 'Ukuran apa yang tersedia?';
    public const PERTANYAAN_METODE = 'Metode penyegelan apa yang tersedia?';
    public const PERTANYAAN_CETAK = 'Opsi cetak apa yang tersedia?';

    private const KATA_KUNCI_BAHAN = 'bahan, material, aluminium, foil, pulp, board, kertas, tersedia';
    private const KATA_KUNCI_WARNA = 'warna, abu, abu-abu, metalik, metalic, tersedia';
    private const KATA_KUNCI_UKURAN = 'ukuran, mm, diameter, tersedia';
    private const KATA_KUNCI_METODE = 'metode, penyegelan, segel, induksi, induction, pressure, tersedia';
    private const KATA_KUNCI_CETAK = 'opsi, cetak, logo, polos, print, sablon, tersedia';

    /** Contoh: "Bahan seal yang tersedia: Aluminium foil dan Kertas pulp board. Pilih bahan sesuai kebutuhan produk Anda di halaman Produk." */
    public static function jawabanBahan(): string
    {
        $daftar = DB::table('bahan')->orderBy('nama_bahan')->pluck('nama_bahan')->all();

        return $daftar
            ? 'Bahan seal yang tersedia: '.self::rangkai($daftar).'. Pilih bahan sesuai kebutuhan produk Anda di halaman Produk.'
            : 'Daftar bahan belum tersedia. Silakan hubungi admin.';
    }

    /** Contoh: "Warna seal yang tersedia: Abu-abu dan Abu-abu metalik. Pilih warna sesuai kebutuhan Anda di halaman Produk." */
    public static function jawabanWarna(): string
    {
        $daftar = DB::table('warna')->orderBy('nama_warna')->pluck('nama_warna')->all();

        return $daftar
            ? 'Warna seal yang tersedia: '.self::rangkai($daftar).'. Pilih warna sesuai kebutuhan Anda di halaman Produk.'
            : 'Daftar warna belum tersedia. Silakan hubungi admin.';
    }

    /** Contoh: "Ukuran (diameter) yang tersedia: Ø 20, 24, 28, 32, 38, dan 45 mm. Pilih sesuai diameter mulut botol Anda." */
    public static function jawabanUkuran(): string
    {
        $daftar = DB::table('ukuran')->orderBy('nilai_mm')->pluck('nilai_mm')
            ->map(fn ($mm) => rtrim(rtrim(number_format((float) $mm, 2, ',', '.'), '0'), ','))
            ->all();

        if (! $daftar) {
            return 'Daftar ukuran standar belum tersedia. Silakan cek halaman Produk atau hubungi admin.';
        }

        return 'Ukuran (diameter) yang tersedia: Ø '.self::rangkai($daftar).' mm. Pilih sesuai diameter mulut botol Anda.';
    }

    /** Contoh: "Metode penyegelan yang tersedia: Induction sealing dan Pressure sensitive. Pilih saat memesan di halaman detail produk." */
    public static function jawabanMetode(): string
    {
        $daftar = DB::table('metode_penyegelan')->orderBy('nama_metode')->pluck('nama_metode')->all();

        return $daftar
            ? 'Metode penyegelan yang tersedia: '.self::rangkai($daftar).'. Anda memilihnya sendiri saat memesan di halaman detail produk.'
            : 'Daftar metode penyegelan belum tersedia. Silakan hubungi admin.';
    }

    /** Contoh: "Opsi cetak yang tersedia: Polos dan Cetak logo 1 warna. Pilih saat memesan ..." */
    public static function jawabanCetak(): string
    {
        $daftar = DB::table('opsi_cetak')->orderBy('nama_opsi')->pluck('nama_opsi')->all();

        return $daftar
            ? 'Opsi cetak yang tersedia: '.self::rangkai($daftar).'. Anda memilihnya sendiri saat memesan di halaman detail produk; untuk opsi cetak logo, unggah file logo Anda (PNG, JPG, atau JPEG, maksimal 2 MB).'
            : 'Daftar opsi cetak belum tersedia. Silakan hubungi admin.';
    }

    private static function rangkai(array $daftar): string
    {
        return count($daftar) === 1
            ? $daftar[0]
            : implode(', ', array_slice($daftar, 0, -1)).' dan '.end($daftar);
    }

    /** Perbarui (atau buat bila belum ada) FAQ terkait. Status aktif/nonaktif yang diatur Admin tidak diubah. */
    public static function sinkronBahan(?int $idAdmin = null): void
    {
        self::sinkron(self::PERTANYAAN_BAHAN, self::jawabanBahan(), self::KATA_KUNCI_BAHAN, $idAdmin);
    }

    public static function sinkronWarna(?int $idAdmin = null): void
    {
        self::sinkron(self::PERTANYAAN_WARNA, self::jawabanWarna(), self::KATA_KUNCI_WARNA, $idAdmin);
    }

    public static function sinkronUkuran(?int $idAdmin = null): void
    {
        self::sinkron(self::PERTANYAAN_UKURAN, self::jawabanUkuran(), self::KATA_KUNCI_UKURAN, $idAdmin);
    }

    public static function sinkronMetode(?int $idAdmin = null): void
    {
        self::sinkron(self::PERTANYAAN_METODE, self::jawabanMetode(), self::KATA_KUNCI_METODE, $idAdmin);
    }

    public static function sinkronCetak(?int $idAdmin = null): void
    {
        self::sinkron(self::PERTANYAAN_CETAK, self::jawabanCetak(), self::KATA_KUNCI_CETAK, $idAdmin);
    }

    private static function sinkron(string $pertanyaan, string $jawaban, string $kataKunci, ?int $idAdmin): void
    {
        $faq = DB::table('faq')->where('pertanyaan', $pertanyaan);

        if ($faq->exists()) {
            $faq->update(['jawaban' => $jawaban, 'kata_kunci' => $kataKunci]);

            return;
        }

        $idAdmin = $idAdmin ?: DB::table('admin')->min('id_admin');
        if ($idAdmin) {
            DB::table('faq')->insert([
                'id_admin' => $idAdmin, 'kategori_faq' => 'Produk', 'pertanyaan' => $pertanyaan,
                'jawaban' => $jawaban, 'kata_kunci' => $kataKunci, 'status_aktif' => true,
            ]);
        }
    }
}