<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = ['penerima', 'id_klien', 'jenis', 'judul', 'pesan', 'tautan', 'sudah_dibaca', 'dibuat_pada'];

    protected $casts = [
        'sudah_dibaca' => 'boolean',
        'dibuat_pada' => 'datetime',
    ];

    public function scopeUntuk(Builder $q, string $penerima, ?int $idKlien = null): Builder
    {
        return $q->where('penerima', $penerima)
            ->when($penerima === 'klien', fn ($w) => $w->where('id_klien', $idKlien));
    }

    public function scopeBelumDibaca(Builder $q): Builder
    {
        return $q->where('sudah_dibaca', false);
    }

    /** Notifikasi untuk semua admin. Gagal mengirim tidak boleh menggagalkan proses utama. */
    public static function kirimAdmin(string $jenis, string $judul, string $pesan, ?string $tautan = null): void
    {
        self::simpan(['penerima' => 'admin'], $jenis, $judul, $pesan, $tautan);
    }

    public static function kirimKlien(int $idKlien, string $jenis, string $judul, string $pesan, ?string $tautan = null): void
    {
        self::simpan(['penerima' => 'klien', 'id_klien' => $idKlien], $jenis, $judul, $pesan, $tautan);
    }

    /**
     * Simpan notifikasi. Semua kolom diisi eksplisit (tidak bergantung pada DEFAULT / AUTO_INCREMENT di database),
     * karena tabel yang dipindahkan lewat DBeaver sering kehilangan keduanya. Bila insert biasa gagal,
     * dicoba lagi dengan ID manual. Kegagalan tidak pernah menggagalkan proses utama, tetapi selalu dicatat ke log.
     */
    private static function simpan(array $penerima, string $jenis, string $judul, string $pesan, ?string $tautan): bool
    {
        $baris = $penerima + [
            'id_klien' => null,
            'jenis' => $jenis,
            'judul' => mb_substr($judul, 0, 120),
            'pesan' => mb_substr($pesan, 0, 255),
            'tautan' => $tautan,
            'sudah_dibaca' => 0,
            'dibuat_pada' => now()->format('Y-m-d H:i:s'),
        ];

        try {
            DB::table('notifikasi')->insert($baris);

            return true;
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            $baris['id_notifikasi'] = (int) DB::table('notifikasi')->max('id_notifikasi') + 1;
            DB::table('notifikasi')->insert($baris);

            return true;
        } catch (\Throwable $e) {
            report($e);
            error_log('[NOTIFIKASI GAGAL] '.$e->getMessage());

            return false;
        }
    }

    /** Dipakai halaman diagnosa: mencoba menyimpan lalu mengembalikan pesan error (null = berhasil) */
    public static function uji(): ?string
    {
        try {
            DB::table('notifikasi')->insert([
                'penerima' => 'admin', 'id_klien' => null, 'jenis' => 'uji', 'judul' => 'Uji notifikasi',
                'pesan' => 'Notifikasi percobaan dari halaman diagnosa.', 'tautan' => null,
                'sudah_dibaca' => 0, 'dibuat_pada' => now()->format('Y-m-d H:i:s'),
            ]);

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
