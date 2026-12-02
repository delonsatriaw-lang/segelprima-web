<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengiriman ulang barang pengganti hasil penyelesaian komplain.
 * Dipisah dari tabel pengiriman (satu baris per pesanan) supaya jelas berbeda dengan pengiriman pesanan awal.
 */
class PengirimanUlang extends Model
{
    protected $table = 'pengiriman_ulang';
    protected $primaryKey = 'id_pengiriman_ulang';
    public $timestamps = false;

    // Status sengaja berbeda dari pengiriman pesanan awal (Dikirim / Diterima) agar jelas berasal dari komplain
    public const MENUNGGU = 'Menunggu Kirim Ulang';
    public const DIKIRIM = 'Dikirim Ulang';
    public const DITERIMA = 'Kirim Ulang Diterima';

    protected $fillable = ['id_komplain', 'id_pesanan', 'ekspedisi', 'catatan', 'tanggal_dibuat', 'tanggal_kirim', 'tanggal_terima'];

    protected $casts = [
        'tanggal_dibuat' => 'datetime',
        'tanggal_kirim' => 'datetime',
        'tanggal_terima' => 'datetime',
    ];

    public function komplain()
    {
        return $this->belongsTo(Komplain::class, 'id_komplain', 'id_komplain');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function getStatusAttribute(): string
    {
        return $this->tanggal_terima ? self::DITERIMA : ($this->tanggal_kirim ? self::DIKIRIM : self::MENUNGGU);
    }
}
