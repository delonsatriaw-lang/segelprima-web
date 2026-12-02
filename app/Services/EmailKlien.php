<?php

namespace App\Services;

use App\Mail\PesanEmail;
use App\Models\Klien;
use App\Models\Komplain;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Pemberitahuan email ke Klien (dikirim ke email yang terdaftar pada akun Klien).
 *
 * Setiap pengiriman dibungkus try/catch: bila email gagal terkirim (Brevo mati, API key salah, alamat tidak valid),
 * proses utama (pesanan, pembayaran, komplain) tetap berjalan dan kesalahannya hanya dicatat ke storage/logs/laravel.log.
 * Notifikasi di dalam web (tabel notifikasi) tetap dikirim seperti biasa oleh controller.
 */
class EmailKlien
{
    /* ======================= PESANAN & PEMBAYARAN ======================= */

    /** Pesanan berhasil dibuat -> lampiran Surat Pemesanan (PDF) */
    public static function pesananDibuat(Pesanan $pesanan): void
    {
        self::aman('pesanan dibuat '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail']);
            $lampiran = self::lampiran(fn () => DokumenPesanan::pastikanSurat($pesanan), 'Surat-Pemesanan-'.$pesanan->nomor.'.pdf');

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Pesanan '.$pesanan->nomor.' berhasil dibuat',
                judul: 'Pesanan Anda sudah kami terima',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Terima kasih telah memesan di Segel Prima. Pesanan Anda sudah tercatat dan surat pemesanan terlampir pada email ini.',
                    'Tim kami akan meninjau pesanan dan menetapkan harga beserta faktur. Anda akan menerima email lagi setelah harga ditetapkan.',
                ],
                rincian: [
                    'Nomor pesanan' => $pesanan->nomor,
                    'Nomor surat pemesanan' => $pesanan->nomor_surat,
                    'Tanggal pesan' => $pesanan->tanggal_pesan->translatedFormat('d F Y'),
                    'Produk' => self::daftarProduk($pesanan),
                    'Status' => $pesanan->status_pesanan,
                ],
                tombol: ['label' => 'Lihat pesanan', 'url' => route('pesanan.show', $pesanan)],
                lampiran: $lampiran,
            ));
        });
    }

    /** Admin menetapkan harga -> lampiran Faktur (PDF) */
    public static function fakturTerbit(Pesanan $pesanan): void
    {
        self::aman('faktur '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail']);
            $lampiran = self::lampiran(fn () => DokumenPesanan::pastikanFaktur($pesanan), 'Faktur-'.$pesanan->nomor_faktur.'.pdf');
            $bank = config('services.bank');

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Faktur '.$pesanan->nomor_faktur.' untuk pesanan '.$pesanan->nomor,
                judul: 'Harga pesanan sudah ditetapkan',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Harga pesanan '.$pesanan->nomor.' sudah ditetapkan. Faktur terlampir pada email ini.',
                    'Silakan transfer sesuai total faktur ke rekening di bawah, lalu unggah bukti transfer melalui halaman detail pesanan.',
                ],
                rincian: [
                    'Nomor pesanan' => $pesanan->nomor,
                    'Nomor faktur' => (string) $pesanan->nomor_faktur,
                    'Total tagihan' => self::rupiah($pesanan->hitungTotal()),
                    'Bank' => (string) ($bank['nama'] ?? '-'),
                    'Nomor rekening' => (string) ($bank['nomor_rekening'] ?? '-'),
                    'Atas nama' => (string) ($bank['atas_nama'] ?? '-'),
                ],
                tombol: ['label' => 'Unggah bukti transfer', 'url' => route('pembayaran.form', $pesanan)],
                lampiran: $lampiran,
            ));
        });
    }

    /** Admin menyetujui bukti transfer -> status Diproses */
    public static function pembayaranDikonfirmasi(Pesanan $pesanan): void
    {
        self::aman('pembayaran dikonfirmasi '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail']);

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Pembayaran pesanan '.$pesanan->nomor.' dikonfirmasi',
                judul: 'Pembayaran Anda sudah dikonfirmasi',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Bukti transfer untuk pesanan '.$pesanan->nomor.' sudah kami periksa dan pembayaran dinyatakan diterima.',
                    'Pesanan Anda sekarang sedang diproses. Kami akan mengirim email lagi saat pesanan dikirim.',
                ],
                rincian: [
                    'Nomor pesanan' => $pesanan->nomor,
                    'Nomor faktur' => (string) ($pesanan->nomor_faktur ?? '-'),
                    'Total dibayar' => self::rupiah($pesanan->hitungTotal()),
                    'Status' => Pesanan::DIPROSES,
                ],
                tombol: ['label' => 'Lihat pesanan', 'url' => route('pesanan.show', $pesanan)],
            ));
        });
    }

    /** Admin menolak bukti transfer -> berisi alasan penolakan */
    public static function pembayaranDitolak(Pesanan $pesanan): void
    {
        self::aman('pembayaran ditolak '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail']);

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Pembayaran pesanan '.$pesanan->nomor.' ditolak',
                judul: 'Bukti transfer ditolak',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Mohon maaf, bukti transfer untuk pesanan '.$pesanan->nomor.' belum dapat kami terima dengan alasan berikut:',
                ],
                kotak: (string) $pesanan->catatan_verifikasi,
                rincian: [
                    'Nomor pesanan' => $pesanan->nomor,
                    'Total tagihan' => self::rupiah($pesanan->hitungTotal()),
                    'Status' => Pesanan::PEMBAYARAN_DITOLAK,
                ],
                tombol: ['label' => 'Unggah ulang bukti transfer', 'url' => route('pembayaran.form', $pesanan)],
                catatanBawah: 'Silakan periksa kembali transfer Anda lalu unggah ulang bukti transfer yang benar. Bila ingin membatalkan pesanan, Anda dapat melakukannya dari halaman detail pesanan.',
            ));
        });
    }

    /** Pesanan dikirim oleh kurir internal Segel Prima (tanpa nomor resi) */
    public static function pesananDikirim(Pesanan $pesanan): void
    {
        self::aman('pesanan dikirim '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail', 'pengiriman']);
            $kirim = $pesanan->pengiriman;

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Pesanan '.$pesanan->nomor.' sedang dikirim',
                judul: 'Pesanan Anda sedang dalam perjalanan',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Pesanan '.$pesanan->nomor.' sudah dikirim oleh kurir internal Segel Prima ke alamat pengiriman Anda.',
                    'Kami akan mengirim email lagi saat pesanan sudah sampai.',
                ],
                rincian: array_filter([
                    'Nomor pesanan' => $pesanan->nomor,
                    'Pengantar' => 'Kurir Internal Segel Prima',
                    'Tanggal kirim' => $kirim?->tanggal_kirim?->translatedFormat('d F Y'),
                    'Alamat pengiriman' => $pesanan->alamat_pengiriman,
                    'Status' => Pesanan::DIKIRIM,
                ]),
                tombol: ['label' => 'Lihat pesanan', 'url' => route('pesanan.show', $pesanan)],
            ));
        });
    }

    /** Pesanan sudah sampai (status Diterima) */
    public static function pesananSampai(Pesanan $pesanan): void
    {
        self::aman('pesanan sampai '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail', 'pengiriman']);
            $kirim = $pesanan->pengiriman;

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Pesanan '.$pesanan->nomor.' sudah sampai',
                judul: 'Pesanan Anda sudah sampai',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Pesanan '.$pesanan->nomor.' sudah sampai di alamat tujuan.',
                    'Mohon periksa barang yang diterima. Bila sudah sesuai, tekan "Pesanan selesai" pada halaman detail pesanan. Bila ada kendala, Anda dapat mengajukan komplain.',
                ],
                rincian: array_filter([
                    'Nomor pesanan' => $pesanan->nomor,
                    'Tanggal diterima' => $kirim?->tanggal_terima?->translatedFormat('d F Y'),
                    'Status' => Pesanan::DITERIMA,
                ]),
                tombol: ['label' => 'Buka pesanan', 'url' => route('pesanan.show', $pesanan)],
            ));
        });
    }

    /** Dana pesanan yang dibatalkan setelah dibayar sudah dikembalikan */
    public static function danaDikembalikan(Pesanan $pesanan): void
    {
        self::aman('dana dikembalikan '.$pesanan->nomor, function () use ($pesanan) {
            $pesanan->loadMissing(['klien', 'detail']);

            self::kirim($pesanan->klien, new PesanEmail(
                subjek: 'Dana pesanan '.$pesanan->nomor.' sudah dikembalikan',
                judul: 'Dana sudah dikembalikan',
                sapaan: self::sapaan($pesanan->klien),
                paragraf: [
                    'Dana untuk pesanan '.$pesanan->nomor.' yang dibatalkan sudah kami kembalikan. Silakan cek rekening Anda.',
                ],
                rincian: array_filter([
                    'Nomor pesanan' => $pesanan->nomor,
                    'Jumlah' => self::rupiah($pesanan->hitungTotal()),
                    'Tanggal pengembalian' => $pesanan->tanggal_refund?->translatedFormat('d F Y H.i'),
                    'Keterangan' => $pesanan->keterangan_refund,
                ]),
                tombol: ['label' => 'Lihat pesanan', 'url' => route('pesanan.show', $pesanan)],
            ));
        });
    }

    /* ======================= KOMPLAIN ======================= */

    public static function komplainDiajukan(Komplain $komplain): void
    {
        self::aman('komplain diajukan '.$komplain->nomor, function () use ($komplain) {
            $komplain->loadMissing('pesanan.klien');

            self::kirim($komplain->pesanan->klien, new PesanEmail(
                subjek: 'Komplain '.$komplain->nomor.' sudah kami terima',
                judul: 'Komplain Anda sudah kami terima',
                sapaan: self::sapaan($komplain->pesanan->klien),
                paragraf: [
                    'Terima kasih telah menyampaikan komplain. Tim kami akan meninjau dan membalasnya secepatnya. Anda akan menerima email saat komplain dibalas.',
                ],
                kotak: (string) $komplain->deskripsi,
                rincian: [
                    'Nomor komplain' => $komplain->nomor,
                    'Pesanan' => $komplain->pesanan->nomor,
                    'Alasan' => (string) $komplain->alasan_komplain,
                    'Tanggal' => $komplain->tanggal_komplain->translatedFormat('d F Y H.i'),
                    'Status' => (string) $komplain->status_komplain,
                ],
                tombol: ['label' => 'Lihat status komplain', 'url' => route('komplain.index', ['lihat' => $komplain->id_komplain])],
            ));
        });
    }

    /**
     * Komplain ditanggapi / diperbarui Admin (diproses, ditolak, refund, kirim ulang, selesai).
     * $judul & $paragraf opsional; $kotak = keterangan dari Admin.
     */
    public static function komplainDibalas(Komplain $komplain, ?string $judul = null, ?string $paragraf = null, ?string $kotak = null): void
    {
        self::aman('komplain dibalas '.$komplain->nomor, function () use ($komplain, $judul, $paragraf, $kotak) {
            $komplain->loadMissing('pesanan.klien');

            $rincian = [
                'Nomor komplain' => $komplain->nomor,
                'Pesanan' => $komplain->pesanan->nomor,
                'Alasan' => (string) $komplain->alasan_komplain,
                'Status komplain' => (string) $komplain->status_komplain,
            ];
            if ($komplain->teks_solusi) {
                $rincian['Penyelesaian'] = $komplain->teks_solusi;
            }
            if ($komplain->solusi === Komplain::SOLUSI_REFUND && $komplain->nominal_refund) {
                $rincian['Dana dikembalikan'] = self::rupiah((float) $komplain->nominal_refund);
            }

            self::kirim($komplain->pesanan->klien, new PesanEmail(
                subjek: ($judul ?? 'Komplain '.$komplain->nomor.' sudah dibalas'),
                judul: $judul ?? 'Tanggapan untuk komplain Anda',
                sapaan: self::sapaan($komplain->pesanan->klien),
                paragraf: [
                    $paragraf ?? 'Admin Segel Prima sudah membalas komplain '.$komplain->nomor.' untuk pesanan '.$komplain->pesanan->nomor.'. Berikut tanggapannya:',
                ],
                kotak: (string) ($kotak ?? $komplain->tanggapan_admin),
                rincian: $rincian,
                tombol: ['label' => 'Lihat komplain', 'url' => route('komplain.index', ['lihat' => $komplain->id_komplain])],
            ));
        });
    }

    /* ======================= AKUN ======================= */

    /** Tautan verifikasi email (berlaku 24 jam, ditandatangani sehingga tidak bisa dipalsukan) */
    public static function verifikasiEmail(Klien $klien): bool
    {
        return self::aman('verifikasi email klien #'.$klien->id_klien, function () use ($klien) {
            $url = URL::temporarySignedRoute('verifikasi.email', now()->addHours(24), [
                'id' => $klien->id_klien,
                'hash' => sha1($klien->email),
            ]);

            self::kirim($klien, new PesanEmail(
                subjek: 'Verifikasi email akun Segel Prima',
                judul: 'Verifikasi alamat email Anda',
                sapaan: self::sapaan($klien),
                paragraf: [
                    'Terima kasih telah mendaftar di Segel Prima. Klik tombol di bawah untuk memverifikasi alamat email Anda.',
                    'Setelah email terverifikasi, Anda dapat membuat pesanan. Surat pemesanan, faktur, dan pemberitahuan lain juga akan dikirim ke email ini.',
                ],
                tombol: ['label' => 'Verifikasi email', 'url' => $url],
                catatanBawah: 'Tautan berlaku 24 jam. Bila Anda tidak merasa mendaftar di Segel Prima, abaikan email ini.',
            ));
        });
    }

    public static function resetPassword(Klien $klien, string $token): bool
    {
        return self::aman('reset password klien #'.$klien->id_klien, function () use ($klien, $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $klien->email]);
            $menit = (int) config('auth.passwords.klien.expire', 60);

            self::kirim($klien, new PesanEmail(
                subjek: 'Atur ulang kata sandi akun Segel Prima',
                judul: 'Atur ulang kata sandi',
                sapaan: self::sapaan($klien),
                paragraf: [
                    'Kami menerima permintaan untuk mengatur ulang kata sandi akun Segel Prima Anda. Klik tombol di bawah untuk membuat kata sandi baru.',
                ],
                tombol: ['label' => 'Atur ulang kata sandi', 'url' => $url],
                catatanBawah: 'Tautan berlaku '.$menit.' menit. Bila Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini; kata sandi Anda tidak berubah.',
            ));
        });
    }

    /* ======================= HELPER ======================= */

    /** Menjalankan pengiriman tanpa pernah melempar error ke proses utama. Mengembalikan true bila berhasil. */
    private static function aman(string $konteks, callable $kirim): bool
    {
        try {
            $kirim();

            return true;
        } catch (\Throwable $e) {
            Log::error('[EMAIL GAGAL] '.$konteks.': '.$e->getMessage());
            report($e);

            return false;
        }
    }

    private static function kirim(?Klien $klien, PesanEmail $email): void
    {
        if (! $klien || ! filter_var($klien->email, FILTER_VALIDATE_EMAIL) || Str::endsWith($klien->email, '@segelprima.invalid')) {
            return; // akun sudah dihapus / email tidak valid: tidak ada yang perlu dikirimi
        }

        Mail::to($klien->email, $klien->contact_person ?: $klien->nama_perusahaan)->send($email);
    }

    /** Lampiran PDF; bila PDF gagal dibuat, email tetap dikirim tanpa lampiran */
    private static function lampiran(callable $path, string $nama): array
    {
        try {
            return [['path' => $path(), 'nama' => $nama]];
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    private static function sapaan(?Klien $klien): string
    {
        $nama = $klien?->contact_person ?: $klien?->nama_perusahaan;

        return 'Yth. '.($nama ?: 'Pelanggan Segel Prima').($klien?->contact_person ? ' ('.$klien->nama_perusahaan.')' : '').',';
    }

    private static function daftarProduk(Pesanan $pesanan): string
    {
        return $pesanan->detail
            ->map(fn ($d) => ($d->nama_produk ?? 'Produk').' × '.number_format($d->jumlah_order, 0, ',', '.').' pcs')
            ->join('; ');
    }

    private static function rupiah(float $angka): string
    {
        return 'Rp '.number_format($angka, 0, ',', '.');
    }
}
