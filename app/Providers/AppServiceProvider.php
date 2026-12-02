<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use App\Models\Notifikasi;
use App\Services\Keranjang;
use App\Services\LencanaAdmin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nama bulan dalam Bahasa Indonesia (contoh: 18 Okt 2026)
        Carbon::setLocale(config('app.locale', 'id'));

        // Berkas bawaan (foto produk, contoh laporan) disalin ke disk public bila belum ada.
        // Disk public dipasang sebagai Railway Volume agar unggahan (logo, bukti transfer, bukti refund,
        // lampiran komplain) tidak hilang saat deploy; volume baru masih kosong, jadi berkas bawaan diisi di sini.
        $this->salinBerkasBawaan();

        // Menghindari error "key too long" pada MySQL / MariaDB versi lama
        Schema::defaultStringLength(191);

        // Mailer "brevo": kirim email lewat API Brevo (HTTPS), karena Railway paket Hobby memblokir SMTP
        Mail::extend('brevo', fn (array $config) => new BrevoTransport(
            (string) ($config['key'] ?? ''),
            (int) ($config['timeout'] ?? 15),
        ));

        // @rupiah($angka)  -> Rp 315.000
        Blade::directive('rupiah', function ($ekspresi) {
            return "<?php echo 'Rp '.number_format((float) ($ekspresi), 0, ',', '.'); ?>";
        });

        // @angka($angka)   -> 2.000
        Blade::directive('angka', function ($ekspresi) {
            return "<?php echo number_format((float) ($ekspresi), 0, ',', '.'); ?>";
        });

        // Jumlah item keranjang untuk ikon di navbar
        View::composer('layouts.klien', function ($view) {
            $view->with('jumlahKeranjang', auth('klien')->check() ? Keranjang::jumlahItem() : 0);

            // Jumlah pesanan yang menunggu tindakan Klien (bayar, unggah ulang bukti, konfirmasi selesai)
            try {
                $klien = auth('klien')->user();
                $view->with('jumlahTindakanKlien', $klien ? $klien->pesanan()->perluTindakanKlien()->count() : 0);
            } catch (\Throwable $e) {
                $view->with('jumlahTindakanKlien', 0);
            }
        });

        // Angka penanda pekerjaan yang menunggu di menu samping Admin
        View::composer('layouts.admin', function ($view) {
            $view->with('lencana', LencanaAdmin::hitung());
        });

        // Lonceng notifikasi (navbar klien & header admin)
        View::composer(['layouts.klien', 'layouts.admin'], function ($view) {
            $admin = $view->name() === 'layouts.admin';
            $user = auth($admin ? 'admin' : 'klien')->user();

            if (! $user) {
                return $view->with(['notifJumlah' => 0, 'notifTerakhir' => 0, 'notifTerbaru' => collect()]);
            }

            $dasar = Notifikasi::untuk($admin ? 'admin' : 'klien', $admin ? null : $user->id_klien);
            $view->with([
                'notifJumlah' => (clone $dasar)->belumDibaca()->count(),
                'notifTerakhir' => (int) (clone $dasar)->max('id_notifikasi'),
                'notifTerbaru' => $dasar->orderByDesc('id_notifikasi')->limit(8)->get(),
            ]);
        });
    }

    private function salinBerkasBawaan(): void
    {
        try {
            $sumber = storage_path('app/bawaan-public');
            $tujuan = storage_path('app/public');
            // Naikkan versi penanda bila berkas bawaan diganti (mis. foto produk diperbarui)
            $penanda = $tujuan.'/.bawaan-v2';
            if (! is_dir($sumber) || is_file($penanda)) {
                return;
            }
            $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($sumber, \FilesystemIterator::SKIP_DOTS));
            foreach ($iter as $berkas) {
                $relatif = substr($berkas->getPathname(), strlen($sumber) + 1);
                $target = $tujuan.'/'.$relatif;
                if (! is_file($target) || md5_file($target) !== md5_file($berkas->getPathname())) {
                    @mkdir(dirname($target), 0775, true);
                    @copy($berkas->getPathname(), $target);
                }
            }
            @file_put_contents($penanda, now()->toDateTimeString());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
