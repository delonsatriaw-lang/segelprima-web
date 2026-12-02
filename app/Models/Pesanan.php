<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    // Status pesanan
    public const MENUNGGU_HARGA = 'Menunggu Harga'; // harga ditetapkan Admin sesuai keputusan Owner (tanpa tawar-menawar)
    public const MENUNGGU_PEMBAYARAN = 'Menunggu Pembayaran';
    public const MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi Pembayaran';
    public const PEMBAYARAN_DITOLAK = 'Pembayaran Ditolak'; // bukti transfer ditolak Admin; Klien dapat mengunggah ulang
    public const DIPROSES = 'Diproses';
    public const DIKIRIM = 'Dikirim';
    public const DITERIMA = 'Diterima';
    public const SELESAI = 'Selesai';
    public const DIBATALKAN = 'Dibatalkan';

    public const DAFTAR_STATUS = [
        self::MENUNGGU_HARGA, self::MENUNGGU_PEMBAYARAN, self::MENUNGGU_VERIFIKASI, self::PEMBAYARAN_DITOLAK,
        self::DIPROSES, self::DIKIRIM, self::DITERIMA, self::SELESAI, self::DIBATALKAN,
    ];

    /** Status yang dihitung sebagai penjualan (pembayaran sudah diterima) */
    public const STATUS_TERJUAL = [self::DIPROSES, self::DIKIRIM, self::DITERIMA, self::SELESAI];

    protected $fillable = [
        'id_klien', 'tanggal_pesan', 'alamat_pengiriman', 'catatan', 'status_pesanan',
        'file_surat', 'tanggal_penawaran', 'nomor_faktur', 'file_faktur', 'tanggal_faktur',
        'bukti_transfer', 'tanggal_bukti_transfer', 'catatan_verifikasi',
        'alasan_pembatalan', 'tanggal_pembatalan', 'status_refund', 'batas_refund',
        'tanggal_refund', 'keterangan_refund', 'bukti_refund',
    ];

    protected $casts = [
        'tanggal_pesan' => 'date',
        'tanggal_penawaran' => 'datetime',
        'tanggal_faktur' => 'datetime',
        'tanggal_bukti_transfer' => 'datetime',
        'tanggal_pembatalan' => 'datetime',
        'batas_refund' => 'datetime',
        'tanggal_refund' => 'datetime',
    ];

    // Status pengembalian dana (pesanan dibatalkan setelah dibayar)
    public const REFUND_MENUNGGU = 'Menunggu Pengembalian';
    public const REFUND_SELESAI = 'Sudah Dikembalikan';

    public function klien()
    {
        return $this->belongsTo(Klien::class, 'id_klien', 'id_klien');
    }

    public function detail()
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan', 'id_pesanan');
    }

    /** Pembayaran terakhir yang dikirim klien */
    public function pembayaranTerakhir()
    {
        return $this->hasOne(Pembayaran::class, 'id_pesanan', 'id_pesanan')->latestOfMany('id_pembayaran');
    }

    public function pengiriman()
    {
        return $this->hasOne(Pengiriman::class, 'id_pesanan', 'id_pesanan');
    }

    public function pengirimanUlang()
    {
        return $this->hasMany(PengirimanUlang::class, 'id_pesanan', 'id_pesanan');
    }

    public function komplain()
    {
        return $this->hasMany(Komplain::class, 'id_pesanan', 'id_pesanan');
    }

    /* ---------- Stok produk jadi ---------- */

    /** Mengembalikan stok seluruh item pesanan (dipakai saat Klien membatalkan pesanan). Panggil di dalam transaksi. */
    public function kembalikanStok(): void
    {
        foreach ($this->detail as $d) {
            Produk::whereKey($d->id_produk)->increment('stok', $d->jumlah_order);
        }
    }

    /* ---------- Helper ---------- */

    /** Nomor pesanan, contoh SG-001 */
    public function getNomorAttribute(): string
    {
        return 'SG-'.str_pad((string) $this->id_pesanan, 3, '0', STR_PAD_LEFT);
    }

    /** Nomor surat pemesanan, contoh SP-SG-001 */
    public function getNomorSuratAttribute(): string
    {
        return 'SP-'.$this->nomor;
    }

    /** Total = jumlah (jumlah_order x harga_satuan) seluruh detail; harga yang belum ditetapkan (null) dianggap 0 */
    public function hitungTotal(): float
    {
        return (float) $this->detail->sum(fn ($d) => $d->jumlah_order * ($d->harga_satuan ?? 0));
    }

    /** Harga sudah ditetapkan Admin: seluruh baris pesanan punya harga_satuan. Harga/total baru boleh tampil ke Klien bila true. */
    public function hargaSudahDitetapkan(): bool
    {
        return $this->detail->isNotEmpty() && $this->detail->every(fn ($d) => $d->harga_satuan !== null);
    }

    /** Faktur PDF sudah dibuat dan dapat diunduh */
    public function fakturSiap(): bool
    {
        return filled($this->file_faktur);
    }

    /** URL bukti transfer yang diunggah Klien (null bila belum ada) */
    public function getBuktiTransferUrlAttribute(): ?string
    {
        return $this->bukti_transfer ? asset('storage/'.$this->bukti_transfer) : null;
    }

    public function getBuktiTransferPdfAttribute(): bool
    {
        return Str::endsWith(strtolower((string) $this->bukti_transfer), '.pdf');
    }

    public function getTotalAttribute(): float
    {
        return $this->hitungTotal();
    }

    /** Ringkasan produk untuk tabel, contoh "Seal Foil 28 mm × 2.000" */
    public function getRingkasanProdukAttribute(): string
    {
        $pertama = $this->detail->first();
        if (! $pertama) {
            return '-';
        }
        $teks = $pertama->nama_produk.' × '.number_format($pertama->jumlah_order, 0, ',', '.');
        $sisa = $this->detail->count() - 1;

        return $sisa > 0 ? $teks.' (+'.$sisa.' produk)' : $teks;
    }

    /** Klien boleh membayar (unggah bukti transfer) saat status Menunggu Pembayaran atau Pembayaran Ditolak (unggah ulang) */
    public function bisaDibayar(): bool
    {
        return in_array($this->status_pesanan, [self::MENUNGGU_PEMBAYARAN, self::PEMBAYARAN_DITOLAK], true);
    }

    /** Bukti transfer terakhir ditolak Admin (alasan tersimpan di catatan_verifikasi) */
    public function pembayaranDitolak(): bool
    {
        return $this->status_pesanan === self::PEMBAYARAN_DITOLAK;
    }

    public function bisaDiselesaikan(): bool
    {
    return $this->status_pesanan === self::DITERIMA;
    }

    public function bisaDikomplain(): bool
    {
        // Satu pesanan hanya boleh dikomplain satu kali (apa pun hasilnya: diproses, selesai, atau ditolak)
        if ($this->sudahDikomplain()) {
            return false;
        }

        return in_array($this->status_pesanan, [self::DIPROSES, self::DIKIRIM, self::DITERIMA, self::SELESAI], true)
            || $this->pembayaran->isNotEmpty();
    }

    /** Pesanan ini sudah pernah diajukan komplain */
    public function sudahDikomplain(): bool
    {
        return $this->relationLoaded('komplain')
            ? $this->komplain->isNotEmpty()
            : $this->komplain()->exists();
    }

    /**
     * Klien boleh membatalkan:
     *  - SEBELUM mengunggah bukti transfer (Menunggu Harga, Menunggu Pembayaran, Pembayaran Ditolak): batal biasa, tanpa refund;
     *  - SETELAH pembayaran diverifikasi Admin (Diproses, belum dikirim): batal dengan pengembalian dana (refund).
     * TIDAK boleh saat bukti transfer sudah diunggah tetapi belum diverifikasi (Menunggu Verifikasi Pembayaran),
     * agar Admin tidak memeriksa pembayaran untuk pesanan yang sudah batal.
     */
    public function bisaDibatalkan(): bool
    {
        return in_array($this->status_pesanan, [
            self::MENUNGGU_HARGA, self::MENUNGGU_PEMBAYARAN, self::PEMBAYARAN_DITOLAK, self::DIPROSES,
        ], true);
    }

    /** Pembatalan pesanan ini harus disertai pengembalian dana (pembayaran sudah diverifikasi Admin) */
    public function sudahDibayar(): bool
    {
        return $this->status_pesanan === self::DIPROSES && filled($this->bukti_transfer);
    }

    /** Alasan tombol Batalkan tidak tersedia (untuk ditampilkan ke Klien) */
    public function alasanTidakBisaBatal(): ?string
    {
        return match ($this->status_pesanan) {
            self::MENUNGGU_VERIFIKASI => 'Pembayaran Anda sedang diverifikasi. Pesanan dapat dibatalkan (dengan pengembalian dana) setelah pembayaran diverifikasi.',
            self::DIKIRIM, self::DITERIMA, self::SELESAI => 'Pesanan sudah dikirim, sehingga tidak dapat dibatalkan. Bila ada masalah, ajukan komplain.',
            default => null,
        };
    }

    public function refundMenunggu(): bool
    {
        return $this->status_pesanan === self::DIBATALKAN && $this->status_refund === self::REFUND_MENUNGGU;
    }

    public function refundTerlambat(): bool
    {
        return $this->refundMenunggu() && $this->batas_refund && now()->greaterThan($this->batas_refund);
    }

    public function getBuktiRefundUrlAttribute(): ?string
    {
        return $this->bukti_refund ? asset('storage/'.$this->bukti_refund) : null;
    }

    public function getBuktiRefundPdfAttribute(): bool
    {
        return Str::endsWith(strtolower((string) $this->bukti_refund), '.pdf');
    }

    /**
     * Tindakan yang masih menunggu Admin untuk pesanan ini pada menu tertentu
     * (sama dengan yang dihitung angka penanda di menu samping, lihat LencanaAdmin).
     * null = tidak ada tindakan.
     */
    public function tindakanAdmin(string $menu = 'pesanan'): ?string
    {
        return match ($menu) {
            'pesanan' => match (true) {
                $this->status_pesanan === self::MENUNGGU_HARGA => 'Tetapkan harga',
                $this->status_pesanan === self::DIBATALKAN && $this->status_refund === self::REFUND_MENUNGGU => 'Kembalikan dana',
                default => null,
            },
            'pembayaran' => $this->status_pesanan === self::MENUNGGU_VERIFIKASI ? 'Periksa bukti transfer' : null,
            default => null,
        };
    }

    /** Tindakan yang menunggu Klien untuk pesanan ini (ditandai di daftar Pesanan Saya). */
    public function tindakanKlien(): ?string
    {
        return match ($this->status_pesanan) {
            self::MENUNGGU_PEMBAYARAN => 'Lakukan pembayaran',
            self::PEMBAYARAN_DITOLAK => 'Unggah ulang bukti transfer',
            self::DITERIMA => 'Konfirmasi pesanan selesai',
            default => null,
        };
    }

    /** Query pesanan yang menunggu tindakan Admin di menu Pesanan */
    public function scopePerluTindakanAdmin($q)
    {
        return $q->where(function ($w) {
            $w->where('status_pesanan', self::MENUNGGU_HARGA)
                ->orWhere(fn ($x) => $x->where('status_pesanan', self::DIBATALKAN)->where('status_refund', self::REFUND_MENUNGGU));
        });
    }

    /** Query pesanan yang menunggu tindakan Klien */
    public function scopePerluTindakanKlien($q)
    {
        return $q->whereIn('status_pesanan', [self::MENUNGGU_PEMBAYARAN, self::PEMBAYARAN_DITOLAK, self::DITERIMA]);
    }
}
