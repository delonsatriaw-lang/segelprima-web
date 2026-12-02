<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Klien extends Authenticatable
{
    protected $table = 'klien';
    protected $primaryKey = 'id_klien';
    public $timestamps = false;

    protected $fillable = [
        'nama_perusahaan', 'npwp_nib', 'alamat_lengkap', 'patokan_alamat', 'contact_person',
        'email', 'password', 'nomor_telepon',
    ];
    protected $hidden = ['password'];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getRememberTokenName()
    {
        return '';
    }

    /** Alamat lengkap ditambah detail/patokan (bila diisi), dipakai untuk alamat pengiriman */
    public function alamatDenganPatokan(): string
    {
        return trim($this->alamat_lengkap.($this->patokan_alamat ? ' (Patokan: '.$this->patokan_alamat.')' : ''));
    }

    /** Email sudah diverifikasi lewat tautan di email (syarat membuat pesanan) */
    public function sudahVerifikasiEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Email untuk "Lupa kata sandi" (Password broker) */
    public function getEmailForPasswordReset()
    {
        return $this->email;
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

    /* ---------- Hapus akun ---------- */

    /**
     * Alasan akun belum boleh dihapus (daftar kalimat). Kosong = boleh dihapus.
     * Pesanan yang masih berjalan, dana yang belum dikembalikan, dan komplain yang belum selesai
     * harus tuntas dulu supaya tidak ada transaksi yang menggantung tanpa pemiliknya.
     */
    public function penghalangHapusAkun(): array
    {
        $alasan = [];

        $berjalan = $this->pesanan()
            ->whereNotIn('status_pesanan', [Pesanan::SELESAI, Pesanan::DIBATALKAN])
            ->orderBy('id_pesanan')->get();
        if ($berjalan->isNotEmpty()) {
            $alasan[] = 'Masih ada pesanan yang berjalan ('.$berjalan->map(fn ($p) => $p->nomor)->implode(', ')
                .'). Selesaikan atau batalkan pesanan tersebut terlebih dahulu.';
        }

        $refund = $this->pesanan()->where('status_refund', Pesanan::REFUND_MENUNGGU)->orderBy('id_pesanan')->get();
        if ($refund->isNotEmpty()) {
            $alasan[] = 'Pengembalian dana untuk pesanan '.$refund->map(fn ($p) => $p->nomor)->implode(', ')
                .' belum selesai. Tunggu sampai dana dikembalikan.';
        }

        $komplain = $this->komplain()->whereIn('status_komplain', [Komplain::DIAJUKAN, Komplain::DIPROSES])->count();
        if ($komplain > 0) {
            $alasan[] = 'Masih ada '.$komplain.' komplain yang belum selesai ditangani.';
        }

        return $alasan;
    }

    /**
     * Menghapus akun.
     *  - Belum pernah memesan  -> baris klien dihapus permanen.
     *  - Punya riwayat pesanan -> data perusahaan tetap disimpan untuk pembukuan (faktur, laporan penjualan),
     *    tetapi kata sandi diganti acak dan email dilepas sehingga tidak bisa masuk lagi dan email bisa didaftarkan ulang.
     *
     * @return bool true = dihapus permanen, false = hanya dinonaktifkan (riwayat pesanan disimpan)
     */
    public function hapusAkun(): bool
    {
        return DB::transaction(function () {
            Notifikasi::where('penerima', 'klien')->where('id_klien', $this->id_klien)->delete();

            if ($this->pesanan()->doesntExist()) {
                $this->delete();

                return true;
            }

            $this->forceFill([
                'email' => 'dihapus-'.$this->id_klien.'-'.now()->timestamp.'@segelprima.invalid',
                'password' => Hash::make(Str::random(40)),
            ])->save();

            return false;
        });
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
