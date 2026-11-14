<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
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
}