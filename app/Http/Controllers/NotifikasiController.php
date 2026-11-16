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

    public function index(Request $request)
    {
        return view('notifikasi.index', [
            'items' => $this->dasar($request)->orderByDesc('id_notifikasi')->paginate(15),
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

        $terbaru = $this->dasar($request)->orderByDesc('id_notifikasi')->limit(6)->get();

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
            'daftar' => $terbaru->map(fn ($n) => view('partials.notif-item', ['n' => $n])->render())->implode(''),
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
