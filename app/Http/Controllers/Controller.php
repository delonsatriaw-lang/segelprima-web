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
        $salinan = $model->getAttributes();

        try {
            $model->delete();
        } catch (QueryException $e) {
            return redirect($urlKembali)
                ->with('error', 'Data tidak dapat dihapus karena masih digunakan oleh data lain.');
        }

        // $setelahHapus (mis. menghapus file foto) sengaja TIDAK dijalankan agar data yang diurungkan kembali utuh beserta fotonya.
        $this->siapkanUrungkan('hapus', $model, $salinan, $urlKembali);

        return redirect($urlKembali)->with('success', $this->labelData($model).' berhasil dihapus.');
    }

    /**
     * Simpan keadaan data sebelum dihapus/dinonaktifkan di session, agar Admin dapat menekan "Urungkan"
     * (berlaku 10 menit, hanya untuk tindakan terakhir).
     *  - jenis "hapus": seluruh kolom baris yang dihapus (dikembalikan dengan ID yang sama)
     *  - jenis "ubah" : kolom yang berubah beserta nilai lamanya (mis. status_aktif saat produk dinonaktifkan)
     */
    protected function siapkanUrungkan(string $jenis, Model $model, array $atribut, string $urlKembali): void
    {
        session(['urungkan' => [
            'jenis' => $jenis,
            'kelas' => get_class($model),
            'kunci' => $model->getKey(),
            'atribut' => $atribut,
            'label' => $this->labelData($model),
            'kembali' => $urlKembali,
            'sampai' => now()->addMinutes(10)->timestamp,
        ]]);
    }

    /** Nama data yang mudah dibaca untuk pesan (mis. "Produk Aluminium foil 28 mm") */
    protected function labelData(Model $model): string
    {
        $nama = $model->nama_produk ?? $model->pertanyaan ?? $model->nama ?? $model->nama_bahan ?? $model->nama_warna
            ?? $model->nama_metode ?? $model->nama_opsi ?? null;
        $jenis = ucfirst(str_replace('_', ' ', \Illuminate\Support\Str::snake(class_basename($model))));

        return trim($jenis.($nama ? ' "'.\Illuminate\Support\Str::limit((string) $nama, 60).'"' : ''));
    }
}
