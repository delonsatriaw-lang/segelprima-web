<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Keranjang belanja klien disimpan di session (bukan tabel database),
 * karena pada class diagram keranjang hanya atribut "-keranjang: list" di MenuPemesanan.
 *
 * Satu baris keranjang = produk (bahan, ukuran, warna) + pilihan klien (metode penyegelan, opsi cetak).
 * Produk yang sama dengan pilihan berbeda menjadi baris yang berbeda.
 * Format session: ['keranjang' => [kunci => ['id_produk', 'metode', 'opsi', 'jumlah', 'logo', 'dipilih']]]
 * "dipilih" = baris dicentang untuk di-checkout (baris baru otomatis tercentang). Hanya baris yang dipilih
 * yang ikut dipesan; baris lain tetap tinggal di keranjang.
 */
class Keranjang
{
    private const KUNCI = 'keranjang';

    /** Kunci baris (pendek, aman dipakai di URL) dari produk + metode + opsi */
    public static function kunci(int $idProduk, string $metode, string $opsi): string
    {
        return substr(md5($idProduk.'|'.mb_strtolower($metode).'|'.mb_strtolower($opsi)), 0, 12);
    }

    /** @return array<string, array{id_produk:int, metode:string, opsi:string, jumlah:int, logo:?string}> */
    public static function isi(): array
    {
        return session(self::KUNCI, []);
    }

    public static function baris(string $kunci): ?array
    {
        return self::isi()[$kunci] ?? null;
    }

    /** Jumlah (pcs) seluruh baris untuk satu produk (stok dihitung per produk) */
    public static function jumlahProduk(int $idProduk): int
    {
        return (int) collect(self::isi())->where('id_produk', $idProduk)->sum('jumlah');
    }

    public static function tambah(int $idProduk, string $metode, string $opsi, int $jumlah): string
    {
        $kunci = self::kunci($idProduk, $metode, $opsi);
        $isi = self::isi();
        $isi[$kunci] = [
            'id_produk' => $idProduk, 'metode' => $metode, 'opsi' => $opsi,
            'jumlah' => ($isi[$kunci]['jumlah'] ?? 0) + $jumlah,
            'logo' => $isi[$kunci]['logo'] ?? null,
            'dipilih' => true,
        ];
        session([self::KUNCI => $isi]);

        return $kunci;
    }

    public static function ubah(string $kunci, int $jumlah): void
    {
        $isi = self::isi();
        if (! isset($isi[$kunci])) {
            return;
        }
        if ($jumlah <= 0) {
            self::buangFile($isi[$kunci]['logo'] ?? null);
            unset($isi[$kunci]);
        } else {
            $isi[$kunci]['jumlah'] = $jumlah;
        }
        session([self::KUNCI => $isi]);
    }

    public static function hapus(string $kunci): void
    {
        self::ubah($kunci, 0);
    }

    /** Tandai baris yang dicentang untuk di-checkout; baris lain tidak dipilih */
    public static function pilih(array $kunciDipilih): void
    {
        $kunciDipilih = array_map('strval', $kunciDipilih);
        $isi = self::isi();
        foreach ($isi as $kunci => $baris) {
            $isi[$kunci]['dipilih'] = in_array((string) $kunci, $kunciDipilih, true);
        }
        session([self::KUNCI => $isi]);
    }

    /**
     * Keluarkan baris yang sudah dipesan dari keranjang (baris yang tidak dipilih tetap tinggal).
     * File logo tidak dihapus: setelah pesanan dibuat, logo sudah tercatat pada detail pesanan.
     */
    public static function keluarkan(array $daftarKunci): void
    {
        $isi = self::isi();
        foreach ($daftarKunci as $kunci) {
            unset($isi[(string) $kunci]);
        }
        empty($isi) ? session()->forget(self::KUNCI) : session([self::KUNCI => $isi]);
    }

    public static function kosongkan(): void
    {
        // file logo tidak dihapus: setelah pesanan dibuat, logo sudah tercatat pada detail pesanan
        session()->forget(self::KUNCI);
    }

    public static function logo(string $kunci): ?string
    {
        return self::baris($kunci)['logo'] ?? null;
    }

    /** Simpan logo terbaru untuk satu baris; logo sebelumnya (bila ada) dihapus dari penyimpanan */
    public static function simpanLogo(string $kunci, string $path): void
    {
        $isi = self::isi();
        if (! isset($isi[$kunci])) {
            return;
        }
        $lama = $isi[$kunci]['logo'] ?? null;
        if ($lama && $lama !== $path) {
            self::buangFile($lama);
        }
        $isi[$kunci]['logo'] = $path;
        session([self::KUNCI => $isi]);
    }

    private static function buangFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function jumlahItem(): int
    {
        return count(self::isi());
    }

    /**
     * Daftar baris lengkap dengan produk dan pilihan klien. Sengaja TANPA harga: harga ditetapkan Admin setelah pesanan diajukan
     * dan tidak boleh tampil ke Klien selama pesanan belum ditawar.
     *
     * @return Collection<int, object{kunci:string, produk:Produk, metode:string, opsi:string, jumlah:int, logo:?string, butuhLogo:bool, dipilih:bool, spesifikasi:string}>
     */
    public static function item(): Collection
    {
        $isi = self::isi();
        if (empty($isi)) {
            return collect();
        }

        $produk = Produk::aktif()->whereIn('id_produk', collect($isi)->pluck('id_produk')->unique()->all())->get()->keyBy('id_produk');

        return collect($isi)->map(function ($b, $kunci) use ($produk) {
            $p = $produk->get($b['id_produk']);
            if (! $p) {
                return null;
            }

            return (object) [
                'kunci' => (string) $kunci,
                'produk' => $p,
                'metode' => $b['metode'],
                'opsi' => $b['opsi'],
                'jumlah' => (int) $b['jumlah'],
                'logo' => $b['logo'] ?? null,
                'butuhLogo' => Produk::opsiButuhLogo($b['opsi']),
                'dipilih' => (bool) ($b['dipilih'] ?? true),
                'spesifikasi' => collect([$p->warna, $b['metode'], $b['opsi']])->filter()->join(' · '),
            ];
        })->filter()->values();
    }

    /** Hanya baris yang dicentang untuk di-checkout */
    public static function itemDipilih(): Collection
    {
        return self::item()->filter(fn ($i) => $i->dipilih)->values();
    }

    /** Jumlah seluruh pcs di keranjang */
    public static function totalPcs(?Collection $item = null): int
    {
        return (int) ($item ?? self::item())->sum('jumlah');
    }
}
