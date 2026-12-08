<?php

/**
 * Menarik berkas unggahan (logo, bukti transfer, PDF, foto produk) dari
 * deployment lama ke volume deployment baru.
 *
 * Dipakai sekali saja saat pindah hosting, lalu boleh dihapus.
 * Daftar berkas diambil dari basis data, bukan dari isi folder lama,
 * sehingga hanya berkas yang masih dirujuk data yang ikut ditarik.
 *
 * Pemakaian (dari root proyek):
 *   php scripts/tarik-berkas-lama.php https://alamat-lama.up.railway.app
 */

$asal = rtrim($argv[1] ?? '', '/');

if ($asal === '') {
    fwrite(STDERR, "Alamat aplikasi lama belum diisi.\n");
    fwrite(STDERR, "Contoh: php scripts/tarik-berkas-lama.php https://alamat-lama.up.railway.app\n");
    exit(1);
}

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Kolom berkas pada setiap tabel. */
$kolom = [
    'detail_pesanan' => ['file_logo', 'foto_produk'],
    'komplain' => ['bukti_pendukung', 'bukti_refund'],
    'laporan_penjualan' => ['file_laporan'],
    'pembayaran' => ['bukti_bayar'],
    'pesanan' => ['bukti_refund', 'bukti_transfer', 'file_faktur', 'file_surat'],
    'produk' => ['foto_produk'],
];

$berkas = [];

foreach ($kolom as $tabel => $daftarKolom) {
    foreach ($daftarKolom as $nama) {
        foreach (DB::table($tabel)->whereNotNull($nama)->where($nama, '<>', '')->pluck($nama) as $jalur) {
            $berkas[ltrim((string) $jalur, '/')] = true;
        }
    }
}

$berkas = array_keys($berkas);
sort($berkas);

echo 'Berkas yang dirujuk basis data: ' . count($berkas) . PHP_EOL . PHP_EOL;

$disk = Storage::disk('public');
$adaLokal = $gagal = $terunduh = 0;
$daftarGagal = [];

foreach ($berkas as $jalur) {
    if ($disk->exists($jalur)) {
        $adaLokal++;
        continue;
    }

    $alamat = $asal . '/storage/' . implode('/', array_map('rawurlencode', explode('/', $jalur)));
    $isi = @file_get_contents($alamat, false, stream_context_create([
        'http' => ['timeout' => 30, 'ignore_errors' => true],
    ]));
    $kode = isset($http_response_header) ? (string) ($http_response_header[0] ?? '') : '';

    if ($isi === false || $isi === '' || ! str_contains($kode, ' 200')) {
        $gagal++;
        $daftarGagal[] = $jalur;
        echo "GAGAL   $jalur" . PHP_EOL;
        continue;
    }

    $disk->put($jalur, $isi);
    $terunduh++;
    echo 'UNDUH   ' . $jalur . ' (' . number_format(strlen($isi) / 1024, 1) . ' KB)' . PHP_EOL;
}

echo PHP_EOL . 'Selesai. Terunduh: ' . $terunduh . ', sudah ada: ' . $adaLokal . ', gagal: ' . $gagal . PHP_EOL;

if ($daftarGagal !== []) {
    echo PHP_EOL . 'Berkas berikut tidak ada di server lama (kemungkinan memang sudah hilang):' . PHP_EOL;
    foreach ($daftarGagal as $jalur) {
        echo '  - ' . $jalur . PHP_EOL;
    }
}
