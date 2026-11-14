<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admin';
    protected $primaryKey = 'id_admin';
    public $timestamps = false;

    protected $fillable = ['nama_admin', 'email', 'password', 'nomor_telepon'];
    protected $hidden = ['password'];

    /** Tabel admin tidak memiliki kolom remember_token */
    public function getRememberTokenName()
    {
        return '';
    }

    public function produk()
    {
        return $this->hasMany(Produk::class, 'id_admin', 'id_admin');
    }

    public function faq()
    {
        return $this->hasMany(Faq::class, 'id_admin', 'id_admin');
    }

    public function laporanPenjualan()
    {
        return $this->hasMany(LaporanPenjualan::class, 'id_admin', 'id_admin');
    }
}
