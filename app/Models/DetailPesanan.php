<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;

    protected $fillable = ['id_pesanan', 'id_produk', 'nama_produk', 'bahan', 'ukuran_mm', 'warna', 'foto_produk', 'jumlah_order', 'metode_penyegelan', 'opsi_cetak', 'harga_satuan', 'file_logo'];

    protected $casts = [
        'jumlah_order' => 'integer',
        'harga_satuan' => 'float',
        'ukuran_mm' => 'float',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    /* ---------- Snapshot produk saat dipesan (tidak ikut berubah bila produk diedit Admin) ---------- */

    /** Salin spesifikasi produk saat ini ke atribut baris pesanan (dipanggil saat pesanan dibuat) */
    public static function snapshotProduk(Produk $produk): array
    {
        return [
            'nama_produk' => $produk->nama_produk,
            'bahan' => $produk->bahan,
            'ukuran_mm' => $produk->ukuran_mm,
            'warna' => $produk->warna,
            'foto_produk' => $produk->foto_produk,
        ];
    }

    // Accessor di bawah memakai snapshot; bila kosong (data sangat lama) baru memakai data produk saat ini.
    public function getNamaProdukAttribute($value): ?string
    {
        return $value ?? optional($this->produk)->nama_produk;
    }

    public function getBahanAttribute($value): ?string
    {
        return $value ?? optional($this->produk)->bahan;
    }

    public function getWarnaAttribute($value): ?string
    {
        return $value ?? optional($this->produk)->warna;
    }

    public function getUkuranMmAttribute($value): ?float
    {
        $nilai = $value ?? optional($this->produk)->ukuran_mm;

        return $nilai === null ? null : (float) $nilai;
    }

    public function getFotoProdukAttribute($value): ?string
    {
        return $value ?? optional($this->produk)->foto_produk;
    }

    public function getFotoUrlAttribute(): string
    {
        $foto = $this->foto_produk;
        if (! $foto) {
            return asset('images/seal.svg');
        }
        if (Str::startsWith($foto, ['http://', 'https://'])) {
            return $foto;
        }

        return asset('storage/'.$foto);
    }

    /** Ringkasan spesifikasi produk saat dipesan, contoh "Aluminium foil · Ø 28 mm · Abu-abu metalik" */
    public function getSpesifikasiProdukAttribute(): string
    {
        $ukuran = $this->ukuran_mm !== null ? Produk::labelUkuran($this->ukuran_mm) : null;

        return collect([$this->bahan, $ukuran, $this->warna])->filter()->join(' · ');
    }

    /** URL logo yang diunggah klien (null bila tidak ada) */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->file_logo ? asset('storage/'.$this->file_logo) : null;
    }

    /** Pilihan klien untuk baris ini, contoh "Abu-abu metalik · Induction sealing · Polos" */
    public function getSpesifikasiAttribute(): string
    {
        return collect([$this->warna, $this->metode_penyegelan, $this->opsi_cetak])->filter()->join(' · ');
    }

    /** Spesifikasi lengkap satu baris pesanan, contoh "Aluminium foil · Ø 28 mm · Abu-abu metalik · Induction sealing · Polos" */
    public function getSpesifikasiLengkapAttribute(): string
    {
        return collect([$this->spesifikasi_produk, $this->metode_penyegelan, $this->opsi_cetak])->filter()->join(' · ');
    }

    /** Subtotal; harga yang belum ditetapkan (null) dianggap 0 */
    public function hitungSubtotal(): float
    {
        return $this->jumlah_order * ($this->harga_satuan ?? 0);
    }
}
