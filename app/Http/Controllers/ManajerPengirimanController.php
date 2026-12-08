<?php

namespace App\Http\Controllers;

use App\Models\Komplain;
use App\Models\Notifikasi;
use App\Models\Pengiriman;
use App\Models\PengirimanUlang;
use App\Models\Pesanan;
use App\Services\EmailKlien;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ManajerPengiriman (class diagram): +mengelolaPengiriman()
 * Pengiriman (class diagram): +simpanPengiriman()
 * Halaman admin: MenuKelolaPengiriman (tampilFormPengiriman, tampilDaftarPengiriman)
 */
class ManajerPengirimanController extends Controller
{
    /**
     * Satu tabel untuk semua pengiriman: pesanan awal + kirim ulang barang dari komplain (kolom "Jenis").
     * "Tandai sudah sampai" ada di kolom Tanggal sampai pada baris yang masih Dikirim.
     */
    public function mengelolaPengiriman(Request $request)
    {
        // Pesanan siap dikirim = pembayaran sudah diterima (Diproses) & belum punya data pengiriman
        $siapKirim = Pesanan::with('klien')
            ->where('status_pesanan', Pesanan::DIPROSES)
            ->whereDoesntHave('pengiriman')
            ->orderBy('id_pesanan')->get();

        // Barang pengganti dari komplain yang belum dikirim
        $siapKirimUlang = PengirimanUlang::with(['pesanan.klien', 'komplain'])
            ->whereNull('tanggal_kirim')->orderBy('id_pengiriman_ulang')->get();

        // Satu baris per pesanan: pengiriman awal digabung dengan hasil komplainnya (kirim ulang
        // atau pengembalian dana), supaya satu pesanan tidak muncul dua kali.
        $ulangPerPesanan = PengirimanUlang::with('komplain')->get()->keyBy('id_pesanan');
        $refundPerPesanan = Komplain::where('solusi', Komplain::SOLUSI_REFUND)
            ->whereNotNull('nominal_refund')->get()->keyBy('id_pesanan');

        $baris = Pengiriman::with('pesanan.klien')->get()->map(fn ($k) => (object) [
            'data' => $k,
            'ulang' => $ulangPerPesanan->get($k->id_pesanan),
            'refund' => $refundPerPesanan->get($k->id_pesanan),
        ])->sortByDesc(fn ($b) => $b->data->id_pesanan)->values();

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $items = new LengthAwarePaginator($baris->forPage($halaman, 15)->values(), $baris->count(), 15, $halaman,
            ['path' => $request->url(), 'query' => $request->except('page')]);

        $edit = $request->filled('edit') ? Pengiriman::with('pesanan.klien')->find($request->query('edit')) : null;
        $editUlang = ! $edit && $request->filled('edit_ulang')
            ? PengirimanUlang::with(['pesanan.klien', 'komplain'])->whereNotNull('tanggal_kirim')->find($request->query('edit_ulang')) : null;

        return view('admin.pengiriman.index', [
            'siapKirim' => $siapKirim,
            'siapKirimUlang' => $siapKirimUlang,
            'items' => $items,
            'edit' => $edit,
            'editUlang' => $editUlang,
            'pilih' => $request->query('kirim', $request->filled('pesanan') ? 'p-'.$request->query('pesanan') : null),
        ]);
    }

    /** simpanPengiriman(): pesanan awal -> status Dikirim; kirim ulang -> tanggal kirim barang pengganti */
    public function simpanPengiriman(Request $request)
    {
        $data = $request->validate([
            'kiriman' => ['required', 'regex:/^[pu]-\d+$/'],
            'tanggal_kirim' => 'required|date',
        ], ['kiriman.regex' => 'Pilih pesanan yang akan dikirim.'], ['kiriman' => 'Pesanan', 'tanggal_kirim' => 'Tanggal kirim']);

        [$jenis, $id] = explode('-', $data['kiriman']);
        $tanggal = Carbon::parse($data['tanggal_kirim']);

        if ($jenis === 'u') {
            $ulang = PengirimanUlang::with(['pesanan', 'komplain'])->whereNull('tanggal_kirim')->find($id);
            if (! $ulang) {
                return back()->withInput()->withErrors(['kiriman' => 'Kirim ulang ini sudah dikirim atau tidak ditemukan.']);
            }
            $ulang->update(['tanggal_kirim' => $tanggal]);

            Notifikasi::kirimKlien($ulang->pesanan->id_klien, 'pesanan_dikirim', 'Barang pengganti '.$ulang->pesanan->nomor.' sedang dikirim',
                'Barang kirim ulang untuk komplain '.$ulang->komplain->nomor.' sedang diantar kurir internal Segel Prima. Tanggal kirim: '.$tanggal->translatedFormat('d F Y').'.',
                route('komplain.index', ['lihat' => $ulang->id_komplain], false));
            EmailKlien::komplainDibalas($ulang->komplain, 'Barang pengganti komplain '.$ulang->komplain->nomor.' sedang dikirim',
                'Barang pengganti untuk pesanan '.$ulang->pesanan->nomor.' sedang diantar kurir internal Segel Prima (tanggal kirim '.$tanggal->translatedFormat('d F Y').'). Barang yang dikirim ulang:',
                (string) $ulang->catatan);

            return redirect()->route('admin.pengiriman.index')->with('success', 'Kirim ulang '.$ulang->komplain->nomor.' dicatat sebagai Dikirim.');
        }

        $pesanan = Pesanan::where('status_pesanan', Pesanan::DIPROSES)->whereDoesntHave('pengiriman')->find($id);
        if (! $pesanan) {
            return back()->withInput()->withErrors(['kiriman' => 'Pesanan harus berstatus Diproses (pembayaran sudah diterima) dan belum punya data pengiriman.']);
        }

        DB::transaction(function () use ($pesanan, $tanggal) {
            Pengiriman::create(['id_pesanan' => $pesanan->id_pesanan, 'tanggal_kirim' => $tanggal, 'ekspedisi' => Pengiriman::KURIR]);
            $pesanan->update(['status_pesanan' => Pesanan::DIKIRIM]);
        });

        Notifikasi::kirimKlien($pesanan->id_klien, 'pesanan_dikirim', 'Pesanan '.$pesanan->nomor.' sedang dikirim',
            'Kurir internal Segel Prima sedang mengantar pesanan Anda. Tanggal kirim: '.$tanggal->translatedFormat('d F Y').'.',
            route('pesanan.show', $pesanan, false));

        EmailKlien::pesananDikirim($pesanan->fresh());

        return redirect()->route('admin.pengiriman.index')->with('success', 'Data pengiriman disimpan. Status pesanan menjadi Dikirim.');
    }

    public function ubahPengiriman(Request $request, Pengiriman $pengiriman)
    {
    $data = $request->validate([
        'tanggal_kirim' => 'required|date',
    ], [], ['tanggal_kirim' => 'Tanggal kirim']);

    $pengiriman->update($data);

    return redirect()->route('admin.pengiriman.index')->with('success', 'Data pengiriman diperbarui.');
    }
        
    public function tandaiTiba(Pengiriman $pengiriman)
    {
        abort_unless($pengiriman->pesanan->status_pesanan === Pesanan::DIKIRIM, 404);

        DB::transaction(function () use ($pengiriman) {
            $pengiriman->update(['tanggal_terima' => now()]);
            $pengiriman->pesanan->update(['status_pesanan' => Pesanan::DITERIMA]);
        });

        $pesanan = $pengiriman->pesanan;
            Notifikasi::kirimKlien($pesanan->id_klien, 'pesanan_sampai', 'Pesanan '.$pesanan->nomor.' sudah sampai',
            'Silakan periksa barang Anda. Bila sudah sesuai, tekan "Pesanan selesai". Ada masalah? Ajukan komplain.',
            route('pesanan.show', $pesanan, false));

        EmailKlien::pesananSampai($pesanan->fresh());

        return redirect()->route('admin.pengiriman.index')
            ->with('success', 'Pesanan '.$pengiriman->pesanan->nomor.' ditandai sudah sampai. Menunggu klien menyelesaikan pesanan.');
    }

    public function ubahPengirimanUlang(Request $request, PengirimanUlang $pengirimanUlang)
    {
        abort_unless($pengirimanUlang->tanggal_kirim, 404);
        $data = $request->validate(['tanggal_kirim' => 'required|date'], [], ['tanggal_kirim' => 'Tanggal kirim']);
        $pengirimanUlang->update($data);

        return redirect()->route('admin.pengiriman.index')->with('success', 'Data kirim ulang diperbarui.');
    }

    /** Barang kirim ulang sudah sampai -> Admin dapat menandai komplainnya Selesai */
    public function tandaiTibaUlang(PengirimanUlang $pengirimanUlang)
    {
        abort_unless($pengirimanUlang->tanggal_kirim && ! $pengirimanUlang->tanggal_terima, 404);

        $pengirimanUlang->update(['tanggal_terima' => now()]);
        $pengirimanUlang->load(['pesanan', 'komplain']);

        Notifikasi::kirimKlien($pengirimanUlang->pesanan->id_klien, 'pesanan_sampai', 'Barang pengganti '.$pengirimanUlang->pesanan->nomor.' sudah sampai',
            'Barang kirim ulang untuk komplain '.$pengirimanUlang->komplain->nomor.' sudah sampai. Silakan periksa barang Anda.',
            route('komplain.index', ['lihat' => $pengirimanUlang->id_komplain], false));

        return redirect()->route('admin.pengiriman.index')->with('success',
            'Kirim ulang '.$pengirimanUlang->komplain->nomor.' ditandai sudah sampai. Selesaikan komplainnya di menu Komplain.');
    }
}
