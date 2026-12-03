<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Produk;
use App\Models\Ukuran;
use App\Models\Warna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * ManajerProduk (class diagram): +tampilKatalog() +filterProduk() +pilihSpesifikasi() +mengelolaProduk()
 * Halaman klien: MenuProduk  |  Halaman admin: MenuKelolaProduk
 */
class ManajerProdukController extends Controller
{
    /** Kolom spesifikasi pada tabel produk => label */
    private const SPESIFIKASI = [
        'bahan' => 'Bahan',
        'ukuran_mm' => 'Ukuran (diameter)',
        'warna' => 'Warna',
    ];

    /** Nilai unik suatu kolom spesifikasi (urut), dari produk yang diberikan */
    private function nilaiUnik(string $kolom, $query = null): array
    {
        $query ??= Produk::query();

        return $query->distinct()->orderBy($kolom)->pluck($kolom)
            ->map(fn ($v) => $kolom === 'ukuran_mm' ? (float) $v : $v)->values()->all();
    }

    /**
     * Pilihan filter katalog = nilai dari produk aktif + nilai yang ditambahkan Admin
     * di menu Kelola Bahan/Ukuran/Warna (supaya bahan baru langsung muncul di halaman produk klien).
     */
    private function pilihanFilter(string $kolom): array
    {
        $dariProduk = $this->nilaiUnik($kolom, Produk::aktif());
        $dariMaster = match ($kolom) {
            'bahan' => Bahan::pluck('nama_bahan')->all(),
            'warna' => Warna::pluck('nama_warna')->all(),
            'ukuran_mm' => Ukuran::pluck('nilai_mm')->map(fn ($v) => (float) $v)->all(),
        };

        $gabung = collect($dariProduk)->merge($dariMaster)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->unique(fn ($v) => is_string($v) ? mb_strtolower(trim($v)) : $v);

        return ($kolom === 'ukuran_mm' ? $gabung->sort() : $gabung->sortBy(fn ($v) => mb_strtolower($v)))
            ->values()->all();
    }

    /* ======================= KLIEN ======================= */

    public function tampilBeranda()
    {
        // "Produk populer" = produk aktif yang paling banyak dipesan
        $produkPopuler = Produk::aktif()
            ->withSum('detailPesanan as total_dipesan', 'jumlah_order')
            ->orderByDesc('total_dipesan')->orderBy('id_produk')
            ->take(4)->get();

        return view('klien.beranda', compact('produkPopuler'));
    }

    /** tampilKatalog() + filterProduk(): filter bahan, ukuran, warna + pencarian */
    public function filterProduk(Request $request)
    {
        $filter = [
            'bahan' => array_values(array_filter((array) $request->query('bahan', []), 'is_string')),
            'ukuran' => array_map('floatval', array_filter((array) $request->query('ukuran', []), 'is_scalar')),
            'warna' => array_values(array_filter((array) $request->query('warna', []), 'is_string')),
        ];
        $cari = trim((string) $request->query('cari', ''));

        // Produk nonaktif / spesifikasinya tidak tersedia tetap tampil di katalog,
        // namun diberi label "Tidak tersedia" dan tidak dapat dipesan.
        $produk = Produk::query()
            ->when($filter['bahan'], fn ($q, $v) => $q->whereIn('bahan', $v))
            ->when($filter['ukuran'], fn ($q, $v) => $q->whereIn('ukuran_mm', $v))
            ->when($filter['warna'], fn ($q, $v) => $q->whereIn('warna', $v))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($q) use ($cari) {
                    $q->where('nama_produk', 'like', "%{$cari}%")
                        ->orWhere('deskripsi', 'like', "%{$cari}%")
                        ->orWhere('bahan', 'like', "%{$cari}%")
                        ->orWhere('warna', 'like', "%{$cari}%");
                });
            })
            ->orderBy('ukuran_mm')
            ->orderBy('nama_produk')
            ->paginate(9)->withQueryString();

        return view('klien.produk', [
            'produk' => $produk,
            'filter' => $filter,
            'cari' => $cari,
            'daftarBahan' => $this->pilihanFilter('bahan'),
            'daftarUkuran' => $this->pilihanFilter('ukuran_mm'),
            'daftarWarna' => $this->pilihanFilter('warna'),
        ]);
    }

    public function tampilDetailProduk(Produk $produk)
    {
        abort_unless($produk->tampilDiKatalog(), 404);

        // Pilihan spesifikasi diambil dari produk aktif yang tersedia
        $opsi = [];
        foreach (self::SPESIFIKASI as $kolom => $label) {
            $opsi[$kolom] = $this->nilaiUnik($kolom, Produk::aktif());
        }

        // Metode penyegelan & opsi cetak dipilih klien saat memesan; daftarnya dikelola Admin
        $master = ManajerSpesifikasiController::daftarPilihan();

        return view('klien.produk-detail', [
            'produk' => $produk,
            'spesifikasi' => self::SPESIFIKASI,
            'opsi' => $opsi,
            'daftarMetode' => $master['metode_penyegelan'],
            'daftarOpsiCetak' => $master['opsi_cetak'],
        ]);
    }

    /**
     * pilihSpesifikasi(): klien mengganti dropdown spesifikasi -> cari produk
     * yang kombinasinya cocok, lalu tampilkan produk tersebut.
     */
    public function pilihSpesifikasi(Request $request, Produk $produk)
    {
        // Validasi pilihan: hanya nilai yang terdaftar pada data bahan, ukuran (diameter), warna,
        // yang diterima. Nilai lain (mis. diameter ketikan sendiri) ditolak.
        $validator = Validator::make($request->query(), [
            'bahan' => ['nullable', 'string', Rule::exists('bahan', 'nama_bahan')],
            'ukuran_mm' => ['nullable', 'numeric', Rule::exists('ukuran', 'nilai_mm')],
            'warna' => ['nullable', 'string', Rule::exists('warna', 'nama_warna')],
        ], [
            'ukuran_mm.numeric' => 'Diameter harus dipilih dari daftar ukuran standar.',
            'ukuran_mm.exists' => 'Diameter yang dipilih bukan ukuran standar yang tersedia.',
        ]);
        if ($validator->fails()) {
            return redirect()->route('produk.show', $produk)->with('error', $validator->errors()->first());
        }

        $pilihan = [];
        foreach (array_keys(self::SPESIFIKASI) as $k) {
            $nilai = $request->query($k, $produk->$k);
            $pilihan[$k] = is_scalar($nilai) ? $nilai : $produk->$k;
        }

        $cocok = Produk::aktif()->where($pilihan)->first();
        if ($cocok) {
            return redirect()->route('produk.show', $cocok);
        }

        // Tidak ada yang persis sama: utamakan bahan + ukuran yang dipilih
        $mirip = Produk::aktif()
            ->where('bahan', $pilihan['bahan'])
            ->where('ukuran_mm', $pilihan['ukuran_mm'])
            ->first();

        return redirect()->route('produk.show', $mirip ?? $produk)
            ->with('error', 'Kombinasi spesifikasi tersebut belum tersedia. Ditampilkan produk yang paling mendekati.');
    }

    /* ======================= ADMIN ======================= */

    /** mengelolaProduk(): tampilDaftarProduk() + tampilFormProduk() */
    public function tampilDaftarProduk(Request $request)
    {
        // Mengubah produk dilakukan di halaman tersendiri; tautan lama "?edit=ID" diarahkan ke sana
        if ($request->filled('edit') && ($lama = Produk::find($request->query('edit')))) {
            return redirect()->route('admin.produk.edit', $lama);
        }

        return view('admin.produk.index', [
            'items' => Produk::withCount('detailPesanan')->orderBy('bahan')->orderBy('ukuran_mm')->orderBy('nama_produk')->get(),
            'edit' => null, // panel samping selalu "Tambah produk"
            // isi dropdown spesifikasi: diambil dari menu Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak
            'pilihan' => ManajerSpesifikasiController::daftarPilihan(),
        ]);
    }

    /** Halaman "Ubah produk" (terpisah dari daftar produk) */
    public function tampilUbahProduk(Produk $produk)
    {
        return view('admin.produk.edit', [
            'edit' => $produk,
            'pilihan' => ManajerSpesifikasiController::daftarPilihan(),
        ]);
    }

    /** Pesan khusus validasi form produk (admin) */
    private function pesan(): array
    {
        return [
            'ukuran_mm.numeric' => 'Diameter harus dipilih dari daftar ukuran standar.',
            'ukuran_mm.exists' => 'Diameter harus dipilih dari daftar ukuran standar yang tersedia.',
            'stok.required' => 'Stok wajib diisi (isi 0 bila barang habis).',
            'stok.integer' => 'Stok harus berupa bilangan bulat.',
            'stok.min' => 'Stok tidak boleh negatif.',
            'cocok_untuk.required' => 'Centang minimal satu jenis wadah yang cocok untuk seal ini.',
            'cocok_untuk.min' => 'Centang minimal satu jenis wadah yang cocok untuk seal ini.',
            'cocok_untuk.*.in' => 'Jenis wadah harus dipilih dari daftar yang tersedia.',
        ];
    }

    private function aturan(): array
    {
        return [
            // spesifikasi harus dipilih dari daftar master (menu Bahan, Ukuran, Warna)
            'bahan' => ['required', 'string', Rule::exists('bahan', 'nama_bahan')],
            'ukuran_mm' => ['required', 'numeric', Rule::exists('ukuran', 'nilai_mm')],
            'warna' => ['required', 'string', Rule::exists('warna', 'nama_warna')],
            // harga ditetapkan Admin per pesanan dan MOQ seragam 100 pcs, jadi tidak diisi di form produk
            'stok' => 'required|integer|min:0|max:100000000',
            // nama & deskripsi tidak diketik bebas: dibentuk sistem dari spesifikasi dan wadah yang dicentang
            'cocok_untuk' => ['required', 'array', 'min:1'],
            'cocok_untuk.*' => ['string', Rule::in(Produk::WADAH)],
            'foto_produk' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    /**
     * Nama produk selalu dibentuk sistem dari bahan, ukuran, dan warna ("Aluminium foil 28 mm Abu-abu metalik"),
     * jadi admin tidak dapat mengetik nama bebas. Bila nama kembar dengan produk lain, nomor urut ditambahkan.
     */
    private function rapikanNama(array $data, ?Produk $lama = null): string
    {
        $nama = Produk::namaBaku($data['bahan'], $data['ukuran_mm'], $data['warna']);

        $kembar = fn (string $n) => Produk::where('nama_produk', $n)
            ->when($lama, fn ($q) => $q->where('id_produk', '!=', $lama->id_produk))->exists();

        if ($kembar($nama)) {
            $nama = Str::limit($nama.' (2)', 100, '');
        }

        return $nama;
    }

    /** Wadah yang dicentang disimpan (urut daftar baku) dan deskripsi baku disusun darinya */
    private function susunDeskripsi(array $data): array
    {
        $data['cocok_untuk'] = array_values(array_intersect(Produk::WADAH, $data['cocok_untuk']));
        $data['deskripsi'] = Produk::deskripsiBaku($data['bahan'], $data['ukuran_mm'], $data['warna'], $data['cocok_untuk']);

        return $data;
    }

    private function ukuranLabel(mixed $nilai): string
    {
        return Produk::labelUkuran((float) $nilai);
    }

    /** Nilai kolom produk dalam bentuk yang enak dibaca (untuk notifikasi) */
    private function teksNilai(string $kolom, mixed $nilai): string
    {
        return match ($kolom) {
            'ukuran_mm' => $this->ukuranLabel($nilai),
            'harga' => 'Rp '.number_format((float) $nilai, 0, ',', '.').' / pcs',
            'moq', 'stok' => number_format((int) $nilai, 0, ',', '.').' pcs',
            'cocok_untuk' => implode(', ', is_array($nilai) ? $nilai : (array) json_decode((string) $nilai, true)),
            'status_aktif' => $nilai ? 'Aktif' : 'Nonaktif',
            default => (string) $nilai,
        };
    }

    /** Satu produk = satu kombinasi bahan + ukuran + warna (tidak boleh ada dua produk yang sama) */
    private function pastikanKombinasiUnik(array $data, ?Produk $lama = null): void
    {
        $ada = Produk::where('bahan', $data['bahan'])
            ->where('ukuran_mm', $data['ukuran_mm'])
            ->where('warna', $data['warna'])
            ->when($lama, fn ($q) => $q->where('id_produk', '!=', $lama->id_produk))
            ->exists();

        if ($ada) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bahan' => 'Produk dengan bahan, ukuran, dan warna yang sama sudah ada. Ubah produk yang sudah ada, atau pilih kombinasi lain.',
            ]);
        }
    }

    public function simpanProduk(Request $request)
    {
        $data = $request->validate($this->aturan(), $this->pesan());
        $this->pastikanKombinasiUnik($data);
        $data = $this->susunDeskripsi($data);
        $data['nama_produk'] = $this->rapikanNama($data);
        $data['id_admin'] = auth('admin')->id();
        $data['moq'] = Produk::MOQ_STANDAR;
        $data['harga'] = 0; // kolom lama; harga sebenarnya ditetapkan Admin pada tiap pesanan
        $data['status_aktif'] = $request->boolean('status_aktif');

        if ($request->hasFile('foto_produk')) {
            $data['foto_produk'] = $request->file('foto_produk')->store('produk', 'public');
        }

        $produk = Produk::create($data);

        $rincian = [];
        foreach (array_merge(self::SPESIFIKASI, ['cocok_untuk' => 'Cocok untuk', 'stok' => 'Stok']) as $kolom => $label) {
            $rincian[] = $label.': '.$this->teksNilai($kolom, $produk->$kolom);
        }

        return redirect()->route('admin.produk.index')->with('notifikasi', $this->notifikasi(
            'Produk baru ditambahkan',
            $produk->nama_produk.($produk->status_aktif ? ' kini tampil di katalog klien.' : ' disimpan dengan status nonaktif (tampil sebagai "Tidak tersedia" di katalog).'),
            $rincian
        ));
    }

    public function ubahProduk(Request $request, Produk $produk)
    {
        $data = $request->validate($this->aturan(), $this->pesan());
        $this->pastikanKombinasiUnik($data, $produk);
        $data = $this->susunDeskripsi($data);
        $data['nama_produk'] = $this->rapikanNama($data, $produk);
        $data['status_aktif'] = $request->boolean('status_aktif');

        $fotoBaru = $request->hasFile('foto_produk');
        if ($fotoBaru) {
            // Foto lama tetap disimpan bila masih dipakai riwayat pesanan
            if ($produk->foto_produk && ! DetailPesanan::where('foto_produk', $produk->foto_produk)->exists()) {
                Storage::disk('public')->delete($produk->foto_produk);
            }
            $data['foto_produk'] = $request->file('foto_produk')->store('produk', 'public');
        } else {
            unset($data['foto_produk']);
        }

        $produk->fill($data);

        // Catat apa saja yang berubah (sebelum disimpan) untuk isi notifikasi
        $label = array_merge(
            ['nama_produk' => 'Nama'],
            self::SPESIFIKASI,
            ['cocok_untuk' => 'Cocok untuk', 'stok' => 'Stok', 'status_aktif' => 'Status']
        );
        $rincian = [];
        $spesifikasiBerubah = false;
        foreach ($label as $kolom => $nama) {
            if ($produk->isDirty($kolom)) {
                $rincian[] = $nama.': '.$this->teksNilai($kolom, $produk->getOriginal($kolom)).' → '.$this->teksNilai($kolom, $produk->$kolom);
                $spesifikasiBerubah = $spesifikasiBerubah || array_key_exists($kolom, self::SPESIFIKASI);
            }
        }
        if ($fotoBaru) {
            $rincian[] = 'Foto produk diganti';
        }
        if ($produk->isDirty('deskripsi')) {
            $rincian[] = 'Deskripsi diperbarui';
        }

        $produk->save();

        $notifikasi = match (true) {
            $spesifikasiBerubah => $this->notifikasi('Spesifikasi produk diperbarui', $produk->nama_produk, $rincian),
            $rincian !== [] => $this->notifikasi('Produk diperbarui', $produk->nama_produk, $rincian),
            default => $this->notifikasi('Tidak ada perubahan', $produk->nama_produk.' disimpan tanpa perubahan data.', [], 'info'),
        };

        return redirect()->route('admin.produk.index')->with('notifikasi', $notifikasi);
    }

    public function hapusProduk(Produk $produk)
    {
        if ($produk->detailPesanan()->exists()) {
            $this->siapkanUrungkan('ubah', $produk, ['status_aktif' => $produk->status_aktif], route('admin.produk.index'));
            $produk->update(['status_aktif' => false]);

            return redirect()->route('admin.produk.index')
                ->with('success', 'Produk sudah pernah dipesan, sehingga dinonaktifkan (tidak dihapus).');
        }

        return $this->hapusData($produk, route('admin.produk.index'), function (Produk $p) {
            if ($p->foto_produk) {
                Storage::disk('public')->delete($p->foto_produk);
            }
        });
    }
}