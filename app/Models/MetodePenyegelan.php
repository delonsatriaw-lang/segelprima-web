<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan dropdown spesifikasi produk: MetodePenyegelan */
class MetodePenyegelan extends Model
{
    protected $table = 'metode_penyegelan';
    protected $primaryKey = 'id_metode';
    public $timestamps = false;

    protected $fillable = ['nama_metode'];
}
