<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom Midtrans pada tabel pembayaran.
 * bukti_bayar menjadi boleh kosong karena pembayaran lewat Midtrans tidak memakai unggah bukti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('bukti_bayar', 255)->nullable()->change();
            $table->string('midtrans_order_id', 64)->nullable()->unique()->after('keterangan_pengembalian');
            $table->string('midtrans_snap_token', 100)->nullable()->after('midtrans_order_id');
            $table->string('midtrans_transaction_id', 64)->nullable()->after('midtrans_snap_token');
            $table->string('midtrans_tipe', 32)->nullable()->after('midtrans_transaction_id');
        });
    }

    public function down(): void
    {
        DB::table('pembayaran')->whereNull('bukti_bayar')->update(['bukti_bayar' => '']);

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropColumn(['midtrans_order_id', 'midtrans_snap_token', 'midtrans_transaction_id', 'midtrans_tipe']);
            $table->string('bukti_bayar', 255)->nullable(false)->change();
        });
    }
};
