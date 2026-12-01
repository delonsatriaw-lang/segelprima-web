<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Mengurungkan penghapusan / penonaktifan data terakhir oleh Admin (berlaku 10 menit).
 * Salinan data disimpan di session oleh Controller::siapkanUrungkan().
 */
class UrungkanController extends Controller
{
    public function urungkan()
    {
        $u = session()->pull('urungkan');
        if (! $u || ($u['sampai'] ?? 0) < now()->timestamp || ! is_subclass_of($u['kelas'] ?? '', Model::class)) {
            return back()->with('error', 'Tidak ada tindakan yang dapat diurungkan (batas waktu 10 menit sudah lewat).');
        }

        /** @var Model $model */
        $model = new $u['kelas'];

        try {
            if ($u['jenis'] === 'hapus') {
                // Dikembalikan dengan ID dan seluruh kolom yang sama seperti sebelum dihapus
                $model->newQuery()->insert($u['atribut']);
            } else {
                $model->newQuery()->whereKey($u['kunci'])->update($u['atribut']);
            }
        } catch (QueryException $e) {
            report($e);

            return redirect($u['kembali'])->with('error', $u['label'].' tidak dapat dikembalikan karena sudah ada data yang sama.');
        }

        return redirect($u['kembali'])->with('success', $u['label'].' berhasil dikembalikan.');
    }
}
