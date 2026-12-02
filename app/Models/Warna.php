<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan dropdown spesifikasi produk: Warna */
class Warna extends Model
{
    protected $table = 'warna';
    protected $primaryKey = 'id_warna';
    public $timestamps = false;

    protected $fillable = ['nama_warna', 'tersedia'];

    /** Tidak tersedia = produk yang memakainya otomatis nonaktif di katalog klien */
    protected $casts = ['tersedia' => 'boolean'];
}
