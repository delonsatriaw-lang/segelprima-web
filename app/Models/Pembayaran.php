<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Riwayat pembayaran dari alur lama (sebelum faktur + transfer bank). Alur baru menyimpan bukti transfer langsung pada tabel pesanan.
 */
class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;

    public const MENUNGGU = 'Menunggu';
    public const LUNAS = 'Lunas';
    public const DITOLAK = 'Ditolak';

    protected $fillable = [
        'id_pesanan', 'tanggal_bayar', 'metode_pembayaran', 'jumlah_bayar', 'bukti_bayar',
        'status_pembayaran', 'alasan_penolakan', 'keterangan_pengembalian',
    ];

    protected $casts = [
        'tanggal_bayar' => 'datetime',
        'jumlah_bayar' => 'float',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function getBuktiUrlAttribute(): ?string
    {
        if (! $this->bukti_bayar) {
            return null;
        }

        return Str::startsWith($this->bukti_bayar, ['http://', 'https://'])
            ? $this->bukti_bayar
            : asset('storage/'.$this->bukti_bayar);
    }

    public function getBuktiPdfAttribute(): bool
    {
        return Str::endsWith(strtolower((string) $this->bukti_bayar), '.pdf');
    }
}
