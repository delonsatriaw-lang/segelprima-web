<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Services\EmailKlien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * ManajerPembayaran (class diagram): +melakukanPembayaran() +validasiBukti() +mengelolaPembayaran()
 * Halaman klien: MenuPembayaran  |  Verifikasi admin: di halaman Kelola Pesanan
 *
 * Pembayaran lewat transfer bank sesuai faktur (tanpa payment gateway):
 *  1. Klien transfer ke rekening PT Segel Prima lalu mengunggah bukti transfer
 *     (pesanan: Menunggu Pembayaran -> Menunggu Verifikasi Pembayaran).
 *  2. Admin memeriksa bukti: menyetujui (-> Diproses) atau menolak dengan alasan wajib (-> Pembayaran Ditolak).
 *  3. Pembayaran Ditolak: Klien mengunggah ulang bukti transfer (-> Menunggu Verifikasi Pembayaran) atau membatalkan pesanan.
 *  Setiap keputusan Admin juga dikirim ke email Klien (App\Services\EmailKlien).
 */
class ManajerPembayaranController extends Controller
{
    /* ======================= KLIEN ======================= */

    public function tampilPembayaran(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);
        $pesanan->load('detail');

        if (! $pesanan->bisaDibayar()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan ini tidak sedang menunggu pembayaran atau unggah ulang bukti transfer.');
        }

        return view('klien.pembayaran', [
            'pesanan' => $pesanan,
            'bank' => config('services.bank'),
        ]);
    }

    /** melakukanPembayaran(): klien mengunggah bukti transfer */
    public function melakukanPembayaran(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikKlien($request, $pesanan);

        if (! $pesanan->bisaDibayar()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan ini tidak sedang menunggu pembayaran atau unggah ulang bukti transfer.');
        }

        $validator = $this->validasiBukti($request);
        if ($validator->fails()) {
            return redirect()->route('pembayaran.form', $pesanan)->withErrors($validator);
        }

        $path = $request->file('bukti_transfer')->store('bukti-transfer', 'public');
        $buktiLama = null;

        try {
            DB::transaction(function () use ($pesanan, $path, &$buktiLama) {
                $p = Pesanan::lockForUpdate()->find($pesanan->id_pesanan);
                if (! $p->bisaDibayar()) {
                    throw new \DomainException('Pesanan ini tidak sedang menunggu pembayaran atau unggah ulang bukti transfer.');
                }

                $buktiLama = $p->bukti_transfer; // bukti yang ditolak sebelumnya, diganti unggahan baru
                $p->update([
                    'bukti_transfer' => $path,
                    'tanggal_bukti_transfer' => now(),
                    'catatan_verifikasi' => null,
                    'status_pesanan' => Pesanan::MENUNGGU_VERIFIKASI,
                ]);
            });
        } catch (\DomainException $e) {
            Storage::disk('public')->delete($path);

            return redirect()->route('pesanan.show', $pesanan)->with('error', $e->getMessage());
        }

        if ($buktiLama && $buktiLama !== $path) {
            Storage::disk('public')->delete($buktiLama);
        }

        $pesanan->load('klien');
        Notifikasi::kirimAdmin('bukti_transfer', 'Bukti transfer · '.$pesanan->nomor,
            'Bukti transfer pesanan '.$pesanan->nomor.' dari '.($pesanan->klien->nama_perusahaan ?? 'Klien').' menunggu verifikasi',
            route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan], false));

        return redirect()->route('pesanan.show', $pesanan)
            ->with('success', 'Bukti transfer terkirim. Tim kami akan memeriksanya dan Anda akan mendapat notifikasi.');
    }

    /** validasiBukti(): bukti transfer wajib berupa JPG/JPEG/PNG/PDF maks. 2 MB */
    private function validasiBukti(Request $request)
    {
        return Validator::make($request->all(), [
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'bukti_transfer.required' => 'Unggah bukti transfer Anda (JPG, JPEG, PNG, atau PDF).',
            'bukti_transfer.file' => 'Bukti transfer harus berupa file.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat JPG, JPEG, PNG, atau PDF.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'bukti_transfer.uploaded' => 'Bukti transfer gagal diunggah. Pastikan ukuran file maksimal 2 MB lalu coba lagi.',
        ], ['bukti_transfer' => 'Bukti transfer']);
    }

    private function pastikanMilikKlien(Request $request, Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->id_klien === (int) $request->user('klien')->id_klien, 404);
    }

    /* ======================= ADMIN ======================= */

    /**
     * mengelolaPembayaran(): daftar pesanan yang menunggu pembayaran atau sudah memiliki bukti transfer.
     * Verifikasi (setujui / tolak) dilakukan di Kelola Pesanan lewat tombol "Periksa".
     */
    public function mengelolaPembayaran(Request $request)
    {
        $perlu = $request->boolean('perlu');
        $items = Pesanan::with(['klien', 'detail'])
            ->when($perlu, fn ($q) => $q->where('status_pesanan', Pesanan::MENUNGGU_VERIFIKASI))
            ->where('status_pesanan', '!=', Pesanan::DIBATALKAN)
            ->where(function ($q) {
                $q->whereIn('status_pesanan', [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::MENUNGGU_VERIFIKASI, Pesanan::PEMBAYARAN_DITOLAK])
                    ->orWhereNotNull('bukti_transfer');
            })
            ->orderByRaw('CASE WHEN status_pesanan = ? THEN 0 ELSE 1 END', [Pesanan::MENUNGGU_VERIFIKASI])
            ->orderByDesc('id_pesanan')
            ->paginate(15)->withQueryString();

        $jumlahTindakan = Pesanan::where('status_pesanan', Pesanan::MENUNGGU_VERIFIKASI)->count();

        return view('admin.pembayaran.index', compact('items', 'perlu', 'jumlahTindakan'));
    }

    /** Admin menyetujui bukti transfer: Menunggu Verifikasi Pembayaran -> Diproses */
    public function verifikasiPembayaran(Pesanan $pesanan)
    {
        try {
            DB::transaction(function () use ($pesanan) {
                $p = Pesanan::lockForUpdate()->find($pesanan->id_pesanan);
                if ($p->status_pesanan !== Pesanan::MENUNGGU_VERIFIKASI) {
                    throw new \DomainException('Pesanan ini tidak sedang menunggu verifikasi pembayaran.');
                }

                $p->update(['status_pesanan' => Pesanan::DIPROSES, 'catatan_verifikasi' => null]);
            });
        } catch (\DomainException $e) {
            return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])->with('error', $e->getMessage());
        }

        Notifikasi::kirimKlien($pesanan->id_klien, 'pembayaran_lunas', 'Pembayaran dikonfirmasi · '.$pesanan->nomor,
            'Pembayaran pesanan '.$pesanan->nomor.' telah dikonfirmasi',
            route('pesanan.show', $pesanan, false));

        EmailKlien::pembayaranDikonfirmasi($pesanan->fresh());

        return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])
            ->with('success', 'Pembayaran '.$pesanan->nomor.' dikonfirmasi. Pesanan masuk tahap Diproses.');
    }

    /** Admin menolak bukti transfer: status Pembayaran Ditolak dengan alasan (wajib diisi); Klien dapat mengunggah ulang */
    public function tolakPembayaran(Request $request, Pesanan $pesanan)
    {
        $request->merge(['catatan_verifikasi' => trim((string) $request->input('catatan_verifikasi'))]);
        $data = $request->validate([
            'catatan_verifikasi' => 'required|string|min:5|max:500',
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
            'catatan_verifikasi.min' => 'Alasan penolakan minimal 5 karakter.',
            'catatan_verifikasi.max' => 'Alasan penolakan maksimal 500 karakter.',
        ], ['catatan_verifikasi' => 'Alasan penolakan']);

        try {
            DB::transaction(function () use ($pesanan, $data) {
                $p = Pesanan::lockForUpdate()->find($pesanan->id_pesanan);
                if ($p->status_pesanan !== Pesanan::MENUNGGU_VERIFIKASI) {
                    throw new \DomainException('Pesanan ini tidak sedang menunggu verifikasi pembayaran.');
                }

                $p->update([
                    'status_pesanan' => Pesanan::PEMBAYARAN_DITOLAK,
                    'catatan_verifikasi' => $data['catatan_verifikasi'],
                ]);
            });
        } catch (\DomainException $e) {
            return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])->with('error', $e->getMessage());
        }

        Notifikasi::kirimKlien($pesanan->id_klien, 'pembayaran_gagal', 'Bukti transfer ditolak · '.$pesanan->nomor,
            'Bukti transfer pesanan '.$pesanan->nomor.' ditolak. Alasan: '.$data['catatan_verifikasi'].' Silakan unggah ulang.',
            route('pesanan.show', $pesanan, false));

        EmailKlien::pembayaranDitolak($pesanan->fresh());

        return redirect()->route('admin.pesanan.index', ['kelola' => $pesanan->id_pesanan])
            ->with('success', 'Bukti transfer '.$pesanan->nomor.' ditolak (status: Pembayaran Ditolak). Klien sudah diberi notifikasi dan email, dan dapat mengunggah ulang.');
    }
}
