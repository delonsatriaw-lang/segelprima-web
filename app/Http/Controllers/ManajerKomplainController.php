<?php

namespace App\Http\Controllers;

use App\Models\Komplain;
use App\Models\Notifikasi;
use App\Models\Pengiriman;
use App\Models\PengirimanUlang;
use App\Models\Pesanan;
use App\Services\EmailKlien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * ManajerKomplain (class diagram): +mengajukanKomplain() +mengelolaKomplain()
 * Komplain (class diagram): +ajukanKomplain() +tanggapiKomplain()
 * Halaman klien: MenuKomplain  |  Halaman admin: MenuKelolaKomplain
 */
class ManajerKomplainController extends Controller
{
    /* ======================= KLIEN ======================= */

    public function tampilStatusKomplain(Request $request)
    {
        $klien = $request->user('klien');
        $komplain = Komplain::with(['pesanan', 'pengirimanUlang'])
            ->whereHas('pesanan', fn ($q) => $q->where('id_klien', $klien->id_klien))
            ->orderByDesc('id_komplain')->get();

        // Komplain yang tanggapannya ditampilkan di panel kanan
        $dipilih = $request->filled('lihat')
            ? $komplain->firstWhere('id_komplain', (int) $request->query('lihat'))
            : $komplain->first(fn ($k) => $k->tanggapan_admin) ?? $komplain->first();

        // Tombol "Ajukan komplain" hanya tampil bila masih ada pesanan yang belum pernah dikomplain
        $bisaKomplain = $this->pesananBisaDikomplain($request)->isNotEmpty();

        return view('klien.komplain', compact('komplain', 'dipilih', 'bisaKomplain'));
    }

    public function tampilFormKomplain(Request $request)
    {
        $pesanan = $this->pesananBisaDikomplain($request);

        // Pesanan yang dituju sudah pernah dikomplain -> tidak bisa komplain lagi
        if ($request->filled('pesanan') && ! $pesanan->contains('id_pesanan', (int) $request->query('pesanan'))) {
            $dituju = $request->user('klien')->pesanan()->with('komplain')->find((int) $request->query('pesanan'));
            if ($dituju && $dituju->komplain->isNotEmpty()) {
                return redirect()->route('komplain.index', ['lihat' => $dituju->komplain->first()->id_komplain])
                    ->with('error', 'Pesanan '.$dituju->nomor.' sudah pernah diajukan komplain. Satu pesanan hanya dapat dikomplain satu kali.');
            }
        }

        if ($pesanan->isEmpty()) {
            return redirect()->route('komplain.index')
                ->with('error', 'Belum ada pesanan yang dapat diajukan komplain. Pesanan yang sudah pernah dikomplain tidak dapat dikomplain lagi.');
        }

        return view('klien.komplain-form', [
            'pesanan' => $pesanan,
            'alasan' => Komplain::ALASAN,
            'pilihPesanan' => $request->query('pesanan'),
            'pilihAlasan' => $request->query('alasan'),
        ]);
    }

    /** mengajukanKomplain() */
    public function mengajukanKomplain(Request $request)
    {
        $idBoleh = $this->pesananBisaDikomplain($request)->pluck('id_pesanan')->all();

        $data = $request->validate([
            'id_pesanan' => ['required', Rule::in($idBoleh)],
            'alasan_komplain' => ['required', Rule::in(Komplain::ALASAN)],
            'deskripsi' => 'required|string|max:2000',
            'bukti_pendukung' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'id_pesanan.in' => 'Pesanan ini tidak dapat dikomplain. Satu pesanan hanya dapat diajukan komplain satu kali.',
        ], [
            'id_pesanan' => 'Pesanan',
            'alasan_komplain' => 'Alasan komplain',
            'bukti_pendukung' => 'Bukti pendukung',
        ]);

        if ($request->hasFile('bukti_pendukung')) {
            $data['bukti_pendukung'] = $request->file('bukti_pendukung')->store('komplain', 'public');
        }

        $data['tanggal_komplain'] = now();
        $data['status_komplain'] = Komplain::DIAJUKAN;

        // Cek ulang di dalam transaksi + kunci baris pesanan, supaya klik "Kirim" berkali-kali tidak membuat komplain ganda
        $komplain = DB::transaction(function () use ($data) {
            Pesanan::whereKey($data['id_pesanan'])->lockForUpdate()->first();
            if (Komplain::where('id_pesanan', $data['id_pesanan'])->exists()) {
                return null;
            }

            return Komplain::create($data);
        });

        if (! $komplain) {
            if (! empty($data['bukti_pendukung'])) {
                Storage::disk('public')->delete($data['bukti_pendukung']);
            }

            return redirect()->route('komplain.index')
                ->with('error', 'Pesanan ini sudah pernah diajukan komplain. Satu pesanan hanya dapat dikomplain satu kali.');
        }

        $komplain->load('pesanan.klien');
        Notifikasi::kirimAdmin('komplain_baru', 'Komplain baru · '.$komplain->nomor,
            ($komplain->pesanan->klien->nama_perusahaan ?? 'Klien').' mengajukan komplain "'.$komplain->alasan_komplain
            .'" untuk pesanan '.$komplain->pesanan->nomor.'.',
            route('admin.komplain.index', ['tinjau' => $komplain->id_komplain], false));

        EmailKlien::komplainDiajukan($komplain);

        return redirect()->route('komplain.berhasil', $komplain);
    }

    public function tampilKonfirmasiKomplain(Request $request, Komplain $komplain)
    {
        abort_unless((int) $komplain->pesanan->id_klien === (int) $request->user('klien')->id_klien, 404);

        return view('klien.komplain-berhasil', compact('komplain'));
    }

    private function pesananBisaDikomplain(Request $request)
    {
        return $request->user('klien')->pesanan()
            ->with(['pembayaran', 'detail.produk', 'komplain'])
            ->where('status_pesanan', '!=', Pesanan::DIBATALKAN)
            ->orderByDesc('id_pesanan')->get()
            ->filter(fn (Pesanan $p) => $p->bisaDikomplain())->values();
    }

    /* ======================= ADMIN ======================= */

    /**
     * mengelolaKomplain(): tampilDaftarKomplain() + tampilFormTinjau()
     * Alur tombol (tanpa dropdown):
     *  Diajukan -> [Proses] / [Tolak] (+ keterangan). Ditolak = selesai, terkunci.
     *  Diproses -> [Refund dana] (nominal + bukti -> Selesai) / [Kirim ulang barang] (-> menu Pengiriman) / [Selesai] (+ keterangan).
     *  Selesai & Ditolak -> hanya dapat dilihat, tidak dapat diubah.
     */
    public function mengelolaKomplain(Request $request)
    {
        $perlu = $request->boolean('perlu');
        $items = Komplain::with(['pesanan.klien', 'admin', 'pengirimanUlang'])
            ->when($perlu, fn ($q) => $q->where('status_komplain', Komplain::DIAJUKAN))
            ->orderByRaw("CASE WHEN status_komplain IN ('Diajukan','Diproses') THEN 0 ELSE 1 END")
            ->orderByDesc('id_komplain')->paginate(15);

        $tinjau = $request->filled('tinjau')
            ? Komplain::with(['pesanan.klien', 'pesanan.detail.produk', 'admin', 'pengirimanUlang'])->find($request->query('tinjau'))
            : null;

        // Tombol yang sedang dibuka (form keterangan muncul setelah tombol ditekan)
        $aksi = in_array($request->query('aksi'), ['proses', 'tolak', 'refund', 'kirim-ulang', 'selesai'], true)
            ? $request->query('aksi') : null;

        $jumlahTindakan = Komplain::where('status_komplain', Komplain::DIAJUKAN)->count();

        return view('admin.komplain.index', compact('items', 'tinjau', 'aksi', 'perlu', 'jumlahTindakan'));
    }

    /** tanggapiKomplain(): tombol Proses / Tolak untuk komplain yang baru diajukan */
    public function tanggapiKomplain(Request $request, Komplain $komplain)
    {
        if ($komplain->status_komplain !== Komplain::DIAJUKAN) {
            return $this->kembali($komplain, 'error', 'Komplain '.$komplain->nomor.' sudah ditanggapi sebelumnya.');
        }

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['proses', 'tolak'])],
            'tanggapan_admin' => 'required|string|max:2000',
        ], [
            'tanggapan_admin.required' => 'Keterangan wajib diisi.',
        ], ['tanggapan_admin' => 'Keterangan']);

        $tolak = $data['keputusan'] === 'tolak';
        $komplain->update([
            'tanggapan_admin' => $data['tanggapan_admin'],
            'status_komplain' => $tolak ? Komplain::DITOLAK : Komplain::DIPROSES,
            'tanggal_selesai' => $tolak ? now() : null,
            'id_admin' => auth('admin')->id(),
        ]);

        $this->kabariKlien($komplain,
            $tolak ? 'Komplain '.$komplain->nomor.' ditolak' : 'Komplain '.$komplain->nomor.' sedang diproses',
            $tolak ? 'Mohon maaf, komplain Anda untuk pesanan '.$komplain->pesanan->nomor.' tidak dapat kami terima. Keterangan dari admin:'
                   : 'Komplain Anda untuk pesanan '.$komplain->pesanan->nomor.' sedang kami proses. Keterangan dari admin:',
            $data['tanggapan_admin']);

        return $this->kembali($komplain, 'success', $tolak
            ? 'Komplain '.$komplain->nomor.' ditolak. Komplain ini sudah selesai dan tidak dapat diubah.'
            : 'Komplain '.$komplain->nomor.' diproses. Pilih penyelesaiannya: refund dana, kirim ulang barang, atau selesai.');
    }

    /** Penyelesaian: pengembalian dana. Admin mengunggah bukti transfer refund -> komplain Selesai */
    public function refundKomplain(Request $request, Komplain $komplain)
    {
        if ($komplain->status_komplain !== Komplain::DIPROSES || $komplain->solusi) {
            return $this->kembali($komplain, 'error', 'Refund hanya dapat dicatat untuk komplain yang sedang diproses dan belum punya penyelesaian.');
        }

        $total = (float) $komplain->pesanan->total;
        $request->merge(['nominal_refund' => preg_replace('/\D/', '', (string) $request->input('nominal_refund'))]);
        $data = $request->validate([
            'nominal_refund' => array_merge(['required', 'integer', 'min:1'], $total > 0 ? ['max:'.(int) round($total)] : []),
            'bukti_refund' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'keterangan_selesai' => 'required|string|max:2000',
        ], [
            'nominal_refund.max' => 'Nominal refund tidak boleh melebihi total pesanan (Rp '.number_format($total, 0, ',', '.').').',
            'bukti_refund.required' => 'Unggah bukti transfer pengembalian dana.',
            'bukti_refund.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_refund.max' => 'Ukuran bukti maksimal 2 MB.',
            'keterangan_selesai.required' => 'Keterangan wajib diisi.',
        ], ['nominal_refund' => 'Nominal refund', 'keterangan_selesai' => 'Keterangan']);

        $komplain->update([
            'solusi' => Komplain::SOLUSI_REFUND,
            'nominal_refund' => $data['nominal_refund'],
            'bukti_refund' => $request->file('bukti_refund')->store('bukti-refund', 'public'),
            'keterangan_selesai' => $data['keterangan_selesai'],
            'status_komplain' => Komplain::SELESAI,
            'tanggal_selesai' => now(),
            'id_admin' => auth('admin')->id(),
        ]);

        $this->kabariKlien($komplain, 'Dana komplain '.$komplain->nomor.' sudah dikembalikan',
            'Kami sudah mengembalikan dana sebesar Rp '.number_format((float) $komplain->nominal_refund, 0, ',', '.')
            .' untuk komplain pesanan '.$komplain->pesanan->nomor.'. Bukti transfer dapat dilihat di halaman Komplain. Keterangan dari admin:',
            $data['keterangan_selesai']);

        return $this->kembali($komplain, 'success', 'Refund '.$komplain->nomor.' dicatat. Komplain selesai.');
    }

    /** Penyelesaian: kirim ulang barang. Hasil pengecekan dicatat, lalu barang muncul di menu Pengiriman sebagai "Kirim ulang". */
    public function kirimUlangKomplain(Request $request, Komplain $komplain)
    {
        if ($komplain->status_komplain !== Komplain::DIPROSES || $komplain->solusi) {
            return $this->kembali($komplain, 'error', 'Kirim ulang hanya dapat dibuat untuk komplain yang sedang diproses dan belum punya penyelesaian.');
        }

        $data = $request->validate([
            'catatan' => 'required|string|max:2000',
        ], ['catatan.required' => 'Tulis hasil pengecekan / barang yang akan dikirim ulang.'], ['catatan' => 'Hasil pengecekan']);

        DB::transaction(function () use ($komplain, $data) {
            PengirimanUlang::create([
                'id_komplain' => $komplain->id_komplain,
                'id_pesanan' => $komplain->id_pesanan,
                'ekspedisi' => Pengiriman::KURIR,
                'catatan' => $data['catatan'],
                'tanggal_dibuat' => now(),
            ]);
            $komplain->update(['solusi' => Komplain::SOLUSI_KIRIM_ULANG, 'id_admin' => auth('admin')->id()]);
        });

        $this->kabariKlien($komplain, 'Barang komplain '.$komplain->nomor.' akan dikirim ulang',
            'Barang pengganti untuk pesanan '.$komplain->pesanan->nomor.' sudah kami periksa dan akan dikirim ulang. Hasil pengecekan:',
            $data['catatan']);

        return redirect()->route('admin.pengiriman.index')
            ->with('success', 'Kirim ulang untuk '.$komplain->nomor.' dibuat. Isi tanggal kirimnya di tabel pengiriman di bawah (jenis "Kirim ulang").');
    }

    /** Tombol Selesai untuk komplain yang diproses (kirim ulang: setelah barang sampai) */
    public function selesaikanKomplain(Request $request, Komplain $komplain)
    {
        $komplain->loadMissing('pengirimanUlang');
        if (! $komplain->bisaDiselesaikan()) {
            return $this->kembali($komplain, 'error', $komplain->solusi === Komplain::SOLUSI_KIRIM_ULANG && $komplain->status_komplain === Komplain::DIPROSES
                ? 'Barang kirim ulang belum sampai di klien. Tandai sudah sampai di menu Pengiriman terlebih dahulu.'
                : 'Komplain ini tidak dapat diselesaikan.');
        }

        $data = $request->validate([
            'keterangan_selesai' => 'required|string|max:2000',
        ], ['keterangan_selesai.required' => 'Keterangan wajib diisi.'], ['keterangan_selesai' => 'Keterangan']);

        $komplain->update([
            'solusi' => $komplain->solusi ?? Komplain::SOLUSI_TANPA,
            'keterangan_selesai' => $data['keterangan_selesai'],
            'status_komplain' => Komplain::SELESAI,
            'tanggal_selesai' => now(),
            'id_admin' => auth('admin')->id(),
        ]);

        $this->kabariKlien($komplain, 'Komplain '.$komplain->nomor.' selesai',
            'Komplain Anda untuk pesanan '.$komplain->pesanan->nomor.' sudah selesai ditangani. Keterangan dari admin:',
            $data['keterangan_selesai']);

        return $this->kembali($komplain, 'success', 'Komplain '.$komplain->nomor.' selesai.');
    }

    private function kabariKlien(Komplain $komplain, string $judul, string $paragraf, string $keterangan): void
    {
        $komplain->load('pesanan');
        Notifikasi::kirimKlien($komplain->pesanan->id_klien, 'komplain_dibalas', $judul,
            'Pesanan '.$komplain->pesanan->nomor.' · Status: '.$komplain->status_komplain.'. Buka untuk membaca keterangan dari admin.',
            route('komplain.index', ['lihat' => $komplain->id_komplain], false));

        EmailKlien::komplainDibalas($komplain, $judul, $paragraf, $keterangan);
    }

    private function kembali(Komplain $komplain, string $jenis, string $pesan)
    {
        return redirect()->to(route('admin.komplain.index', ['tinjau' => $komplain->id_komplain]).'#tinjau')->with($jenis, $pesan);
    }
}
