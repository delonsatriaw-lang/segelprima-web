<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus komplain KP-003 (data uji yang berisi kata kasar) beserta berkas bukti dan notifikasinya.
 * Hanya menghapus bila isinya memang komplain tersebut, agar database lain tidak ikut terhapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('komplain')) {
            return;
        }

        $komplain = DB::table('komplain')->where('id_komplain', 3)->where('deskripsi', 'like', '%anjing%')->first();
        if (! $komplain) {
            return;
        }

        foreach (array_filter([$komplain->bukti_pendukung ?? null, $komplain->bukti_refund ?? null]) as $berkas) {
            if (! str_starts_with($berkas, 'http')) {
                Storage::disk('public')->delete($berkas);
            }
        }

        DB::transaction(function () {
            if (Schema::hasTable('notifikasi')) {
                DB::table('notifikasi')->where(function ($q) {
                    $q->where('judul', 'like', '%KP-003%')
                        ->orWhere('pesan', 'like', '%KP-003%')
                        ->orWhere('tautan', 'like', '%lihat=3')
                        ->orWhere('tautan', 'like', '%tinjau=3');
                })->delete();
            }
            if (Schema::hasTable('pengiriman_ulang')) {
                DB::table('pengiriman_ulang')->where('id_komplain', 3)->delete();
            }
            DB::table('komplain')->where('id_komplain', 3)->delete();
        });
    }

    public function down(): void
    {
        // Data yang dihapus tidak dikembalikan.
    }
};
