<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Klien extends Authenticatable
{
    protected $table = 'klien';
    protected $primaryKey = 'id_klien';
    public $timestamps = false;

    protected $fillable = [
        'nama_perusahaan', 'npwp_nib', 'alamat_lengkap', 'contact_person',
        'email', 'password', 'nomor_telepon',
    ];
    protected $hidden = ['password'];

    public function getRememberTokenName()
    {
        return '';
    }

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'id_klien', 'id_klien');
    }

    /** Komplain milik klien (melalui pesanan) */
    public function komplain()
    {
        return $this->hasManyThrough(Komplain::class, Pesanan::class, 'id_klien', 'id_pesanan', 'id_klien', 'id_pesanan');
    }

    /** Inisial untuk avatar, contoh "PT Sinar Botol" -> "PT" */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_perusahaan));

        return Str::upper(Str::substr($kata[0] ?? 'K', 0, 2));
    }

    /** Nama pendek untuk navbar, contoh "PT Sinar Botol Nusantara" -> "PT Sinar Botol" */
    public function getNamaPendekAttribute(): string
    {
        return Str::words($this->nama_perusahaan, 3, '');
    }
}
