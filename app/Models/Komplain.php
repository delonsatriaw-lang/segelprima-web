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

    /** Penyelesaian komplain yang sudah diproses */
    public const SOLUSI_REFUND = 'Refund';
    public const SOLUSI_KIRIM_ULANG = 'Kirim Ulang';
    public const SOLUSI_TANPA = 'Tanpa Tindakan';

    public const ALASAN = [
        'Jumlah tidak sesuai', 'Kemasan rusak', 'Produk cacat', 'Spesifikasi tidak sesuai',
        'Pesanan belum diterima', 'Masalah pembayaran', 'Lainnya',
    ];

    protected $fillable = [
        'id_pesanan', 'id_admin', 'alasan_komplain', 'tanggal_komplain', 'deskripsi',
        'bukti_pendukung', 'status_komplain', 'tanggapan_admin',
        'solusi', 'nominal_refund', 'bukti_refund', 'keterangan_selesai', 'tanggal_selesai',
    ];

    protected $casts = [
        'tanggal_komplain' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'nominal_refund' => 'float',
    ];

    public function pengirimanUlang()
    {
        return $this->hasOne(PengirimanUlang::class, 'id_komplain', 'id_komplain');
    }

    public function getBuktiRefundUrlAttribute(): ?string
    {
        return \App\Support\Berkas::url($this->bukti_refund);
    }

    /** Ditolak / Selesai = final: tidak bisa diubah lagi */
    public function isFinal(): bool
    {
        return in_array($this->status_komplain, [self::SELESAI, self::DITOLAK], true);
    }

    /** Komplain diproses boleh ditandai Selesai; bila barang dikirim ulang, harus sudah sampai dulu */
    public function bisaDiselesaikan(): bool
    {
        if ($this->status_komplain !== self::DIPROSES) {
            return false;
        }
        if ($this->solusi === self::SOLUSI_KIRIM_ULANG) {
            return (bool) $this->pengirimanUlang?->tanggal_terima;
        }

        return true;
    }

    /** Teks singkat penyelesaian untuk klien/admin */
    public function getTeksSolusiAttribute(): ?string
    {
        return match ($this->solusi) {
            self::SOLUSI_REFUND => 'Pengembalian dana (refund)',
            self::SOLUSI_KIRIM_ULANG => 'Pengiriman ulang barang',
            self::SOLUSI_TANPA => 'Tanpa refund / kirim ulang',
            default => null,
        };
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    /**
     * Nomor komplain, contoh KP-012.
     * Angkanya mengikuti nomor pesanan yang dikomplain (SG-012 -> KP-012), bukan urutan
     * komplain, sehingga keduanya mudah dipasangkan. Satu pesanan hanya boleh punya satu
     * komplain (lihat Pesanan::bisaDikomplain), jadi nomor ini tetap unik.
     */
    public function getNomorAttribute(): string
    {
        return 'KP-'.str_pad((string) $this->id_pesanan, 3, '0', STR_PAD_LEFT);
    }

    public function getBuktiUrlAttribute(): ?string
    {
        if (! $this->bukti_pendukung) {
            return null;
        }

        return Str::startsWith($this->bukti_pendukung, ['http://', 'https://'])
            ? $this->bukti_pendukung
            : \App\Support\Berkas::url($this->bukti_pendukung);
    }

    public function getBuktiPdfAttribute(): bool
    {
        return Str::endsWith(strtolower((string) $this->bukti_pendukung), '.pdf');
    }

    public function isTerbuka(): bool
    {
        return in_array($this->status_komplain, [self::DIAJUKAN, self::DIPROSES], true);
    }

    /** Komplain baru yang belum ditanggapi Admin (dihitung angka penanda menu Komplain) */
    public function tindakanAdmin(): ?string
    {
        return $this->status_komplain === self::DIAJUKAN ? 'Tinjau komplain' : null;
    }
}
