<?php

use Illuminate\Support\Str;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyeragamkan nama produk yang sudah ada menjadi "Seal <Bahan> <diameter> mm <Polos|Logo>",
     * contoh "Seal Foil 28 mm Polos". Nama kembar (spesifikasi sama, warna beda) diberi tambahan warna.
     * Database baru (migrate --seed) tidak terpengaruh karena tabel produk masih kosong saat migrasi ini jalan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('produk')) {
            return;
        }

        $dipakai = [];
        foreach (DB::table('produk')->orderBy('id_produk')->get() as $p) {
            // rumus lama: "Seal <Bahan> <diameter> mm <Polos|Logo>" (migrasi berikutnya mengganti ke bahan + ukuran + warna)
            $bahan = (string) Str::of((string) $p->bahan)->squish()->replaceMatches('/^(aluminium|aluminum|kertas)\s+/i', '')->title();
            $diameter = rtrim(rtrim(number_format((float) $p->ukuran_mm, 2, ',', '.'), '0'), ',');
            $opsi = Str::of((string) $p->opsi_cetak)->squish();
            $cetak = $opsi->lower()->contains('logo') ? 'Logo' : (string) $opsi->title();
            $nama = Str::limit(Str::squish("Seal {$bahan} {$diameter} mm {$cetak}"), 100, '');
            if (isset($dipakai[$nama])) {
                $nama = mb_substr($nama.' ('.$p->warna.')', 0, 100);
            }
            if (isset($dipakai[$nama])) {
                $nama = mb_substr($nama, 0, 90).' #'.$p->id_produk;
            }
            $dipakai[$nama] = true;

            if ($nama !== $p->nama_produk) {
                DB::table('produk')->where('id_produk', $p->id_produk)->update(['nama_produk' => $nama]);
            }
        }
    }

    public function down(): void
    {
        // Nama lama tidak dikembalikan.
    }
};
