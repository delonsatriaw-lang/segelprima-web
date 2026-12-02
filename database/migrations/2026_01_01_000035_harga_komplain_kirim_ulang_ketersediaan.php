<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Status pesanan "Menunggu Penawaran" diganti "Menunggu Harga" (harga ditetapkan Admin sesuai keputusan Owner,
 *    tidak ada proses tawar-menawar). Kolom status_pesanan tetap string(32).
 * 2. Ketersediaan spesifikasi: bahan / ukuran / warna dapat ditandai "tidak tersedia". Produk yang memakai
 *    spesifikasi tidak tersedia otomatis tidak tampil (nonaktif) di katalog klien.
 * 3. Penyelesaian komplain: solusi (Refund / Kirim Ulang / Tanpa Tindakan), bukti & nominal refund,
 *    keterangan dan tanggal selesai.
 * 4. Tabel pengiriman_ulang: pengiriman barang pengganti dari komplain, terpisah dari pengiriman pesanan awal
 *    (tabel pengiriman hanya boleh satu baris per pesanan).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pesanan')->where('status_pesanan', 'Menunggu Penawaran')->update(['status_pesanan' => 'Menunggu Harga']);

        foreach (['bahan', 'ukuran', 'warna'] as $tabel) {
            if (! Schema::hasColumn($tabel, 'tersedia')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->boolean('tersedia')->default(true);
                });
            }
        }

        Schema::table('komplain', function (Blueprint $table) {
            if (! Schema::hasColumn('komplain', 'solusi')) {
                $table->string('solusi', 20)->nullable()->after('tanggapan_admin');
            }
            if (! Schema::hasColumn('komplain', 'nominal_refund')) {
                $table->decimal('nominal_refund', 15, 2)->nullable()->after('solusi');
            }
            if (! Schema::hasColumn('komplain', 'bukti_refund')) {
                $table->string('bukti_refund', 255)->nullable()->after('nominal_refund');
            }
            if (! Schema::hasColumn('komplain', 'keterangan_selesai')) {
                $table->text('keterangan_selesai')->nullable()->after('bukti_refund');
            }
            if (! Schema::hasColumn('komplain', 'tanggal_selesai')) {
                $table->dateTime('tanggal_selesai')->nullable()->after('keterangan_selesai');
            }
        });

        if (! Schema::hasTable('pengiriman_ulang')) {
            Schema::create('pengiriman_ulang', function (Blueprint $table) {
                $table->increments('id_pengiriman_ulang');
                $table->unsignedInteger('id_komplain')->unique();
                $table->unsignedInteger('id_pesanan');
                $table->string('ekspedisi', 56)->default('Kurir Internal Segel Prima');
                $table->text('catatan')->nullable(); // hasil pengecekan / barang yang dikirim ulang
                $table->dateTime('tanggal_dibuat');
                $table->dateTime('tanggal_kirim')->nullable();
                $table->dateTime('tanggal_terima')->nullable();

                $table->foreign('id_komplain')->references('id_komplain')->on('komplain')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnUpdate()->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_ulang');

        Schema::table('komplain', function (Blueprint $table) {
            $table->dropColumn(['solusi', 'nominal_refund', 'bukti_refund', 'keterangan_selesai', 'tanggal_selesai']);
        });

        foreach (['bahan', 'ukuran', 'warna'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('tersedia');
            });
        }

        DB::table('pesanan')->where('status_pesanan', 'Menunggu Harga')->update(['status_pesanan' => 'Menunggu Penawaran']);
    }
};
