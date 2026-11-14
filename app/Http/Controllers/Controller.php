<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

abstract class Controller
{
    /**
     * Data notifikasi pop-up (toast) di dashboard admin. Dikirim lewat ->with('notifikasi', ...).
     * $rincian = daftar baris keterangan (mis. spesifikasi yang berubah). $tipe: sukses | info | peringatan.
     */
    protected function notifikasi(string $judul, string $pesan = '', array $rincian = [], string $tipe = 'sukses'): array
    {
        return compact('judul', 'pesan', 'rincian', 'tipe');
    }

    /**
     * Menghapus data dengan aman. Bila data masih dipakai tabel lain (foreign key),
     * tampilkan pesan error yang ramah.
     */
    protected function hapusData(Model $model, string $urlKembali, ?callable $setelahHapus = null)
    {
        try {
            $model->delete();
        } catch (QueryException $e) {
            return redirect($urlKembali)
                ->with('error', 'Data tidak dapat dihapus karena masih digunakan oleh data lain.');
        }

        if ($setelahHapus) {
            $setelahHapus($model);
        }

        return redirect($urlKembali)->with('success', 'Data berhasil dihapus.');
    }
}
