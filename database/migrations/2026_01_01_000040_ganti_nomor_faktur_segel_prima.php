<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor faktur lama masih memakai awalan INV-EL- (nama perusahaan lama).
 * Diganti menjadi INV-SG- agar sama dengan nomor pesanan SG-xxx.
 * Berkas PDF faktur/surat dikosongkan supaya dibuat ulang dengan nama perusahaan baru saat diunduh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pesanan')) {
            return;
        }

        DB::table('pesanan')->where('nomor_faktur', 'like', 'INV-EL-%')
            ->update([
                'nomor_faktur' => DB::raw("REPLACE(nomor_faktur, 'INV-EL-', 'INV-SG-')"),
                'file_faktur' => null,
            ]);

        DB::table('pesanan')->whereNotNull('file_surat')->where('file_surat', 'like', '%EL-%')
            ->update(['file_surat' => null]);
    }

    public function down(): void
    {
        // Tidak dibalik.
    }
};
