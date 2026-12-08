<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nomor komplain kini mengikuti nomor pesanannya (pesanan SG-012 -> komplain KP-012),
 * menggantikan penomoran lama yang memakai urutan komplain (KP-001, KP-002, ...).
 *
 * Nomor tersebut dihitung dari kolom id_pesanan, jadi tidak ada perubahan struktur tabel.
 * Yang perlu disesuaikan hanya teks notifikasi lama yang terlanjur menyimpan nomor gaya lama,
 * agar riwayat notifikasi tetap menunjuk komplain yang benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->tulisUlang(DB::table('komplain')->pluck('id_pesanan', 'id_komplain')->all());
    }

    public function down(): void
    {
        // Peta dibalik: dari nomor pesanan kembali ke nomor urut komplain
        $this->tulisUlang(DB::table('komplain')->pluck('id_komplain', 'id_pesanan')->all());
    }

    /**
     * Mengganti setiap KP-xxx pada judul & pesan notifikasi memakai peta nomor lama => nomor baru.
     * Penggantian dilakukan sekali jalan per baris (preg_replace_callback) supaya nomor hasil
     * penggantian tidak ikut tertukar lagi, misalnya KP-001 => KP-002 lalu KP-002 => KP-003.
     */
    private function tulisUlang(array $peta): void
    {
        if ($peta === []) {
            return;
        }

        $ubah = static function (?string $teks) use ($peta): ?string {
            if ($teks === null || ! str_contains($teks, 'KP-')) {
                return $teks;
            }

            return preg_replace_callback('/\bKP-(\d+)\b/', static function (array $m) use ($peta): string {
                $lama = (int) $m[1];

                return isset($peta[$lama])
                    ? 'KP-'.str_pad((string) $peta[$lama], 3, '0', STR_PAD_LEFT)
                    : $m[0];
            }, $teks);
        };

        DB::table('notifikasi')
            ->where('judul', 'like', '%KP-%')
            ->orWhere('pesan', 'like', '%KP-%')
            ->orderBy('id_notifikasi')
            ->each(static function ($baris) use ($ubah) {
                $judul = $ubah($baris->judul);
                $pesan = $ubah($baris->pesan);

                if ($judul !== $baris->judul || $pesan !== $baris->pesan) {
                    DB::table('notifikasi')->where('id_notifikasi', $baris->id_notifikasi)
                        ->update(['judul' => $judul, 'pesan' => $pesan]);
                }
            });
    }
};
