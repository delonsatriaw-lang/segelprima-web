<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = ['penerima', 'id_klien', 'jenis', 'judul', 'pesan', 'tautan', 'sudah_dibaca', 'dibuat_pada'];

    protected $casts = [
        'sudah_dibaca' => 'boolean',
        'dibuat_pada' => 'datetime',
    ];

    public function scopeUntuk(Builder $q, string $penerima, ?int $idKlien = null): Builder
    {
        return $q->where('penerima', $penerima)
            ->when($penerima === 'klien', fn ($w) => $w->where('id_klien', $idKlien));
    }

    public function scopeBelumDibaca(Builder $q): Builder
    {
        return $q->where('sudah_dibaca', false);
    }

    /**
     * ID pesanan yang dibahas notifikasi ini (null = notifikasi umum, mis. akun).
     * Dibaca dari nomor pesanan (SG-004; notifikasi lama EL-004) pada judul/pesan, nomor komplain (KP-003), atau alamat tautan,
     * sehingga notifikasi lama pun ikut terkelompok tanpa perlu kolom baru di database.
     */
    public function idPesanan(array $petaKomplain = []): ?int
    {
        $teks = $this->judul.' '.$this->pesan;
        if (preg_match('/\b(?:SG|EL)-(\d+)\b/', $teks, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/\bKP-(\d+)\b/', $teks, $m) && isset($petaKomplain[(int) $m[1]])) {
            return (int) $petaKomplain[(int) $m[1]];
        }
        if ($this->tautan && preg_match('#/pesanan/(\d+)|[?&](?:kelola|pesanan)=(\d+)#', $this->tautan, $m)) {
            return (int) ($m[1] ?: $m[2]);
        }

        return null;
    }

    /**
     * Kelompokkan notifikasi per pesanan agar tidak bercampur.
     * Hasil: koleksi grup {kunci, id_pesanan, judul, sub, belum, items}, diurutkan dari grup dengan notifikasi terbaru.
     * Grup "Umum" (kunci 0) menampung notifikasi yang tidak terkait pesanan.
     */
    public static function kelompokkan(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return collect();
        }

        $idKomplain = $items->map(fn ($n) => preg_match('/\bKP-(\d+)\b/', $n->judul.' '.$n->pesan, $m) ? (int) $m[1] : null)
            ->filter()->unique()->values();
        $petaKomplain = $idKomplain->isEmpty() ? [] : Komplain::whereIn('id_komplain', $idKomplain)->pluck('id_pesanan', 'id_komplain')->all();

        $perPesanan = $items->groupBy(fn ($n) => (int) $n->idPesanan($petaKomplain));
        $pesanan = Pesanan::with('detail')->whereIn('id_pesanan', $perPesanan->keys()->filter()->all())->get()->keyBy('id_pesanan');

        return $perPesanan->map(function ($daftar, $id) use ($pesanan) {
            $id = (int) $id;
            $p = $pesanan->get($id);

            return (object) [
                'kunci' => $id,
                'id_pesanan' => $id ?: null,
                'judul' => $id ? 'Pesanan SG-'.str_pad((string) $id, 3, '0', STR_PAD_LEFT) : 'Umum',
                'sub' => $id ? ($p ? $p->status_pesanan : 'Pesanan sudah tidak tersedia') : 'Notifikasi akun & lainnya',
                'tautan' => $p ? $p->id_pesanan : null,
                'belum' => $daftar->where('sudah_dibaca', false)->count(),
                'terbaru' => (int) $daftar->max('id_notifikasi'),
                'items' => $daftar->sortByDesc('id_notifikasi')->values(),
            ];
        })->sortByDesc('terbaru')->values();
    }

    /** Notifikasi untuk semua admin. Gagal mengirim tidak boleh menggagalkan proses utama. */
    public static function kirimAdmin(string $jenis, string $judul, string $pesan, ?string $tautan = null): void
    {
        self::simpan(['penerima' => 'admin'], $jenis, $judul, $pesan, $tautan);
    }

    public static function kirimKlien(int $idKlien, string $jenis, string $judul, string $pesan, ?string $tautan = null): void
    {
        self::simpan(['penerima' => 'klien', 'id_klien' => $idKlien], $jenis, $judul, $pesan, $tautan);
    }

    /**
     * Simpan notifikasi. Semua kolom diisi eksplisit (tidak bergantung pada DEFAULT / AUTO_INCREMENT di database),
     * karena tabel yang dipindahkan lewat DBeaver sering kehilangan keduanya. Bila insert biasa gagal,
     * dicoba lagi dengan ID manual. Kegagalan tidak pernah menggagalkan proses utama, tetapi selalu dicatat ke log.
     */
    private static function simpan(array $penerima, string $jenis, string $judul, string $pesan, ?string $tautan): bool
    {
        $baris = $penerima + [
            'id_klien' => null,
            'jenis' => $jenis,
            'judul' => mb_substr($judul, 0, 120),
            'pesan' => mb_substr($pesan, 0, 255),
            'tautan' => $tautan,
            'sudah_dibaca' => 0,
            'dibuat_pada' => now()->format('Y-m-d H:i:s'),
        ];

        try {
            DB::table('notifikasi')->insert($baris);

            return true;
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            $baris['id_notifikasi'] = (int) DB::table('notifikasi')->max('id_notifikasi') + 1;
            DB::table('notifikasi')->insert($baris);

            return true;
        } catch (\Throwable $e) {
            report($e);
            error_log('[NOTIFIKASI GAGAL] '.$e->getMessage());

            return false;
        }
    }

    /** Dipakai halaman diagnosa: mencoba menyimpan lalu mengembalikan pesan error (null = berhasil) */
    public static function uji(): ?string
    {
        try {
            DB::table('notifikasi')->insert([
                'penerima' => 'admin', 'id_klien' => null, 'jenis' => 'uji', 'judul' => 'Uji notifikasi',
                'pesan' => 'Notifikasi percobaan dari halaman diagnosa.', 'tautan' => null,
                'sudah_dibaca' => 0, 'dibuat_pada' => now()->format('Y-m-d H:i:s'),
            ]);

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
