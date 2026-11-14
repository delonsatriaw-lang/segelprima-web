<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $table = 'faq';
    protected $primaryKey = 'id_faq';
    public $timestamps = false;

    protected $fillable = ['id_admin', 'kategori_faq', 'pertanyaan', 'jawaban', 'kata_kunci', 'status_aktif'];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }
}
