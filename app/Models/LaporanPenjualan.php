<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanPenjualan extends Model
{
    protected $table = 'laporan_penjualan';
    protected $primaryKey = 'id_laporan';
    public $timestamps = false;

    protected $fillable = [
        'id_admin', 'periode_awal', 'periode_akhir', 'total_penjualan', 'jumlah_pesanan',
        'tanggal_dibuat', 'format_file', 'file_laporan',
    ];

    protected $casts = [
        'periode_awal' => 'date',
        'periode_akhir' => 'date',
        'tanggal_dibuat' => 'datetime',
        'total_penjualan' => 'float',
        'jumlah_pesanan' => 'integer',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    /** Contoh: "1–31 Okt 2026" atau "15 Sep – 14 Okt 2026" */
    public function getPeriodeLabelAttribute(): string
    {
        $a = $this->periode_awal;
        $b = $this->periode_akhir;

        if ($a->isSameMonth($b)) {
            return $a->format('j').'–'.$b->translatedFormat('j M Y');
        }

        return $a->translatedFormat('j M Y').' – '.$b->translatedFormat('j M Y');
    }

    /** Judul, contoh "Laporan penjualan Oktober 2026" */
    public function getJudulAttribute(): string
    {
        $a = $this->periode_awal;
        $b = $this->periode_akhir;

        if ($a->isSameMonth($b) && $a->day === 1 && $b->isLastOfMonth()) {
            return 'Laporan penjualan '.$a->translatedFormat('F Y');
        }

        return 'Laporan penjualan '.$this->periode_label;
    }
}
