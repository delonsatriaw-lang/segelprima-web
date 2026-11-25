<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Klien boleh login dan melihat katalog/keranjang sebelum email diverifikasi,
 * tetapi tidak boleh membuat pesanan (checkout) sampai emailnya terverifikasi.
 */
class EmailTerverifikasi
{
    public function handle(Request $request, Closure $next)
    {
        $klien = $request->user('klien');

        if ($klien && ! $klien->sudahVerifikasiEmail()) {
            return redirect()->route('keranjang')->with('error',
                'Verifikasi email Anda terlebih dahulu sebelum membuat pesanan. Buka tautan verifikasi yang kami kirim ke '
                .$klien->email.', atau klik "Kirim ulang email verifikasi".');
        }

        return $next($request);
    }
}
