<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pengiriman;
use App\Models\Pesanan;
use App\Services\EmailKlien;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * ManajerPengiriman (class diagram): +mengelolaPengiriman()
 * Pengiriman (class diagram): +simpanPengiriman()
 * Halaman admin: MenuKelolaPengiriman (tampilFormPengiriman, tampilDaftarPengiriman)
 */
class ManajerPengirimanController extends Controller
{
    public function mengelolaPengiriman(Request $request)
    {
        // Pesanan siap dikirim = pembayaran sudah diterima (Diproses) & belum punya data pengiriman
        $siapKirim = Pesanan::with('klien')
            ->where('status_pesanan', Pesanan::DIPROSES)
            ->whereDoesntHave('pengiriman')
            ->orderBy('id_pesanan')->get();

        $items = Pengiriman::with('pesanan.klien')->orderByDesc('tanggal_kirim')->paginate(15);
        $edit = $request->filled('edit') ? Pengiriman::with('pesanan.klien')->find($request->query('edit')) : null;

        return view('admin.pengiriman.index', [
            'siapKirim' => $siapKirim,
            'items' => $items,
            'edit' => $edit,
            'pilihPesanan' => $request->query('pesanan'),
        ]);
    }

    /** simpanPengiriman(): pesanan berubah status menjadi Dikirim */
    public function simpanPengiriman(Request $request)
    {
        $data = $request->validate([
        'id_pesanan' => [
        'required', 'exists:pesanan,id_pesanan', 'unique:pengiriman,id_pesanan',
        Rule::exists('pesanan', 'id_pesanan')->where('status_pesanan', Pesanan::DIPROSES),
        ],
        'tanggal_kirim' => 'required|date',
        ], [
        'id_pesanan.unique' => 'Pesanan ini sudah memiliki data pengiriman.',
        'id_pesanan.exists' => 'Pesanan harus berstatus Diproses (pembayaran sudah diterima).',
        ], ['id_pesanan' => 'Pesanan', 'tanggal_kirim' => 'Tanggal kirim']);

        DB::transaction(function () use ($data) {
            Pengiriman::create($data + ['ekspedisi' => Pengiriman::KURIR]);
            Pesanan::whereKey($data['id_pesanan'])->update(['status_pesanan' => Pesanan::DIKIRIM]);
        });
        
        $pesanan = Pesanan::find($data['id_pesanan']);
            Notifikasi::kirimKlien($pesanan->id_klien, 'pesanan_dikirim', 'Pesanan '.$pesanan->nomor.' sedang dikirim',
            'Kurir internal ELID sedang mengantar pesanan Anda. Tanggal kirim: '.Carbon::parse($data['tanggal_kirim'])->translatedFormat('d F Y').'.',
            route('pesanan.show', $pesanan, false));

        EmailKlien::pesananDikirim($pesanan);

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
}
