<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pengiriman')->update(['ekspedisi' => 'Kurir Internal Segel Prima']);

        if (Schema::hasColumn('pengiriman', 'nomor_resi')) {
            Schema::table('pengiriman', function (Blueprint $table) {
                $table->dropColumn('nomor_resi');
            });
        }

        if (Schema::hasTable('faq')) {
            DB::table('faq')->where('pertanyaan', 'Berapa lama pesanan dikirim?')->update([
                'jawaban' => 'Pesanan diproses 2–5 hari kerja setelah pembayaran diterima, lalu diantar langsung oleh kurir internal Segel Prima.',
                'kata_kunci' => 'kirim, pengiriman, lama, kurir, antar',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->string('nomor_resi', 48)->nullable()->after('ekspedisi');
        });
    }
};