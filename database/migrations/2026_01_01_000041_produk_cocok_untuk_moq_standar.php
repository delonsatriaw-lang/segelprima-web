<?php

use App\Models\Produk;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Produk: kolom cocok_untuk (jenis wadah yang dicentang Admin, disimpan sebagai JSON).
 * Produk lama diisi wadah bawaan sesuai bahan & diameter, lalu nama dan deskripsinya dibakukan
 * dari spesifikasi, dan MOQ diseragamkan menjadi 100 pcs.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('produk')) {
            return;
        }

        if (! Schema::hasColumn('produk', 'cocok_untuk')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->json('cocok_untuk')->nullable()->after('warna');
            });
        }

        foreach (DB::table('produk')->get() as $p) {
            $wadah = json_decode((string) $p->cocok_untuk, true);
            if (! is_array($wadah) || $wadah === []) {
                $foil = str_contains(mb_strtolower((string) $p->bahan), 'foil');
                $wadah = match (true) {
                    $foil && (float) $p->ukuran_mm > 38 => ['Toples (jar)', 'Botol kaca'],
                    $foil => ['Botol plastik PET', 'Botol plastik HDPE', 'Botol kaca'],
                    default => ['Botol plastik PET', 'Botol plastik HDPE', 'Botol plastik PP'],
                };
            }

            $nama = Produk::namaBaku($p->bahan, $p->ukuran_mm, $p->warna);
            if (DB::table('produk')->where('nama_produk', $nama)->where('id_produk', '!=', $p->id_produk)->exists()) {
                $nama = mb_substr($nama.' (2)', 0, 100);
            }

            DB::table('produk')->where('id_produk', $p->id_produk)->update([
                'cocok_untuk' => json_encode(array_values($wadah)),
                'deskripsi' => Produk::deskripsiBaku($p->bahan, $p->ukuran_mm, $p->warna, $wadah),
                'nama_produk' => $nama,
                'moq' => Produk::MOQ_STANDAR,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('produk', 'cocok_untuk')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->dropColumn('cocok_untuk');
            });
        }
    }
};
