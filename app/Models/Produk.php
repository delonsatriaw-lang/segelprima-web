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
        'id_admin', 'nama_produk', 'bahan', 'ukuran_mm', 'warna', 'cocok_untuk',
        'harga', 'moq', 'stok',
        'deskripsi', 'foto_produk', 'status_aktif',
    ];

    protected $casts = [
        'ukuran_mm' => 'float',
        'cocok_untuk' => 'array',
        'harga' => 'float',
        'moq' => 'integer',
        'stok' => 'integer',
        'status_aktif' => 'boolean',
    ];

    /** MOQ seragam untuk semua produk (ketentuan perusahaan), tidak diisi Admin */
    public const MOQ_STANDAR = 100;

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

    /**
     * Produk yang tampil & dapat dipesan klien: status aktif DAN bahan, ukuran, serta warnanya tersedia.
     * Bila Admin menandai sebuah bahan (mis. Plastik) "tidak tersedia", semua produk berbahan itu otomatis nonaktif di katalog.
     */
    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true)
            ->whereNotIn('bahan', \Illuminate\Support\Facades\DB::table('bahan')->where('tersedia', false)->select('nama_bahan'))
            ->whereNotIn('ukuran_mm', \Illuminate\Support\Facades\DB::table('ukuran')->where('tersedia', false)->select('nilai_mm'))
            ->whereNotIn('warna', \Illuminate\Support\Facades\DB::table('warna')->where('tersedia', false)->select('nama_warna'));
    }

    /** Spesifikasi yang membuat produk ini tidak tersedia (mis. ["Bahan Plastik"]); kosong = semua tersedia */
    public function spesifikasiTidakTersedia(): array
    {
        $hasil = [];
        if (Bahan::where('nama_bahan', $this->bahan)->where('tersedia', false)->exists()) {
            $hasil[] = 'Bahan '.$this->bahan;
        }
        if (Ukuran::where('nilai_mm', $this->ukuran_mm)->where('tersedia', false)->exists()) {
            $hasil[] = 'Ukuran '.self::labelUkuran((float) $this->ukuran_mm);
        }
        if (Warna::where('nama_warna', $this->warna)->where('tersedia', false)->exists()) {
            $hasil[] = 'Warna '.$this->warna;
        }

        return $hasil;
    }

    /** Tampil & dapat dipesan di katalog klien */
    public function tampilDiKatalog(): bool
    {
        return $this->status_aktif && $this->spesifikasiTidakTersedia() === [];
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
     * Contoh: "Seal Aluminium foil 28 mm Abu-abu metalik", "Seal Kertas pulp board 28 mm Abu-abu".
     * (Metode penyegelan dan opsi cetak dipilih klien saat memesan, bukan bagian dari produk.)
     */
    public static function namaBaku(?string $bahan, float|int|string|null $mm, ?string $warna): string
    {
        $diameter = rtrim(rtrim(number_format((float) $mm, 2, ',', '.'), '0'), ',');

        return Str::limit(Str::squish('Seal '.ucfirst(Str::squish((string) $bahan))." {$diameter} mm ".ucfirst(Str::squish((string) $warna))), 100, '');
    }

    /**
     * Jenis wadah yang dapat ditutup seal. Admin hanya mencentang dari daftar ini (tidak mengetik bebas),
     * sehingga deskripsi produk selalu menjelaskan seal tutup botol.
     */
    public const WADAH = [
        'Botol plastik PET',
        'Botol plastik HDPE',
        'Botol plastik PP',
        'Botol kaca',
        'Toples (jar)',
        'Jerigen',
    ];

    /**
     * Deskripsi baku produk, dibentuk dari spesifikasi + wadah yang dicentang.
     * Contoh: "Seal aluminium foil diameter 28 mm warna abu-abu metalik untuk tutup botol plastik PET dan botol kaca."
     */
    public static function deskripsiBaku(?string $bahan, float|int|string|null $mm, ?string $warna, array $wadah): string
    {
        $diameter = rtrim(rtrim(number_format((float) $mm, 2, ',', '.'), '0'), ',');
        $daftar = collect(self::WADAH)->filter(fn ($w) => in_array($w, $wadah, true))
            ->map(fn ($w) => lcfirst($w))->values();
        $teksWadah = $daftar->count() > 1
            ? $daftar->slice(0, -1)->join(', ').' dan '.$daftar->last()
            : (string) $daftar->first();

        return Str::squish('Seal '.lcfirst(Str::squish((string) $bahan))." diameter {$diameter} mm warna "
            .lcfirst(Str::squish((string) $warna)).' untuk tutup '.$teksWadah.'.');
    }

    /** Wadah yang dicentang Admin, urut sesuai daftar baku */
    public function getDaftarWadahAttribute(): array
    {
        $dipilih = (array) ($this->cocok_untuk ?? []);

        return array_values(array_filter(self::WADAH, fn ($w) => in_array($w, $dipilih, true)));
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

        // ?v=waktu ubah berkas: bila foto diganti dengan nama sama, browser tidak memakai gambar lama dari cache
        $versi = '';
        try {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            if ($disk->exists($this->foto_produk)) {
                $versi = '?v='.$disk->lastModified($this->foto_produk);
            }
        } catch (\Throwable $e) {
        }

        return asset('storage/'.$this->foto_produk).$versi;
    }
}
