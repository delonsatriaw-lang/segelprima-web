<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan dropdown spesifikasi produk: Ukuran */
class Ukuran extends Model
{
    protected $table = 'ukuran';
    protected $primaryKey = 'id_ukuran';
    public $timestamps = false;

    protected $fillable = ['nilai_mm'];

    protected $casts = ['nilai_mm' => 'float'];
}
