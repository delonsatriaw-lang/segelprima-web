<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Services\FaqOtomatis;

return new class extends Migration
{
    /**
     * Produk kini hanya dibentuk oleh bahan + ukuran + warna.
     * Metode penyegelan dan opsi cetak dipilih klien saat memesan, sehingga:
     *  - kolom metode_penyegelan & opsi_cetak dipindah dari `produk` ke `detail_pesanan` (pilihan klien per baris pesanan);
     *  - produk kembar (bahan, ukuran, warna sama; dulu dibedakan oleh opsi cetak) digabung menjadi satu.
     *    Produk yang dipertahankan: yang opsinya bukan logo (harga dasar), lalu yang paling lama. Stok & harga produk
     *    yang dipertahankan tidak diubah; stok produk yang digabung tidak dijumlahkan;
     *  - nama produk diseragamkan: "<Bahan> <ukuran> mm <Warna>".
     * Database baru (migrate --seed): tabel produk masih kosong saat migrasi ini jalan.
     */
    public function up(): void
    {
        // 1) detail_pesanan menyimpan pilihan klien
        Schema::table('detail_pesanan', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_pesanan', 'metode_penyegelan')) {
                $table->string('metode_penyegelan', 100)->nullable()->after('id_produk');
            }
            if (! Schema::hasColumn('detail_pesanan', 'opsi_cetak')) {
                $table->string('opsi_cetak', 100)->nullable()->after('metode_penyegelan');
            }
        });

        if (Schema::hasColumn('produk', 'metode_penyegelan')) {
            // 2) isi pilihan dari produk lama
            DB::table('detail_pesanan as d')
                ->join('produk as p', 'p.id_produk', '=', 'd.id_produk')
                ->whereNull('d.metode_penyegelan')
                ->update(['d.metode_penyegelan' => DB::raw('p.metode_penyegelan'), 'd.opsi_cetak' => DB::raw('p.opsi_cetak')]);

            // 3) gabungkan produk kembar
            $grup = DB::table('produk')->orderBy('id_produk')->get()
                ->groupBy(fn ($p) => mb_strtolower($p->bahan).'|'.(float) $p->ukuran_mm.'|'.mb_strtolower($p->warna));

            foreach ($grup as $isi) {
                if ($isi->count() < 2) {
                    continue;
                }
                $utama = $isi->sort(function ($a, $b) {
                    $la = Str::contains(Str::lower((string) $a->opsi_cetak), 'logo') ? 1 : 0;
                    $lb = Str::contains(Str::lower((string) $b->opsi_cetak), 'logo') ? 1 : 0;

                    return [$la, $a->id_produk] <=> [$lb, $b->id_produk];
                })->first();

                $lain = $isi->pluck('id_produk')->reject(fn ($id) => $id == $utama->id_produk)->values()->all();

                DB::table('detail_pesanan')->whereIn('id_produk', $lain)->update(['id_produk' => $utama->id_produk]);

                if (! $utama->foto_produk) {
                    $foto = $isi->first(fn ($p) => $p->foto_produk);
                    if ($foto) {
                        DB::table('produk')->where('id_produk', $utama->id_produk)->update(['foto_produk' => $foto->foto_produk]);
                    }
                }
                DB::table('produk')->whereIn('id_produk', $lain)->delete();
            }

            // 4) buang kolom lama dari produk
            Schema::table('produk', function (Blueprint $table) {
                $table->dropColumn(['metode_penyegelan', 'opsi_cetak']);
            });
        }

        // 5) nama produk: bahan + ukuran + warna
        foreach (DB::table('produk')->orderBy('id_produk')->get() as $p) {
            $diameter = rtrim(rtrim(number_format((float) $p->ukuran_mm, 2, ',', '.'), '0'), ',');
            $nama = Str::limit(Str::squish(ucfirst(Str::squish((string) $p->bahan))." {$diameter} mm ".ucfirst(Str::squish((string) $p->warna))), 100, '');
            if ($nama !== $p->nama_produk) {
                DB::table('produk')->where('id_produk', $p->id_produk)->update(['nama_produk' => $nama]);
            }
        }

        // 6) FAQ & chatbot ikut menyesuaikan (jawaban otomatis dari data master + teks cara memesan)
        if (Schema::hasTable('faq') && Schema::hasTable('admin')) {
            FaqOtomatis::sinkronMetode();
            FaqOtomatis::sinkronCetak();
            DB::table('faq')->where('pertanyaan', 'Bagaimana cara memesan?')->update([
                'jawaban' => 'Pilih produk (bahan, ukuran, warna) di menu Produk, tentukan metode penyegelan dan opsi cetak, isi jumlah minimal sesuai MOQ lalu masukkan ke keranjang, checkout dan konfirmasi pesanan, lalu bayar online lewat Midtrans. Status pembayaran terverifikasi otomatis sehingga pesanan langsung diproses, lalu dikirim.',
            ]);
        }
    }

    public function down(): void
    {
        // Penggabungan produk tidak dapat dikembalikan.
    }
};
