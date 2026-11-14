<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = ['penerima', 'id_klien', 'jenis', 'judul', 'pesan', 'tautan', 'sudah_dibaca'];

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

    private static function simpan(array $penerima, string $jenis, string $judul, string $pesan, ?string $tautan): void
    {
        try {
            self::create($penerima + [
                'jenis' => $jenis,
                'judul' => mb_substr($judul, 0, 120),
                'pesan' => mb_substr($pesan, 0, 255),
                'tautan' => $tautan,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}