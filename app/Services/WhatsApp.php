<?php

namespace App\Services;

use Illuminate\Support\HtmlString;

/**
 * Tautan WhatsApp (wa.me) untuk tombol "Tanya info lebih lanjut via WhatsApp" dan jawaban chatbot.
 * Nomor dibaca dari config('services.whatsapp.nomor') (env WHATSAPP_NUMBER, format 62xxxxxxxxxx).
 */
class WhatsApp
{
    public const LABEL = 'Tanya info lebih lanjut via WhatsApp';

    /** Nomor hanya angka berawalan 62; kosong bila belum diisi / masih placeholder */
    public static function nomor(): string
    {
        $angka = preg_replace('/\D+/', '', (string) config('services.whatsapp.nomor'));

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        }

        // "62" + placeholder "xxxxxxxxxx" menyisakan 2 angka saja: dianggap belum diisi
        return strlen($angka) >= 9 ? $angka : '';
    }

    /** https://wa.me/{nomor}?text={urlencode(pesan)}. Tanpa nomor: https://wa.me/?text=... (pengguna memilih kontak sendiri) */
    public static function tautan(string $pesan = ''): string
    {
        $url = 'https://wa.me/'.self::nomor();

        return $pesan === '' ? $url : $url.'?text='.urlencode($pesan);
    }

    /** Bagian awal tautan tanpa pesan, dipakai skrip yang menyusun pesan di browser */
    public static function basis(): string
    {
        return 'https://wa.me/'.self::nomor();
    }

    /**
     * Mengubah teks biasa menjadi HTML aman: karakter khusus di-escape dan alamat http(s) dijadikan tautan yang dapat diklik
     * (dipakai untuk balasan chatbot yang memuat tautan WhatsApp).
     */
    public static function jadikanTautan(string $teks): HtmlString
    {
        $aman = e($teks);

        $html = preg_replace_callback('~https?://[^\s<>"]+~u', function ($m) {
            $url = $m[0];
            $sisa = '';
            if (preg_match('~[.,;:!?)]+$~', $url, $akhir)) {
                $sisa = $akhir[0];
                $url = substr($url, 0, -strlen($sisa));
            }

            return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer">'.$url.'</a>'.$sisa;
        }, $aman);

        return new HtmlString($html ?? $aman);
    }
}
