<?php

namespace App\Services;

use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pembuat dokumen PDF pesanan (Barryvdh DomPDF) yang disimpan di storage/app/public:
 *  - Surat Pemesanan (tanpa harga)  -> surat-pemesanan/
 *  - Faktur (rincian harga, total, rekening tujuan transfer) -> faktur/
 *
 * Nama berkas diberi kode acak karena folder public dapat dibuka lewat URL /storage/...;
 * dengan begitu faktur (berisi harga) tidak bisa ditebak dari nomor pesanan. Pengunduhan oleh Klien/Admin
 * selalu lewat route yang memeriksa kepemilikan.
 */
class DokumenPesanan
{
    public const FOLDER_SURAT = 'surat-pemesanan';
    public const FOLDER_FAKTUR = 'faktur';

    /** Membuat (atau membuat ulang) Surat Pemesanan lalu mengisi pesanan.file_surat. Mengembalikan path di disk public. */
    public static function buatSurat(Pesanan $pesanan): string
    {
        $pesanan->loadMissing(['klien', 'detail']);

        $isi = Pdf::loadView('pdf.surat-pemesanan', ['pesanan' => $pesanan])
            ->setPaper('a4', 'portrait')->output();

        $path = self::simpan(self::FOLDER_SURAT, $pesanan->nomor_surat, $isi, $pesanan->file_surat);
        $pesanan->update(['file_surat' => $path]);

        return $path;
    }

    /** Membuat (atau membuat ulang) Faktur lalu mengisi pesanan.file_faktur. Harga harus sudah ditetapkan. */
    public static function buatFaktur(Pesanan $pesanan): string
    {
        $pesanan->loadMissing(['klien', 'detail']);

        $isi = Pdf::loadView('pdf.faktur', ['pesanan' => $pesanan, 'bank' => config('services.bank')])
            ->setPaper('a4', 'portrait')->output();

        $path = self::simpan(self::FOLDER_FAKTUR, (string) $pesanan->nomor_faktur, $isi, $pesanan->file_faktur);
        $pesanan->update(['file_faktur' => $path]);

        return $path;
    }

    /** Path surat yang pasti ada di disk (dibuat ulang bila berkasnya hilang) */
    public static function pastikanSurat(Pesanan $pesanan): string
    {
        $path = $pesanan->file_surat;

        return $path && Storage::disk('public')->exists($path) ? $path : self::buatSurat($pesanan);
    }

    /** Path faktur yang pasti ada di disk (dibuat ulang bila berkasnya hilang). Pesanan harus sudah punya nomor faktur. */
    public static function pastikanFaktur(Pesanan $pesanan): string
    {
        $path = $pesanan->file_faktur;

        return $path && Storage::disk('public')->exists($path) ? $path : self::buatFaktur($pesanan);
    }

    private static function simpan(string $folder, string $nomor, string $isi, ?string $lama): string
    {
        $path = $folder.'/'.Str::slug($nomor, '-').'-'.Str::lower(Str::random(12)).'.pdf';
        Storage::disk('public')->put($path, $isi);

        if ($lama && $lama !== $path) {
            Storage::disk('public')->delete($lama);
        }

        return $path;
    }
}
