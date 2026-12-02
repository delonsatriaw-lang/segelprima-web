<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan dropdown spesifikasi produk: Bahan */
class Bahan extends Model
{
    protected $table = 'bahan';
    protected $primaryKey = 'id_bahan';
    public $timestamps = false;

    protected $fillable = ['nama_bahan', 'tersedia'];

    /** Tidak tersedia = produk yang memakainya otomatis nonaktif di katalog klien */
    protected $casts = ['tersedia' => 'boolean'];
}
