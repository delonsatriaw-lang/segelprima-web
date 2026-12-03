<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * URL berkas unggahan pada disk public. Mengembalikan null bila berkasnya tidak ada lagi di penyimpanan
 * (mis. diunggah sebelum Railway Volume dipasang), supaya halaman menampilkan keterangan, bukan gambar rusak.
 */
class Berkas
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        try {
            return Storage::disk('public')->exists($path) ? asset('storage/'.$path) : null;
        } catch (\Throwable $e) {
            return asset('storage/'.$path);
        }
    }

    public const HILANG = 'Berkas tidak tersedia lagi di server';
}
