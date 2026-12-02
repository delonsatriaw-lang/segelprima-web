<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\MetodePenyegelan;
use App\Models\OpsiCetak;
use App\Models\Produk;
use App\Models\Ukuran;
use App\Models\Warna;
use App\Services\FaqOtomatis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola daftar pilihan (master) dropdown spesifikasi produk:
 * Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak.
 * Satu controller dipakai bersama; jenisnya ditentukan oleh parameter rute `jenis`.
 */
class ManajerSpesifikasiController extends Controller
{
    /**
     * jenis => konfigurasi.
     * slug: bagian URL & nama rute | kolom: kolom nilai di tabel master | kolom_produk: nama isian pada form
     * pakai: [tabel, kolom, satuan] tempat nilai ini dipakai. Bahan/ukuran/warna membentuk produk; metode penyegelan & opsi
     * cetak dipilih klien saat memesan sehingga tercatat pada baris pesanan (detail_pesanan).
     */
    public const JENIS = [
        'bahan' => [
            'model' => Bahan::class, 'slug' => 'bahan', 'judul' => 'Bahan',
            'kolom' => 'nama_bahan', 'kolom_produk' => 'bahan', 'angka' => false, 'pakai' => ['produk', 'bahan', 'produk'],
            'contoh' => 'Aluminium foil', 'label_isian' => 'Nama bahan',
        ],
        'ukuran' => [
            'model' => Ukuran::class, 'slug' => 'ukuran', 'judul' => 'Ukuran',
            'kolom' => 'nilai_mm', 'kolom_produk' => 'ukuran_mm', 'angka' => true, 'pakai' => ['produk', 'ukuran_mm', 'produk'],
            'contoh' => '28', 'label_isian' => 'Diameter (mm)',
        ],
        'warna' => [
            'model' => Warna::class, 'slug' => 'warna', 'judul' => 'Warna',
            'kolom' => 'nama_warna', 'kolom_produk' => 'warna', 'angka' => false, 'pakai' => ['produk', 'warna', 'produk'],
            'contoh' => 'Abu-abu metalik', 'label_isian' => 'Nama warna',
        ],
        'metode' => [
            'model' => MetodePenyegelan::class, 'slug' => 'metode-penyegelan', 'judul' => 'Metode Penyegelan',
            'kolom' => 'nama_metode', 'kolom_produk' => 'metode_penyegelan', 'angka' => false, 'pakai' => ['detail_pesanan', 'metode_penyegelan', 'baris pesanan'],
            'contoh' => 'Induction sealing', 'label_isian' => 'Nama metode penyegelan',
        ],
        'cetak' => [
            'model' => OpsiCetak::class, 'slug' => 'opsi-cetak', 'judul' => 'Opsi Cetak',
            'kolom' => 'nama_opsi', 'kolom_produk' => 'opsi_cetak', 'angka' => false, 'pakai' => ['detail_pesanan', 'opsi_cetak', 'baris pesanan'],
            'contoh' => 'Cetak logo 1 warna', 'label_isian' => 'Nama opsi cetak',
        ],
    ];

    /** Daftar pilihan untuk dropdown pada form produk: kolom_produk => [nilai, ...] (urut) */
    public static function daftarPilihan(): array
    {
        $hasil = [];
        foreach (self::JENIS as $cfg) {
            $hasil[$cfg['kolom_produk']] = $cfg['model']::query()->orderBy($cfg['kolom'])->pluck($cfg['kolom'])
                ->map(fn ($v) => $cfg['angka'] ? (float) $v : $v)->values()->all();
        }

        return $hasil;
    }

    private function cfg(string $jenis): array
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);

        return self::JENIS[$jenis];
    }

    private function cari(array $cfg, $id)
    {
        return $cfg['model']::findOrFail($id);
    }

    /** Nilai pilihan dalam bentuk yang enak dibaca (ukuran: Ø 28 mm) */
    private function teksNilai(array $cfg, $nilai): string
    {
        return $cfg['angka'] ? Produk::labelUkuran((float) $nilai) : (string) $nilai;
    }

    /** Jumlah produk (atau baris pesanan) yang memakai nilai tertentu */
    private function pemakai(array $cfg, $nilai): int
    {
        [$tabel, $kolom] = $cfg['pakai'];

        return DB::table($tabel)->where($kolom, $nilai)->count();
    }

    /** Validasi dengan nama field `nilai` -> dipetakan ke kolom master */
    private function validasi(Request $request, array $cfg, $abaikanId = null): mixed
    {
        // nama tidak boleh kembar; untuk ukuran (angka) dibandingkan sebagai angka, untuk teks tanpa membedakan huruf besar/kecil
        $unik = function ($atribut, $nilai, $gagal) use ($cfg, $abaikanId) {
            $model = new $cfg['model'];
            $q = $cfg['angka']
                ? $model->newQuery()->where($cfg['kolom'], round((float) $nilai, 2))
                : $model->newQuery()->whereRaw('LOWER('.$cfg['kolom'].') = ?', [mb_strtolower(trim((string) $nilai))]);
            if ($abaikanId) {
                $q->where($model->getKeyName(), '!=', $abaikanId);
            }
            if ($q->exists()) {
                $gagal($cfg['judul'].' tersebut sudah ada.');
            }
        };

        if ($cfg['angka']) {
            // Ukuran = DIAMETER seal (mm). Harus angka presisi: 1-999 mm, maksimal 2 angka di belakang titik desimal.
            // Nilai yang tidak presisi DITOLAK (tidak dibulatkan diam-diam).
            $request->merge(['nilai' => trim((string) $request->input('nilai'))]);
            $dasar = ['bail', 'required', 'numeric', 'min:1', 'max:999', 'regex:/^\d{1,3}(\.\d{1,2})?$/'];
            $pesan = [
                'nilai.required' => 'Diameter wajib diisi.',
                'nilai.numeric' => 'Diameter harus berupa angka. Gunakan titik (bukan koma) untuk desimal, contoh: 28 atau 28.5.',
                'nilai.min' => 'Diameter minimal 1 mm.',
                'nilai.max' => 'Diameter maksimal 999 mm.',
                'nilai.regex' => 'Diameter tidak presisi. Isi angka biasa dengan maksimal 2 angka di belakang titik desimal, contoh: 28 atau 28.5.',
            ];
            $atribut = ['nilai' => 'diameter'];
        } else {
            $dasar = ['required', 'string', 'max:'.($cfg['kolom'] === 'nama_warna' ? 56 : 100)];
            $pesan = [];
            $atribut = ['nilai' => strtolower($cfg['judul'])];
        }

        $data = $request->validate(
            ['nilai' => array_merge($dasar, [$unik])],
            $pesan,
            $atribut
        );

        $nilai = $data['nilai'];

        return $cfg['angka'] ? round((float) $nilai, 2) : trim($nilai);
    }

    public function daftar(Request $request)
    {
        $jenis = (string) $request->route('jenis');
        $cfg = $this->cfg($jenis);
        $model = $cfg['model'];

        $items = $model::query()->orderBy($cfg['kolom'])->get()
            ->each(fn ($item) => $item->jumlah_produk = $this->pemakai($cfg, $item->{$cfg['kolom']}));

        $edit = $request->filled('edit') ? $model::find($request->query('edit')) : null;

        return view('admin.spesifikasi.index', [
            'jenis' => $jenis,
            'cfg' => $cfg,
            'items' => $items,
            'edit' => $edit,
            'kunci' => (new $model)->getKeyName(),
        ]);
    }

    public function simpan(Request $request)
    {
        $jenis = (string) $request->route('jenis');
        $cfg = $this->cfg($jenis);
        $nilai = $this->validasi($request, $cfg);

        $cfg['model']::create([$cfg['kolom'] => $nilai]);
        $this->sinkronFaq($request, $cfg);

        return redirect()->route('admin.'.$cfg['slug'].'.index')->with('notifikasi', $this->notifikasi(
            'Spesifikasi '.strtolower($cfg['judul']).' ditambahkan',
            $this->teksNilai($cfg, $nilai).' kini tersedia di halaman produk klien.',
            $this->mempengaruhiFaq($cfg) ? ['FAQ dan chatbot ikut diperbarui.'] : []
        ));
    }

    public function ubah(Request $request)
    {
        // parameter rute dibaca lewat nama (bukan urutan argumen), karena `jenis` berasal dari defaults() rute
        $jenis = (string) $request->route('jenis');
        $id = $request->route('id');
        $cfg = $this->cfg($jenis);
        $item = $this->cari($cfg, $id);
        $nilai = $this->validasi($request, $cfg, $item->getKey());
        $lama = $item->{$cfg['kolom']};

        // Ganti nama pilihan => produk yang memakainya ikut diperbarui
        $jumlahProduk = $this->pemakai($cfg, $lama);
        DB::transaction(function () use ($cfg, $item, $nilai, $lama) {
            [$tabel, $kolom] = $cfg['pakai'];
            DB::table($tabel)->where($kolom, $lama)->update([$kolom => $nilai]);
            $item->update([$cfg['kolom'] => $nilai]);
        });
        $this->sinkronFaq($request, $cfg);

        $rincian = [];
        if ($jumlahProduk > 0) {
            $rincian[] = "{$jumlahProduk} {$cfg['pakai'][2]} yang memakai pilihan ini ikut diperbarui.";
        }
        if ($this->mempengaruhiFaq($cfg)) {
            $rincian[] = 'FAQ dan chatbot ikut diperbarui.';
        }

        return redirect()->route('admin.'.$cfg['slug'].'.index')->with('notifikasi', $this->notifikasi(
            'Spesifikasi '.strtolower($cfg['judul']).' diperbarui',
            $this->teksNilai($cfg, $lama).' → '.$this->teksNilai($cfg, $nilai),
            $rincian
        ));
    }

    /** Tandai bahan / ukuran / warna tersedia atau tidak tersedia (produk terkait ikut tampil / nonaktif di katalog) */
    public function ubahKetersediaan(Request $request)
    {
        $cfg = $this->cfg((string) $request->route('jenis'));
        abort_unless($cfg['pakai'][0] === 'produk', 404);
        $item = $this->cari($cfg, $request->route('id'));

        $item->update(['tersedia' => ! $item->tersedia]);
        $nama = $cfg['angka'] ? \App\Models\Produk::labelUkuran((float) $item->{$cfg['kolom']}) : $item->{$cfg['kolom']};
        $jumlah = $this->pemakai($cfg, $item->{$cfg['kolom']});

        return redirect()->route('admin.'.$cfg['slug'].'.index')->with('success', $item->tersedia
            ? $cfg['judul'].' '.$nama.' kembali tersedia. '.$jumlah.' produk terkait tampil lagi di katalog klien (bila produknya aktif).'
            : $cfg['judul'].' '.$nama.' ditandai tidak tersedia. '.$jumlah.' produk terkait tampil sebagai "Tidak tersedia" di katalog klien.');
    }

    public function hapus(Request $request)
    {
        $jenis = (string) $request->route('jenis');
        $id = $request->route('id');
        $cfg = $this->cfg($jenis);
        $item = $this->cari($cfg, $id);
        $url = route('admin.'.$cfg['slug'].'.index');

        // Bahan/ukuran/warna yang masih membentuk produk tidak boleh dihapus.
        // Metode penyegelan & opsi cetak boleh dihapus kapan saja: riwayat pesanan tetap menyimpan teks pilihan klien.
        $dipakai = $cfg['pakai'][0] === 'produk' ? $this->pemakai($cfg, $item->{$cfg['kolom']}) : 0;
        if ($dipakai > 0) {
            return redirect($url)->with('error',
                $cfg['judul']." ini masih dipakai {$dipakai} produk, jadi tidak dapat dihapus. Ubah dulu spesifikasi produk tersebut.");
        }

        return $this->hapusData($item, $url, fn () => $this->sinkronFaq($request, $cfg));
    }

    /** Bahan / warna / ukuran / metode penyegelan / opsi cetak berubah -> FAQ terkait (dan jawaban chatbot) ikut berubah */
    private function sinkronFaq(Request $request, array $cfg): void
    {
    $idAdmin = $request->user('admin')?->id_admin;

    match ($cfg['slug']) {
        'bahan' => FaqOtomatis::sinkronBahan($idAdmin),
        'warna' => FaqOtomatis::sinkronWarna($idAdmin),
        'ukuran' => FaqOtomatis::sinkronUkuran($idAdmin),
        'metode-penyegelan' => FaqOtomatis::sinkronMetode($idAdmin),
        'opsi-cetak' => FaqOtomatis::sinkronCetak($idAdmin),
        default => null,
    };
    }

    private function mempengaruhiFaq(array $cfg): bool
    {
    return in_array($cfg['slug'], ['bahan', 'warna', 'ukuran', 'metode-penyegelan', 'opsi-cetak'], true);
    }
}
