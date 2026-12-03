<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\MetodePenyegelan;
use App\Models\Notifikasi;
use App\Models\OpsiCetak;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\DokumenPesanan;
use App\Services\EmailKlien;
use App\Services\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * ManajerPesanan (class diagram): +membuatPesanan() +hitungHarga() +menerimaPesanan() +mengelolaPesanan()
 * Halaman klien: MenuPemesanan, MenuPesananKlien  |  Halaman admin: MenuKelolaPesanan
 *
 * Alur: Klien memesan TANPA melihat harga -> pesanan "Menunggu Harga" + Surat Pemesanan (PDF) ->
 * Admin menetapkan harga per pcs (tetapkanHarga) -> "Menunggu Pembayaran" + Faktur (PDF) -> pembayaran transfer
 * (lihat ManajerPembayaranController).
 */
class ManajerPesananController extends Controller
{
    /* ======================= KERANJANG ======================= */

    public function tampilKeranjang()
    {
        $item = Keranjang::item();

        return view('klien.keranjang', ['item' => $item, 'totalPcs' => Keranjang::totalPcs($item)]);
    }

    /** Pesan validasi jumlah pesanan yang menjelaskan bagian yang perlu diperbaiki */
    private function pesanJumlah(): array
    {
        return [
            'jumlah.required' => 'Jumlah pesanan wajib diisi.',
            'jumlah.integer' => 'Jumlah pesanan harus berupa bilangan bulat, tanpa desimal atau huruf.',
            'jumlah.min' => 'Jumlah pesanan harus lebih dari nol.',
        ];
    }

    public function tambahKeranjang(Request $request)
    {
        // Jumlah pesanan: wajib diisi, bilangan bulat, dan lebih dari nol (kosong/nol/negatif/desimal/huruf ditolak).
        // Metode penyegelan & opsi cetak dipilih klien dari daftar yang dikelola Admin.
        $data = $request->validate([
            'id_produk' => 'required|exists:produk,id_produk',
            'metode_penyegelan' => ['required', 'string', Rule::exists('metode_penyegelan', 'nama_metode')],
            'opsi_cetak' => ['required', 'string', Rule::exists('opsi_cetak', 'nama_opsi')],
            'jumlah' => ['bail', 'required', 'integer', 'min:1'],
        ], array_merge($this->pesanJumlah(), [
            'metode_penyegelan.required' => 'Pilih metode penyegelan.',
            'metode_penyegelan.exists' => 'Metode penyegelan yang dipilih tidak tersedia.',
            'opsi_cetak.required' => 'Pilih opsi cetak.',
            'opsi_cetak.exists' => 'Opsi cetak yang dipilih tidak tersedia.',
        ]), ['jumlah' => 'Jumlah (pcs)']);

        $produk = Produk::findOrFail($data['id_produk']);
        abort_unless($produk->tampilDiKatalog(), 404);

        $metode = $data['metode_penyegelan'];
        $opsi = $data['opsi_cetak'];
        $kunci = Keranjang::kunci($produk->id_produk, $metode, $opsi);
        $butuhLogo = Produk::opsiButuhLogo($opsi);

        // Opsi cetak logo: klien wajib mengunggah logo (PNG/JPG/JPEG, maks. 2 MB), kecuali logonya sudah ada di keranjang
        if ($butuhLogo) {
            $request->validate(['logo' => $this->aturanLogo(Keranjang::logo($kunci))], $this->pesanLogo(), ['logo' => 'Logo']);
        }

        // Stok dihitung per produk (semua baris keranjang produk ini), MOQ per baris (produk + pilihan)
        if ($pesanStok = $this->pesanStok($produk, Keranjang::jumlahProduk($produk->id_produk) + $data['jumlah'])) {
            return back()->withInput()->withErrors(['jumlah' => $pesanStok]);
        }
        if ((Keranjang::baris($kunci)['jumlah'] ?? 0) + $data['jumlah'] < $produk->moq) {
            return back()->withInput()->withErrors([
                'jumlah' => 'Minimal pemesanan (MOQ) produk ini adalah '.number_format($produk->moq, 0, ',', '.').' pcs.',
            ]);
        }

        Keranjang::tambah($produk->id_produk, $metode, $opsi, (int) $data['jumlah']);
        if ($butuhLogo && $request->hasFile('logo')) {
            Keranjang::simpanLogo($kunci, $request->file('logo')->store('logo-pesanan', 'public'));
        }

        return redirect()->route('keranjang')->with('success', $produk->nama_produk.' ('.$metode.', '.$opsi.') ditambahkan ke keranjang.');
    }

    /** Unggah / ganti logo untuk baris keranjang yang memakai opsi cetak logo */
    public function ubahLogo(Request $request, string $baris)
    {
        $line = Keranjang::baris($baris);
        abort_unless($line && Produk::opsiButuhLogo($line['opsi']), 404);

        $request->validate(['logo' => ['bail', 'required', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048']], $this->pesanLogo(), ['logo' => 'Logo']);
        Keranjang::simpanLogo($baris, $request->file('logo')->store('logo-pesanan', 'public'));

        return redirect()->route('keranjang')->with('success', 'Logo berhasil diunggah.');
    }

    /** Pesan kesalahan bila jumlah melebihi stok produk jadi yang tersedia (null = stok cukup) */
    private function pesanStok(Produk $produk, int $jumlah): ?string
    {
        if ($produk->stok <= 0) {
            return $produk->nama_produk.' sedang habis stok.';
        }
        if ($produk->stok < $produk->moq) {
            return 'Stok '.$produk->nama_produk.' ('.number_format($produk->stok, 0, ',', '.').' pcs) kurang dari minimal pemesanan (MOQ '.number_format($produk->moq, 0, ',', '.').' pcs).';
        }
        if ($jumlah > $produk->stok) {
            return 'Jumlah melebihi stok. Stok '.$produk->nama_produk.' yang tersedia: '.number_format($produk->stok, 0, ',', '.').' pcs.';
        }

        return null;
    }

    /** Produk pertama di keranjang yang total jumlahnya melebihi stok saat ini (null = semua cukup) */
    private function itemMelebihiStok($item): ?string
    {
        foreach ($item->groupBy(fn ($i) => $i->produk->id_produk) as $baris) {
            if ($pesan = $this->pesanStok($baris->first()->produk, (int) $baris->sum('jumlah'))) {
                return $pesan;
            }
        }

        return null;
    }

    private function aturanLogo(?string $logoSudahAda): array
    {
        return [$logoSudahAda ? 'nullable' : 'required', 'bail', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048'];
    }

    private function pesanLogo(): array
    {
        return [
            'logo.required' => 'Unggah file logo Anda (PNG, JPG, atau JPEG) untuk opsi cetak logo.',
            'logo.file' => 'Logo harus berupa file.',
            'logo.image' => 'Logo harus berupa gambar PNG, JPG, atau JPEG.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran file logo maksimal 2 MB.',
            'logo.uploaded' => 'Logo gagal diunggah. Pastikan ukuran file maksimal 2 MB lalu coba lagi.',
        ];
    }

    /** Item bercetak logo yang logonya belum diunggah (pesanan tidak boleh dilanjutkan) */
    private function itemTanpaLogo($item)
    {
        return $item->first(fn ($i) => $i->butuhLogo && ! $i->logo);
    }

    public function ubahKeranjang(Request $request, string $baris)
    {
        $line = Keranjang::baris($baris);
        abort_unless($line, 404);
        $produk = Produk::findOrFail($line['id_produk']);

        $data = $request->validate(['jumlah' => ['bail', 'required', 'integer', 'min:0']],
            array_merge($this->pesanJumlah(), ['jumlah.min' => 'Jumlah pesanan tidak boleh negatif (isi 0 untuk menghapus dari keranjang).']),
            ['jumlah' => 'Jumlah (pcs)']);

        $jumlah = (int) $data['jumlah'];
        if ($jumlah > 0 && $jumlah < $produk->moq) {
            return back()->withErrors([
                'jumlah' => 'Minimal pemesanan '.$produk->nama_produk.' adalah '.number_format($produk->moq, 0, ',', '.').' pcs.',
            ]);
        }

        $totalProduk = Keranjang::jumlahProduk($produk->id_produk) - (int) $line['jumlah'] + $jumlah;
        if ($jumlah > 0 && ($pesanStok = $this->pesanStok($produk, $totalProduk))) {
            return back()->withErrors(['jumlah' => $pesanStok]);
        }

        Keranjang::ubah($baris, $jumlah);

        return redirect()->route('keranjang')->with('success', 'Keranjang diperbarui.');
    }

    public function hapusKeranjang(string $baris)
    {
        Keranjang::hapus($baris);

        return redirect()->route('keranjang')->with('success', 'Produk dihapus dari keranjang.');
    }

    /** Klien mencentang produk yang ingin di-checkout lalu menekan "Lanjut ke checkout" */
    public function pilihKeranjang(Request $request)
    {
        $ada = array_map('strval', array_keys(Keranjang::isi()));

        // Disimpan diam-diam setiap kali kotak centang berubah (fetch dari halaman keranjang), boleh kosong
        if ($request->expectsJson()) {
            $pilih = array_filter((array) $request->input('pilih', []), 'is_string');
            Keranjang::pilih(array_values(array_intersect($pilih, $ada)));

            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'pilih' => ['required', 'array', 'min:1'],
            'pilih.*' => ['string', 'max:32'],
        ], [
            'pilih.required' => 'Centang minimal satu produk yang ingin di-checkout.',
            'pilih.min' => 'Centang minimal satu produk yang ingin di-checkout.',
        ]);

        $dipilih = array_values(array_intersect(array_map('strval', $data['pilih']), $ada));
        if (empty($dipilih)) {
            return redirect()->route('keranjang')->with('error', 'Centang minimal satu produk yang ingin di-checkout.');
        }

        Keranjang::pilih($dipilih);

        return redirect()->route('checkout');
    }

    /** Baris keranjang yang dipilih untuk checkout + pesan bila belum ada yang dipilih */
    private function itemCheckout()
    {
        if (Keranjang::item()->isEmpty()) {
            return [collect(), 'Keranjang masih kosong.'];
        }
        $item = Keranjang::itemDipilih();

        return [$item, $item->isEmpty() ? 'Centang minimal satu produk yang ingin di-checkout.' : null];
    }

    /* ======================= CHECKOUT ======================= */

    public function tampilCheckout(Request $request)
    {
        [$item, $kosong] = $this->itemCheckout();
        if ($kosong) {
            return redirect()->route('keranjang')->with('error', $kosong);
        }

        if ($tanpaLogo = $this->itemTanpaLogo($item)) {
            return redirect()->route('keranjang')->with('error', 'Unggah logo untuk '.$tanpaLogo->produk->nama_produk.' terlebih dahulu.');
        }

        if ($pesanStok = $this->itemMelebihiStok($item)) {
            return redirect()->route('keranjang')->with('error', $pesanStok.' Sesuaikan jumlah pesanan terlebih dahulu.');
        }

        $klien = $request->user('klien');
        $checkout = session('checkout', [
            'nomor_telepon' => $klien->nomor_telepon,
            'alamat_pengiriman' => $klien->alamatDenganPatokan(),
            'catatan' => '',
        ]);

        return view('klien.checkout', [
            'item' => $item,
            'totalPcs' => Keranjang::totalPcs($item),
            'klien' => $klien,
            'checkout' => $checkout,
        ]);
    }

    public function simpanCheckout(Request $request)
    {
        $data = $request->validate([
            'nomor_telepon' => ['required', 'string', 'max:20', new \App\Rules\NomorTelepon],
            'alamat_pengiriman' => 'required|string|max:500',
            'catatan' => 'nullable|string|max:500',
        ], [], ['nomor_telepon' => 'Nomor telepon']);
        $data['nomor_telepon'] = \App\Rules\NomorTelepon::rapikan($data['nomor_telepon']);

        session(['checkout' => $data]);

        return redirect()->route('checkout.konfirmasi');
    }

    public function tampilKonfirmasiPesanan()
    {
        [$item, $kosong] = $this->itemCheckout();
        $checkout = session('checkout');

        if ($kosong) {
            return redirect()->route('keranjang')->with('error', $kosong);
        }
        if (! $checkout) {
            return redirect()->route('checkout');
        }

        return view('klien.konfirmasi-pesanan', [
            'item' => $item,
            'totalPcs' => Keranjang::totalPcs($item),
            'checkout' => $checkout,
        ]);
    }

    /** membuatPesanan(): simpan Pesanan + Detail_Pesanan dalam satu transaksi */
    public function membuatPesanan(Request $request)
    {
        [$item, $kosong] = $this->itemCheckout();
        $checkout = session('checkout');

        if ($kosong || ! $checkout) {
            return redirect()->route('keranjang')->with('error', 'Data pesanan tidak lengkap. Silakan ulangi.');
        }

        if ($tanpaLogo = $this->itemTanpaLogo($item)) {
            return redirect()->route('keranjang')->with('error', 'Unggah logo untuk '.$tanpaLogo->produk->nama_produk.' terlebih dahulu.');
        }

        $klien = $request->user('klien');

        try {
            $pesanan = DB::transaction(function () use ($item, $checkout, $klien) {
            // Pilihan metode penyegelan / opsi cetak harus masih terdaftar (Admin bisa mengubah daftarnya kapan saja)
            $metodeAda = MetodePenyegelan::pluck('nama_metode')->all();
            $opsiAda = OpsiCetak::pluck('nama_opsi')->all();
            foreach ($item as $i) {
                if (! in_array($i->metode, $metodeAda, true) || ! in_array($i->opsi, $opsiAda, true)) {
                    throw new \DomainException('Pilihan metode penyegelan atau opsi cetak untuk '.$i->produk->nama_produk.' sudah tidak tersedia. Hapus item tersebut lalu pilih ulang.');
                }
            }

            // Stok produk jadi: dikunci lalu dicek ulang (agar dua klien tidak memesan stok yang sama), kemudian dikurangi.
            // Stok dihitung per produk (gabungan semua baris yang memakai produk yang sama).
            foreach ($item->groupBy(fn ($i) => $i->produk->id_produk)->sortKeys() as $baris) {
                $produk = Produk::whereKey($baris->first()->produk->id_produk)->lockForUpdate()->first();
                $jumlah = (int) $baris->sum('jumlah');
                if ($pesanStok = $this->pesanStok($produk, $jumlah)) {
                    throw new \DomainException($pesanStok);
                }
                $produk->decrement('stok', $jumlah);
            }

            $catatan = trim((string) ($checkout['catatan'] ?? ''));
            if ($checkout['nomor_telepon'] !== $klien->nomor_telepon) {
                $catatan = trim($catatan."\nNomor telepon penerima: ".$checkout['nomor_telepon']);
            }

            $pesanan = Pesanan::create([
                'id_klien' => $klien->id_klien,
                'tanggal_pesan' => now()->toDateString(),
                'alamat_pengiriman' => $checkout['alamat_pengiriman'],
                'catatan' => $catatan ?: null,
                'status_pesanan' => Pesanan::MENUNGGU_HARGA,
            ]);

            foreach ($item as $i) {
                DetailPesanan::create(DetailPesanan::snapshotProduk($i->produk) + [
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_produk' => $i->produk->id_produk,
                    'metode_penyegelan' => $i->metode,
                    'opsi_cetak' => $i->opsi,
                    'jumlah_order' => $i->jumlah,
                    'harga_satuan' => null, // diisi Admin saat penawaran harga
                    'file_logo' => $i->butuhLogo ? $i->logo : null,
                ]);
            }

            return $pesanan;
            });
        } catch (\DomainException $e) {
            return redirect()->route('keranjang')->with('error', $e->getMessage().' Sesuaikan jumlah pesanan lalu coba lagi.');
        }

        // Hanya produk yang dipesan yang dikeluarkan; produk yang tidak dicentang tetap di keranjang
        Keranjang::keluarkan($item->pluck('kunci')->all());

        // Surat Pemesanan (PDF, tanpa harga). Bila gagal dibuat, pesanan tetap tersimpan; surat dibuat ulang saat diunduh.
        try {
            DokumenPesanan::buatSurat($pesanan);
        } catch (\Throwable $e) {
            report($e);
        }

        // Email ke Klien + lampiran Surat Pemesanan (gagal kirim tidak menggagalkan pesanan)
        EmailKlien::pesananDibuat($pesanan);

        Notifikasi::kirimAdmin('pesanan_baru', 'Pesanan baru · '.$pesanan->nomor,
            'Pesanan baru '.$pesanan->nomor.' dari '.$klien->nama_perusahaan.', menunggu harga',
            route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan], false));

        session()->forget('checkout');

        return redirect()->route('pesanan.berhasil', $pesanan);
    }

    /**
     * hitungHarga(): subtotal satu baris pesanan = harga per pcs yang ditetapkan Admin x jumlah pcs.
     * Harga tidak disimpan pada produk; harga per pcs ditetapkan untuk setiap pesanan sesuai keputusan Owner.
     */
    public function hitungHarga(float $hargaSatuan, int $jumlah): float
    {
        return $hargaSatuan * $jumlah;
    }

    public function tampilPesananBerhasil(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);

        return view('klien.pesanan-berhasil', compact('pesanan'));
    }

    /* ======================= PESANAN SAYA ======================= */

    public function tampilDaftarPesanan(Request $request)
    {
        // Filter status (mis. hanya pesanan Selesai, atau yang Dibatalkan / Pembayaran Ditolak)
        $status = in_array($request->query('status'), Pesanan::DAFTAR_STATUS, true) ? $request->query('status') : null;
        $perlu = $request->boolean('perlu');
        $klien = $request->user('klien');

        $pesanan = $klien->pesanan()
            ->with('detail.produk')
            ->when($status, fn ($q) => $q->where('status_pesanan', $status))
            ->when($perlu, fn ($q) => $q->perluTindakanKlien())
            ->orderByDesc('id_pesanan')->paginate(10)->withQueryString();

        // Jumlah pesanan per status untuk tombol filter (status tanpa pesanan tidak ditampilkan)
        $jumlahStatus = $klien->pesanan()->selectRaw('status_pesanan, COUNT(*) AS jumlah')
            ->groupBy('status_pesanan')->pluck('jumlah', 'status_pesanan');

        $jumlahTindakan = $klien->pesanan()->perluTindakanKlien()->count();

        return view('klien.pesanan', compact('pesanan', 'status', 'jumlahStatus', 'perlu', 'jumlahTindakan'));
    }

    public function tampilDetailPesanan(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);
        $pesanan->load([
            'detail.produk',
            'pengiriman', 'pembayaran', 'komplain',
        ]);

        return view('klien.pesanan-detail', compact('pesanan'));
    }

    /** Klien mengunduh Surat Pemesanan miliknya (404 bila pesanan milik klien lain) */
    public function unduhSurat(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);

        return $this->kirimSurat($pesanan);
    }

    /** Klien mengunduh Faktur miliknya (404 bila bukan miliknya atau faktur belum terbit) */
    public function unduhFaktur(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);
        abort_unless($pesanan->fakturSiap(), 404);

        return $this->kirimFaktur($pesanan);
    }

    private function kirimSurat(Pesanan $pesanan)
    {
        $path = DokumenPesanan::pastikanSurat($pesanan);

        return Storage::disk('public')->download($path, 'Surat-Pemesanan-'.$pesanan->nomor.'.pdf');
    }

    private function kirimFaktur(Pesanan $pesanan)
    {
        $path = DokumenPesanan::pastikanFaktur($pesanan);

        return Storage::disk('public')->download($path, 'Faktur-'.$pesanan->nomor.'.pdf');
    }

    public function tampilKonfirmasiPenerimaan(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);
        $pesanan->load('detail.produk');

        if (! $pesanan->bisaDiselesaikan()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan ini belum sampai atau sudah diselesaikan.');
        }

        return view('klien.konfirmasi-penerimaan', compact('pesanan'));
    }

    /** klien menekan "Pesanan selesai" */
    public function menerimaPesanan(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);

        if (! $pesanan->bisaDiselesaikan()) {
            return redirect()->route('pesanan.show', $pesanan);
        }

        $pesanan->update(['status_pesanan' => Pesanan::SELESAI]);

        $pesanan->loadMissing('klien');
        Notifikasi::kirimAdmin('pesanan_selesai', 'Pesanan selesai · '.$pesanan->nomor,
            ($pesanan->klien->nama_perusahaan ?? 'Klien').' mengonfirmasi pesanan '.$pesanan->nomor.' sudah diterima dan selesai.',
            route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan], false));

        return redirect()->route('pesanan.show', $pesanan)
            ->with('success', 'Terima kasih! Pesanan '.$pesanan->nomor.' telah selesai.');
    }
    private function pastikanMilikKlien(Request $request, Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->id_klien === (int) $request->user('klien')->id_klien, 404);
    }

    /* ======================= ADMIN ======================= */

    /** mengelolaPesanan(): tampilDaftarPesanan() + tampilFormStatus() */
    public function mengelolaPesanan(Request $request)
    {
        $status = $request->query('status');
        $perlu = $request->boolean('perlu');

        $items = Pesanan::with(['klien', 'detail'])
            ->when($status, fn ($q) => $q->where('status_pesanan', $status))
            ->when($perlu, fn ($q) => $q->perluTindakanAdmin())
            ->orderByDesc('id_pesanan')->paginate(15)->withQueryString();

        // Jumlah pesanan yang menunggu tindakan Admin (= angka merah menu Pesanan)
        $jumlahTindakan = Pesanan::perluTindakanAdmin()->count();

        $kelola = $request->filled('kelola')
            ? Pesanan::with(['klien', 'detail.produk', 'pengiriman', 'komplain'])->find($request->query('kelola'))
            : null;

        return view('admin.pesanan.index', compact('items', 'kelola', 'status', 'perlu', 'jumlahTindakan'));
    }

    /** Admin mengunduh Surat Pemesanan pesanan mana pun */
    public function unduhSuratAdmin(Pesanan $pesanan)
    {
        return $this->kirimSurat($pesanan);
    }

    /** Admin mengunduh Faktur (tersedia setelah harga ditetapkan; dibuat ulang bila berkasnya hilang) */
    public function unduhFakturAdmin(Pesanan $pesanan)
    {
        abort_unless(filled($pesanan->nomor_faktur), 404);

        return $this->kirimFaktur($pesanan);
    }

    /**
     * Penawaran harga: Admin mengisi harga per pcs tiap baris pesanan sesuai keputusan Owner.
     * Setelah tersimpan: status -> Menunggu Pembayaran, nomor faktur dibuat, Faktur (PDF) dibuat, Klien diberi notifikasi.
     */
    public function tetapkanHarga(Request $request, Pesanan $pesanan)
    {
        $idDetail = $pesanan->detail()->pluck('id_detail')->all();

        $data = $request->validate([
            'harga_satuan' => ['required', 'array'],
            'harga_satuan.*' => ['required', 'numeric', 'min:1', 'max:9999999999'],
        ], [
            'harga_satuan.required' => 'Harga per pcs wajib diisi untuk setiap produk.',
            'harga_satuan.*.required' => 'Harga per pcs wajib diisi untuk setiap produk.',
            'harga_satuan.*.numeric' => 'Harga per pcs harus berupa angka.',
            'harga_satuan.*.min' => 'Harga per pcs minimal Rp 1.',
            'harga_satuan.*.max' => 'Harga per pcs terlalu besar.',
        ]);

        // Setiap baris pesanan harus punya harga
        if (array_diff($idDetail, array_keys($data['harga_satuan']))) {
            return back()->withInput()->withErrors(['harga_satuan' => 'Harga per pcs wajib diisi untuk setiap produk.']);
        }

        try {
            DB::transaction(function () use ($pesanan, $data) {
                $p = Pesanan::with('detail')->lockForUpdate()->find($pesanan->id_pesanan);
                if ($p->status_pesanan !== Pesanan::MENUNGGU_HARGA) {
                    throw new \DomainException('Harga hanya dapat ditetapkan untuk pesanan berstatus Menunggu Harga.');
                }

                foreach ($p->detail as $d) {
                    $d->update(['harga_satuan' => $data['harga_satuan'][$d->id_detail]]);
                }

                $p->update([
                    'tanggal_penawaran' => now(),
                    'nomor_faktur' => 'INV-'.$p->nomor,
                    'tanggal_faktur' => now(),
                    'status_pesanan' => Pesanan::MENUNGGU_PEMBAYARAN,
                    'catatan_verifikasi' => null,
                ]);
            });
        } catch (\DomainException $e) {
            return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])->with('error', $e->getMessage());
        }

        // Setelah transaksi: Faktur PDF. Bila gagal, harga tetap tersimpan dan faktur dibuat ulang saat diunduh Admin.
        $pesanan = Pesanan::with(['klien', 'detail'])->find($pesanan->id_pesanan);
        $fakturGagal = false;
        try {
            DokumenPesanan::buatFaktur($pesanan);
        } catch (\Throwable $e) {
            report($e);
            $fakturGagal = true;
        }

        Notifikasi::kirimKlien($pesanan->id_klien, 'penawaran_harga', 'Harga ditetapkan · '.$pesanan->nomor,
            'Harga pesanan '.$pesanan->nomor.' sudah ditetapkan. Silakan transfer sesuai faktur lalu unggah bukti transfer.',
            route('pesanan.show', $pesanan, false));

        // Email ke Klien + lampiran Faktur
        EmailKlien::fakturTerbit($pesanan);

        $pesan = 'Harga pesanan '.$pesanan->nomor.' disimpan. Status menjadi Menunggu Pembayaran dan Klien sudah diberi notifikasi.';

        return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])
            ->with($fakturGagal ? 'error' : 'success', $fakturGagal
                ? $pesan.' Namun faktur PDF gagal dibuat; klik "Unduh Faktur" untuk membuatnya ulang (lihat storage/logs/laravel.log).'
                : $pesan.' Faktur '.$pesanan->nomor_faktur.' sudah dibuat.');
    }

    /* ======================= x ======================= */

    /** Form pembatalan: Klien wajib mengisi alasan */
    public function tampilFormBatal(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);
        $pesanan->load('detail.produk');

        if (! $pesanan->bisaDibatalkan()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', $pesanan->alasanTidakBisaBatal() ?? 'Pesanan ini tidak dapat dibatalkan.');
        }

        return view('klien.batal-pesanan', compact('pesanan'));
    }

    /**
     * batalkanPesanan(): Klien membatalkan pesanan beserta alasannya.
     * Stok dikembalikan. Bila pesanan sudah dibayar, dibuat kewajiban pengembalian dana
     * yang harus diselesaikan Admin paling lambat 1x24 jam.
     */
    public function batalkanPesanan(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);

        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Jelaskan alasan pembatalan minimal 10 karakter.',
            'alasan_pembatalan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ], ['alasan_pembatalan' => 'Alasan pembatalan']);

        $perluRefund = false;
        try {
            DB::transaction(function () use ($pesanan, $data, &$perluRefund) {
                $p = Pesanan::with('detail')->lockForUpdate()->find($pesanan->id_pesanan);
                if (! $p->bisaDibatalkan()) {
                    throw new \DomainException($p->alasanTidakBisaBatal() ?? 'Pesanan ini tidak dapat dibatalkan.');
                }

                $perluRefund = $p->sudahDibayar();
                $p->kembalikanStok();
                $p->update([
                    'status_pesanan' => Pesanan::DIBATALKAN,
                    'alasan_pembatalan' => trim($data['alasan_pembatalan']),
                    'tanggal_pembatalan' => now(),
                    'status_refund' => $perluRefund ? Pesanan::REFUND_MENUNGGU : null,
                    'batas_refund' => $perluRefund ? now()->addHours(24) : null,
                ]);
            });
        } catch (\DomainException $e) {
            return redirect()->route('pesanan.show', $pesanan)->with('error', $e->getMessage());
        }

        $pesanan = Pesanan::with(['klien', 'detail'])->find($pesanan->id_pesanan);
        $tautan = route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan], false);

        if ($perluRefund) {
            Notifikasi::kirimAdmin('pembatalan_pesanan', 'Pembatalan + refund · '.$pesanan->nomor,
                $pesanan->klien->nama_perusahaan.' membatalkan pesanan '.$pesanan->nomor.' yang sudah dibayar. Kembalikan dana paling lambat '
                .$pesanan->batas_refund->translatedFormat('d M Y H.i').'.', $tautan);

            return redirect()->route('pesanan.show', $pesanan)->with('success',
                'Pesanan '.$pesanan->nomor.' dibatalkan. Dana akan dikembalikan paling lambat 1x24 jam (sebelum '
                .$pesanan->batas_refund->translatedFormat('d F Y H.i').').');
        }

        Notifikasi::kirimAdmin('pembatalan_pesanan', 'Pesanan dibatalkan · '.$pesanan->nomor,
            $pesanan->klien->nama_perusahaan.' membatalkan pesanan '.$pesanan->nomor.' (belum ada pembayaran).', $tautan);

        return redirect()->route('pesanan.show', $pesanan)->with('success', 'Pesanan '.$pesanan->nomor.' berhasil dibatalkan.');
    }

    /* ======================= PENGEMBALIAN DANA (ADMIN) ======================= */

    /** Admin menandai dana sudah dikembalikan ke Klien (wajib isi keterangan, bukti transfer opsional) */
    public function kembalikanDana(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate([
            'keterangan_refund' => ['required', 'string', 'max:255'],
            'bukti_refund' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'keterangan_refund.required' => 'Keterangan pengembalian dana wajib diisi (mis. nomor referensi transfer).',
            'bukti_refund.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_refund.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        $path = $request->hasFile('bukti_refund') ? $request->file('bukti_refund')->store('bukti-refund', 'public') : null;

        try {
            DB::transaction(function () use ($pesanan, $data, $path) {
                $p = Pesanan::lockForUpdate()->find($pesanan->id_pesanan);
                if (! $p->refundMenunggu()) {
                    throw new \DomainException('Pesanan ini tidak sedang menunggu pengembalian dana.');
                }
                $p->update([
                    'status_refund' => Pesanan::REFUND_SELESAI,
                    'tanggal_refund' => now(),
                    'keterangan_refund' => $data['keterangan_refund'],
                    'bukti_refund' => $path,
                ]);
            });
        } catch (\DomainException $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])->with('error', $e->getMessage());
        }

        Notifikasi::kirimKlien($pesanan->id_klien, 'refund_selesai', 'Dana dikembalikan · '.$pesanan->nomor,
            'Dana pesanan '.$pesanan->nomor.' yang dibatalkan sudah dikembalikan. Silakan cek rekening Anda.',
            route('pesanan.show', $pesanan, false));

        EmailKlien::danaDikembalikan($pesanan->fresh());

        return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])
            ->with('success', 'Pengembalian dana pesanan '.$pesanan->nomor.' dicatat dan Klien sudah diberi notifikasi.');
    }
}
