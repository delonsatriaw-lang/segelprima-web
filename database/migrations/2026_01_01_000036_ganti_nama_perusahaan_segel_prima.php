<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nama perusahaan disamarkan: "PT Elid Inti Kemasan" (ELID) -> "PT Segel Prima".
 * Memperbarui data yang sudah tersimpan: nama kurir, FAQ, nama admin, email akun contoh (@elid.test),
 * email akun terhapus (@elid.invalid), serta teks notifikasi (nomor pesanan EL-xxx -> SG-xxx).
 */
return new class extends Migration
{
    public function up(): void
    {
        $ganti = function (string $tabel, array $kolom, array $pasangan) {
            if (! Schema::hasTable($tabel)) {
                return;
            }
            foreach ($kolom as $k) {
                foreach ($pasangan as [$lama, $baru]) {
                    DB::table($tabel)->where($k, 'like', '%'.$lama.'%')
                        ->update([$k => DB::raw('REPLACE('.$k.', '.DB::getPdo()->quote($lama).', '.DB::getPdo()->quote($baru).')')]);
                }
            }
        };

        $nama = [
            ['PT Elid Inti Kemasan', 'PT Segel Prima'],
            ['Elid Inti Kemasan', 'Segel Prima'],
            ['ELID', 'Segel Prima'],
        ];

        $ganti('pengiriman', ['ekspedisi'], $nama);
        $ganti('pengiriman_ulang', ['ekspedisi'], $nama);
        $ganti('faq', ['pertanyaan', 'jawaban'], $nama);
        $ganti('admin', ['nama_admin'], $nama);
        $ganti('notifikasi', ['judul', 'pesan'], array_merge($nama, [['EL-', 'SG-']]));

        $ganti('admin', ['email'], [['@elid.test', '@segelprima.test']]);
        $ganti('klien', ['email'], [['@elid.test', '@segelprima.test'], ['@elid.invalid', '@segelprima.invalid']]);

        if (Schema::hasTable('pengiriman_ulang')) {
            DB::statement("ALTER TABLE pengiriman_ulang ALTER ekspedisi SET DEFAULT 'Kurir Internal Segel Prima'");
        }
    }

    public function down(): void
    {
        // Penggantian nama tidak dibalik.
    }
};
