<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur baru: harga tidak tampil ke Klien, surat pemesanan (PDF) + penawaran harga oleh Admin,
 * faktur (PDF), dan pembayaran lewat transfer bank dengan unggah bukti transfer (bukan Midtrans).
 *
 * 1) detail_pesanan.harga_satuan boleh kosong (diisi Admin setelah pesanan dibuat).
 * 2) pesanan: kolom surat pemesanan, penawaran, faktur, dan bukti transfer.
 *    (status_pesanan sudah string(32); "Menunggu Verifikasi Pembayaran" = 30 karakter, muat.)
 * 3) pembayaran: kolom khusus Midtrans dihapus. Pemakaiannya (Services/Midtrans, controller/route/view Midtrans)
 *    sudah dihapus bersamaan dengan migration ini. Tabel pembayaran sendiri dipertahankan untuk riwayat lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->decimal('harga_satuan', 15, 2)->nullable()->change();
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('file_surat', 255)->nullable()->after('status_pesanan');
            $table->dateTime('tanggal_penawaran')->nullable()->after('file_surat');
            $table->string('nomor_faktur', 40)->nullable()->after('tanggal_penawaran');
            $table->string('file_faktur', 255)->nullable()->after('nomor_faktur');
            $table->dateTime('tanggal_faktur')->nullable()->after('file_faktur');
            $table->string('bukti_transfer', 255)->nullable()->after('tanggal_faktur');
            $table->dateTime('tanggal_bukti_transfer')->nullable()->after('bukti_transfer');
            $table->text('catatan_verifikasi')->nullable()->after('tanggal_bukti_transfer');
        });

        if (Schema::hasTable('pembayaran')) {
            if (Schema::hasColumn('pembayaran', 'midtrans_order_id')) {
                Schema::table('pembayaran', function (Blueprint $table) {
                    $table->dropUnique(['midtrans_order_id']);
                });
            }

            $kolom = array_values(array_filter(
                ['midtrans_order_id', 'midtrans_snap_token', 'midtrans_transaction_id', 'midtrans_tipe'],
                fn ($k) => Schema::hasColumn('pembayaran', $k)
            ));
            if ($kolom) {
                Schema::table('pembayaran', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran') && ! Schema::hasColumn('pembayaran', 'midtrans_order_id')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->string('midtrans_order_id', 64)->nullable()->unique()->after('keterangan_pengembalian');
                $table->string('midtrans_snap_token', 100)->nullable()->after('midtrans_order_id');
                $table->string('midtrans_transaction_id', 64)->nullable()->after('midtrans_snap_token');
                $table->string('midtrans_tipe', 32)->nullable()->after('midtrans_transaction_id');
            });
        }

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'file_surat', 'tanggal_penawaran', 'nomor_faktur', 'file_faktur',
                'tanggal_faktur', 'bukti_transfer', 'tanggal_bukti_transfer', 'catatan_verifikasi',
            ]);
        });

        DB::table('detail_pesanan')->whereNull('harga_satuan')->update(['harga_satuan' => 0]);
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->decimal('harga_satuan', 15, 2)->nullable(false)->change();
        });
    }
};
