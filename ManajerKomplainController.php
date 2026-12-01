<?php

namespace App\Http\Controllers;

use App\Models\Komplain;
use App\Models\Notifikasi;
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
        $komplain = Komplain::with('pesanan')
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

    /** mengelolaKomplain(): tampilDaftarKomplain() + tampilFormTinjau() */
    public function mengelolaKomplain(Request $request)
    {
        $items = Komplain::with(['pesanan.klien', 'admin'])
            ->orderByRaw("CASE WHEN status_komplain IN ('Diajukan','Diproses') THEN 0 ELSE 1 END")
            ->orderByDesc('id_komplain')->paginate(15);

        $tinjau = $request->filled('tinjau')
            ? Komplain::with(['pesanan.klien', 'pesanan.detail.produk', 'admin'])->find($request->query('tinjau'))
            : null;

        return view('admin.komplain.index', [
            'items' => $items,
            'tinjau' => $tinjau,
            'daftarStatus' => Komplain::STATUS_TANGGAPAN,
        ]);
    }

    /** tanggapiKomplain() */
    public function tanggapiKomplain(Request $request, Komplain $komplain)
    {
        $data = $request->validate([
            'tanggapan_admin' => 'required|string|max:2000',
            'status_komplain' => ['required', Rule::in(Komplain::STATUS_TANGGAPAN)],
        ], [], ['tanggapan_admin' => 'Tanggapan admin', 'status_komplain' => 'Status komplain']);

        $data['id_admin'] = auth('admin')->id();
        $komplain->update($data);

        $komplain->load('pesanan');
        Notifikasi::kirimKlien($komplain->pesanan->id_klien, 'komplain_dibalas', 'Komplain '.$komplain->nomor.' sudah dibalas',
            'Pesanan '.$komplain->pesanan->nomor.' · Status: '.$komplain->status_komplain.'. Buka untuk membaca tanggapan dari admin.',
            route('komplain.index', ['lihat' => $komplain->id_komplain], false));

        EmailKlien::komplainDibalas($komplain);

        return redirect()->route('admin.komplain.index', ['tinjau' => $komplain->id_komplain])
            ->with('success', 'Tanggapan untuk '.$komplain->nomor.' disimpan.');
    }
}
