<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Komplain extends Model
{
    protected $table = 'komplain';
    protected $primaryKey = 'id_komplain';
    public $timestamps = false;

    public const DIAJUKAN = 'Diajukan';
    public const DIPROSES = 'Diproses';
    public const SELESAI = 'Selesai';
    public const DITOLAK = 'Ditolak';

    public const DAFTAR_STATUS = [self::DIAJUKAN, self::DIPROSES, self::SELESAI, self::DITOLAK];

    /** Status yang boleh dipilih Admin saat menanggapi ("Diajukan" hanya status awal dari Klien, tidak bisa dipilih) */
    public const STATUS_TANGGAPAN = [self::DIPROSES, self::SELESAI, self::DITOLAK];

    public const ALASAN = [
        'Jumlah tidak sesuai', 'Kemasan rusak', 'Produk cacat', 'Spesifikasi tidak sesuai',
        'Pesanan belum diterima', 'Masalah pembayaran', 'Lainnya',
    ];

    protected $fillable = [
        'id_pesanan', 'id_admin', 'alasan_komplain', 'tanggal_komplain', 'deskripsi',
        'bukti_pendukung', 'status_komplain', 'tanggapan_admin',
    ];

    protected $casts = [
        'tanggal_komplain' => 'datetime',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    /** Nomor komplain, contoh KP-001 */
    public function getNomorAttribute(): string
    {
        return 'KP-'.str_pad((string) $this->id_komplain, 3, '0', STR_PAD_LEFT);
    }

    public function getBuktiUrlAttribute(): ?string
    {
        if (! $this->bukti_pendukung) {
            return null;
        }

        return Str::startsWith($this->bukti_pendukung, ['http://', 'https://'])
            ? $this->bukti_pendukung
            : asset('storage/'.$this->bukti_pendukung);
    }

    public function getBuktiPdfAttribute(): bool
    {
        return Str::endsWith(strtolower((string) $this->bukti_pendukung), '.pdf');
    }

    public function isTerbuka(): bool
    {
        return in_array($this->status_komplain, [self::DIAJUKAN, self::DIPROSES], true);
    }
}
