<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    public $timestamps = false;

    protected $fillable = [
        'id_admin', 'nama_produk', 'bahan', 'ukuran_mm', 'warna',
        'harga', 'moq', 'stok',
        'deskripsi', 'foto_produk', 'status_aktif',
    ];

    protected $casts = [
        'ukuran_mm' => 'float',
        'harga' => 'float',
        'moq' => 'integer',
        'stok' => 'integer',
        'status_aktif' => 'boolean',
    ];

    /** Stok di bawah angka ini (pcs) ditandai "menipis" di halaman admin */
    public const STOK_MENIPIS = 1000;

    /* ---------- Relasi ---------- */

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'id_produk', 'id_produk');
    }

    /* ---------- Scope & helper ---------- */

    /** Stok cukup untuk memenuhi pemesanan minimal (MOQ) */
    public function bisaDipesan(): bool
    {
        return $this->stok >= $this->moq;
    }

    /** Teks stok untuk klien, contoh "Stok 12.000 pcs" / "Stok habis" */
    public function getStokLabelAttribute(): string
    {
        if ($this->stok <= 0) {
            return 'Stok habis';
        }

        return 'Stok '.number_format($this->stok, 0, ',', '.').' pcs'.($this->bisaDipesan() ? '' : ' (kurang dari MOQ)');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    /** Ukuran = diameter seal. Contoh: Ø 28 mm */
    public static function labelUkuran(float $mm): string
    {
        return 'Ø '.rtrim(rtrim(number_format($mm, 2, ',', '.'), '0'), ',').' mm';
    }

    public function getUkuranLabelAttribute(): string
    {
        return self::labelUkuran($this->ukuran_mm);
    }

    /**
     * Nama baku produk: hanya bahan, ukuran, dan warna.
     * Contoh: "Aluminium foil 28 mm Abu-abu metalik", "Kertas pulp board 28 mm Abu-abu".
     * (Metode penyegelan dan opsi cetak dipilih klien saat memesan, bukan bagian dari produk.)
     */
    public static function namaBaku(?string $bahan, float|int|string|null $mm, ?string $warna): string
    {
        $diameter = rtrim(rtrim(number_format((float) $mm, 2, ',', '.'), '0'), ',');

        return Str::limit(Str::squish(ucfirst(Str::squish((string) $bahan))." {$diameter} mm ".ucfirst(Str::squish((string) $warna))), 100, '');
    }

    /** Opsi cetak yang mengandung kata "logo" -> klien wajib mengunggah file logo (PNG/JPG/JPEG) */
    public static function opsiButuhLogo(?string $opsiCetak): bool
    {
        return Str::contains(Str::lower((string) $opsiCetak), 'logo');
    }

    /** Ringkasan spesifikasi produk, contoh "Aluminium foil · Ø 28 mm · Abu-abu metalik" */
    public function getSpesifikasiAttribute(): string
    {
        return collect([$this->bahan, $this->ukuran_label, $this->warna])->filter()->join(' · ');
    }

    public function getFotoUrlAttribute(): string
    {
        if (! $this->foto_produk) {
            return asset('images/seal.svg');
        }
        if (Str::startsWith($this->foto_produk, ['http://', 'https://'])) {
            return $this->foto_produk;
        }

        return asset('storage/'.$this->foto_produk);
    }
}
