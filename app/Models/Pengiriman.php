<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengiriman extends Model
{
    protected $table = 'pengiriman';
    protected $primaryKey = 'id_pengiriman';
    public $timestamps = false;

    public const KURIR = 'Kurir Internal Segel Prima';

    protected $fillable = ['id_pesanan', 'ekspedisi', 'tanggal_kirim', 'tanggal_terima'];

    protected $casts = [
        'tanggal_kirim' => 'datetime',
        'tanggal_terima' => 'datetime',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function getStatusAttribute(): string
    {
        return $this->tanggal_terima ? 'Diterima' : 'Dikirim';
    }
}
