<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan dropdown spesifikasi produk: OpsiCetak */
class OpsiCetak extends Model
{
    protected $table = 'opsi_cetak';
    protected $primaryKey = 'id_opsi';
    public $timestamps = false;

    protected $fillable = ['nama_opsi'];
}
