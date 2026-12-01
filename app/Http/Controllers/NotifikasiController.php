<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\LencanaAdmin;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    private function dasar(Request $request)
    {
        return $request->routeIs('admin.*')
            ? Notifikasi::untuk('admin')
            : Notifikasi::untuk('klien', $request->user('klien')->id_klien);
    }

    /** Jumlah notifikasi terbaru yang ditampilkan di halaman notifikasi (dikelompokkan per pesanan) */
    private const BATAS_HALAMAN = 300;

    public function index(Request $request)
    {
        $items = $this->dasar($request)->orderByDesc('id_notifikasi')->limit(self::BATAS_HALAMAN)->get();

        return view('notifikasi.index', [
            'grup' => Notifikasi::kelompokkan($items),
            'jumlahSemua' => $items->count(),
            'belumDibaca' => $this->dasar($request)->belumDibaca()->count(),
        ]);
    }

    /**
     * Dipanggil berkala oleh browser (app.js) agar notifikasi baru langsung muncul tanpa memuat ulang halaman.
     * ?sesudah=ID -> daftar notifikasi belum dibaca yang lebih baru dari ID tersebut (untuk pop-up),
     * plus jumlah belum dibaca dan HTML daftar terbaru untuk panel lonceng.
     */
    public function cek(Request $request)
    {
        $adm = $request->routeIs('admin.*');
        $sesudah = max(0, (int) $request->query('sesudah', 0));

        $baru = $this->dasar($request)->belumDibaca()
            ->where('id_notifikasi', '>', $sesudah)
            ->orderBy('id_notifikasi')->limit(5)->get();

        $terbaru = $this->dasar($request)->orderByDesc('id_notifikasi')->limit(8)->get();

        return response()->json([
            'lencana' => $adm ? LencanaAdmin::hitung() : null,
            'jumlah' => $this->dasar($request)->belumDibaca()->count(),
            'terakhir' => (int) $this->dasar($request)->max('id_notifikasi'),
            'baru' => $baru->map(fn ($n) => [
                'id' => $n->id_notifikasi,
                'jenis' => $n->jenis,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'baca' => route($adm ? 'admin.notifikasi.baca' : 'notifikasi.baca', $n->id_notifikasi, false),
            ])->values(),
            'daftar' => $terbaru->isEmpty() ? '' : view('partials.notif-grup', ['grup' => Notifikasi::kelompokkan($terbaru)])->render(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /** Tandai satu notifikasi dibaca, lalu buka halaman tujuannya */
    public function baca(Request $request, int $id)
    {
        $n = $this->dasar($request)->findOrFail($id);
        $n->update(['sudah_dibaca' => true]);

        return redirect($n->tautan ?: route($request->routeIs('admin.*') ? 'admin.notifikasi.index' : 'notifikasi.index'));
    }

    public function bacaSemua(Request $request)
    {
        $this->dasar($request)->belumDibaca()->update(['sudah_dibaca' => true]);

        return back();
    }

    /** Hapus satu notifikasi */
    public function hapus(Request $request, int $id)
    {
        $this->dasar($request)->whereKey($id)->delete();

        return back()->with('success', 'Notifikasi dihapus.');
    }

    /** Hapus semua notifikasi milik satu pesanan (id 0 = grup "Umum") */
    public function hapusGrup(Request $request, int $idPesanan)
    {
        $grup = Notifikasi::kelompokkan($this->dasar($request)->get())->firstWhere('kunci', $idPesanan);
        if ($grup) {
            $this->dasar($request)->whereIn('id_notifikasi', $grup->items->pluck('id_notifikasi')->all())->delete();
        }

        return back()->with('success', $idPesanan ? 'Notifikasi pesanan '.$grup?->judul.' dihapus.' : 'Notifikasi umum dihapus.');
    }

    /** Hapus seluruh notifikasi */
    public function hapusSemua(Request $request)
    {
        $this->dasar($request)->delete();

        return back()->with('success', 'Semua notifikasi dihapus.');
    }

    /** Halaman diagnosa (khusus Admin): mencoba menyimpan notifikasi dan menampilkan penyebab bila gagal */
    public function diagnosa()
    {
        $galat = Notifikasi::uji();
        $kolom = [];
        try {
            $kolom = \Illuminate\Support\Facades\DB::select(
                "SELECT COLUMN_NAME, COLUMN_KEY, EXTRA, COLUMN_DEFAULT, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifikasi'"
            );
        } catch (\Throwable $e) {
            $kolom = [];
        }

        return response()->view('notifikasi.diagnosa', ['galat' => $galat, 'kolom' => $kolom]);
    }
}
