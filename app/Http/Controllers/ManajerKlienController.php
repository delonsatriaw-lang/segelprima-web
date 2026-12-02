<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Klien;
use App\Models\Notifikasi;
use App\Rules\NomorTelepon;
use App\Rules\NpwpNib;
use App\Services\EmailKlien;
use App\Services\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as AturanPassword;

/**
 * ManajerKlien (class diagram): +registrasi() +login() +logout()  (+ hapusAkun())
 *  + verifikasiEmail() / kirimUlangVerifikasi(): Klien wajib memverifikasi email sebelum membuat pesanan
 *  + kirimTautanReset() / resetPassword(): lupa kata sandi lewat email
 * Halaman: MenuAutentikasiKlien (tampilRegistrasi, tampilLogin, tampilKonfirmasiLogout)
 * Halaman login ini khusus Klien; Admin memakai /admin/login (ManajerAdminController).
 */
class ManajerKlienController extends Controller
{
    public function tampilRegistrasi()
    {
        return view('auth.registrasi');
    }

    public function registrasi(Request $request)
    {
        $data = $request->validate([
            'nama_perusahaan' => 'required|string|max:100',
            'jenis_identitas' => 'required|in:npwp,nib',
            'npwp_nib' => ['required', 'string', 'max:32', new NpwpNib, function ($atribut, $nilai, $gagal) use ($request) {
                $digit = strlen(NpwpNib::angka((string) $nilai));
                if ($request->input('jenis_identitas') === 'npwp' && $digit !== 15) {
                    $gagal('NPWP harus 15 digit. Saat ini terisi '.$digit.' digit.');
                } elseif ($request->input('jenis_identitas') === 'nib' && $digit !== 13) {
                    $gagal('NIB harus 13 digit. Saat ini terisi '.$digit.' digit.');
                }
            }],
            'contact_person' => 'required|string|max:100',
            'nomor_telepon' => ['required', 'string', 'max:20', new NomorTelepon],
            'email' => 'required|email|max:100|unique:klien,email|unique:admin,email',
            'alamat_lengkap' => 'required|string|min:10|max:500',
            'patokan_alamat' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'alamat_lengkap.min' => 'Alamat lengkap terlalu singkat. Tulis nama jalan, nomor, kota, dan kode pos.',
        ], [
            'jenis_identitas' => 'Jenis identitas usaha',
            'npwp_nib' => 'NPWP / NIB',
            'nomor_telepon' => 'Nomor telepon',
            'alamat_lengkap' => 'Alamat lengkap',
            'patokan_alamat' => 'Detail / patokan alamat',
        ]);
        unset($data['jenis_identitas']);

        // Disimpan dalam format rapi
        $data['npwp_nib'] = NpwpNib::rapikan($data['npwp_nib']);
        $data['nomor_telepon'] = NomorTelepon::rapikan($data['nomor_telepon']);
        $data['patokan_alamat'] = trim((string) ($data['patokan_alamat'] ?? '')) ?: null;
        $data['password'] = Hash::make($data['password']);
        $klien = Klien::create($data);

        Notifikasi::kirimAdmin('klien_baru', 'Klien baru terdaftar',
            $klien->nama_perusahaan.' ('.$klien->email.') baru saja membuat akun.',
            route('admin.dashboard', [], false));

        // Email verifikasi (gagal kirim tidak menggagalkan registrasi; Klien bisa klik "Kirim ulang" setelah masuk)
        $terkirim = EmailKlien::verifikasiEmail($klien);

        // Setelah daftar TIDAK langsung masuk: Klien diarahkan ke halaman Masuk untuk login dengan akun barunya
        return redirect()->route('login')
            ->withInput(['email' => $klien->email])
            ->with('success', $terkirim
                ? 'Registrasi berhasil. Silakan masuk dengan email dan kata sandi Anda. Kami juga sudah mengirim tautan verifikasi ke '.$klien->email.'; verifikasi email agar dapat membuat pesanan.'
                : 'Registrasi berhasil. Silakan masuk dengan email dan kata sandi Anda. Email verifikasi belum terkirim; setelah masuk, klik "Kirim ulang email verifikasi" agar dapat membuat pesanan.');
    }

    /* ======================= VERIFIKASI EMAIL ======================= */

    /** Tautan dari email (bertanda tangan & berlaku 24 jam). Bisa dibuka tanpa login, mis. dari HP. */
    public function verifikasiEmail(Request $request, int $id, string $hash)
    {
        $klien = Klien::find($id);

        if (! $klien || ! hash_equals(sha1($klien->email), $hash)) {
            return redirect()->route(auth('klien')->check() ? 'beranda' : 'login')
                ->with('error', 'Tautan verifikasi tidak valid. Silakan minta kirim ulang email verifikasi.');
        }

        if (! $klien->sudahVerifikasiEmail()) {
            $klien->forceFill(['email_verified_at' => now()])->save();
        }

        $pesan = 'Email '.$klien->email.' berhasil diverifikasi. Sekarang Anda dapat membuat pesanan.';

        return auth('klien')->check()
            ? redirect()->route('beranda')->with('success', $pesan)
            : redirect()->route('login')->with('success', $pesan.' Silakan masuk.');
    }

    public function kirimUlangVerifikasi(Request $request)
    {
        $klien = $request->user('klien');

        if ($klien->sudahVerifikasiEmail()) {
            return back()->with('success', 'Email Anda sudah terverifikasi.');
        }

        return EmailKlien::verifikasiEmail($klien)
            ? back()->with('success', 'Email verifikasi sudah dikirim ulang ke '.$klien->email.'. Periksa juga folder Spam.')
            : back()->with('error', 'Email verifikasi gagal dikirim. Coba lagi beberapa saat lagi atau hubungi admin Segel Prima.');
    }

    /* ======================= LUPA KATA SANDI ======================= */

    public function tampilLupaPassword()
    {
        return view('auth.lupa-password');
    }

    /** Mengirim tautan reset ke email Klien. Pesan selalu sama agar tidak membocorkan email mana yang terdaftar. */
    public function kirimTautanReset(Request $request)
    {
        $request->validate(['email' => 'required|email'], [], ['email' => 'Email']);

        $status = Password::broker('klien')->sendResetLink(
            ['email' => trim($request->input('email'))],
            function (Klien $klien, string $token) {
                EmailKlien::resetPassword($klien, $token);
            }
        );

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => 'Tunggu sebentar sebelum meminta tautan baru.']);
        }

        return back()->with('success', 'Jika email tersebut terdaftar, tautan untuk mengatur ulang kata sandi sudah kami kirim. Periksa kotak masuk dan folder Spam.');
    }

    public function tampilResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'string', 'confirmed', AturanPassword::min(8)],
        ], [], ['password' => 'Kata sandi baru']);

        $status = Password::broker('klien')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Klien $klien, string $password) {
                // Membuka tautan dari email = membuktikan email miliknya, sekaligus dianggap terverifikasi
                $klien->forceFill([
                    'password' => Hash::make($password),
                    'email_verified_at' => $klien->email_verified_at ?? now(),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => match ($status) {
            Password::INVALID_TOKEN => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            Password::INVALID_USER => 'Email tidak terdaftar sebagai akun Klien.',
            default => 'Kata sandi gagal diubah. Silakan coba lagi.',
        }]);
    }

    public function tampilLogin()
    {
        return view('auth.login');
    }

    /** Login klien: hanya tabel klien. Admin masuk lewat /admin/login. */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $klien = Klien::where('email', trim($request->input('email')))->first();
        if ($klien && Hash::check($request->input('password'), $klien->password)) {
            Auth::guard('klien')->login($klien);
            $request->session()->regenerate();

            return redirect()->intended(route('beranda'));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Email atau kata sandi salah.']);
    }

    /** Halaman "Akun saya": data perusahaan + tombol hapus akun */
    public function tampilAkun(Request $request)
    {
        return view('klien.akun', ['klien' => $request->user('klien')]);
    }

    /**
     * Ubah data akun (terbatas). Klien hanya boleh mengubah data operasional: contact person, nomor telepon,
     * alamat, dan patokan alamat. Nama perusahaan, NPWP/NIB, dan email dikunci karena tercetak di faktur &
     * surat pemesanan (diambil langsung dari data akun) dan menjadi identitas login.
     */
    public function tampilUbahAkun(Request $request)
    {
        return view('klien.akun-ubah', ['klien' => $request->user('klien')]);
    }

    public function ubahAkun(Request $request)
    {
        $klien = $request->user('klien');
        $data = $request->validate([
            'contact_person' => 'required|string|max:100',
            'nomor_telepon' => ['required', 'string', 'max:20', new NomorTelepon],
            'alamat_lengkap' => 'required|string|min:10|max:500',
            'patokan_alamat' => 'nullable|string|max:255',
        ], [
            'alamat_lengkap.min' => 'Alamat lengkap terlalu singkat. Tulis nama jalan, nomor, kota, dan kode pos.',
        ], [
            'contact_person' => 'Contact person',
            'nomor_telepon' => 'Nomor telepon',
            'alamat_lengkap' => 'Alamat lengkap',
            'patokan_alamat' => 'Detail / patokan alamat',
        ]);

        $data['nomor_telepon'] = NomorTelepon::rapikan($data['nomor_telepon']);
        $data['patokan_alamat'] = trim((string) ($data['patokan_alamat'] ?? '')) ?: null;

        $label = ['contact_person' => 'Contact person', 'nomor_telepon' => 'Nomor telepon', 'alamat_lengkap' => 'Alamat', 'patokan_alamat' => 'Patokan alamat'];
        $klien->fill($data);
        $berubah = array_values(array_map(fn ($k) => $label[$k], array_keys(array_intersect_key($klien->getDirty(), $label))));

        if ($berubah === []) {
            return redirect()->route('akun')->with('success', 'Tidak ada data yang berubah.');
        }

        $klien->save();

        // Admin diberi tahu agar tetap mengetahui perubahan data klien
        Notifikasi::kirimAdmin('akun_diubah', 'Data klien diperbarui',
            $klien->nama_perusahaan.' mengubah '.strtolower(implode(', ', $berubah)).'.',
            route('admin.dashboard', [], false));

        return redirect()->route('akun')->with('success', 'Data akun berhasil diperbarui. Alamat baru dipakai sebagai alamat bawaan untuk pesanan berikutnya; pesanan yang sudah dibuat tidak berubah.');
    }

    /** Ganti kata sandi dari halaman akun (harus memasukkan kata sandi saat ini) */
    public function ubahPassword(Request $request)
    {
        $klien = $request->user('klien');
        $request->validate([
            'password_lama' => 'required|string',
            'password' => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ], [
            'password_lama' => 'Kata sandi saat ini',
            'password' => 'Kata sandi baru',
        ]);

        if (! Hash::check($request->input('password_lama'), $klien->password)) {
            return back()->withErrors(['password_lama' => 'Kata sandi saat ini salah.']);
        }

        $klien->update(['password' => Hash::make($request->input('password'))]);
        // Sesi lain (perangkat lain) dikeluarkan setelah kata sandi diganti
        auth('klien')->logoutOtherDevices($request->input('password'));

        return redirect()->route('akun')->with('success', 'Kata sandi berhasil diganti.');
    }

    public function tampilKonfirmasiHapusAkun(Request $request)
    {
        $klien = $request->user('klien');

        return view('klien.hapus-akun', [
            'klien' => $klien,
            'penghalang' => $klien->penghalangHapusAkun(),
            'punyaRiwayat' => $klien->pesanan()->exists(),
        ]);
    }

    /**
     * hapusAkun(): klien menghapus akunnya sendiri (wajib memasukkan kata sandi).
     * Tanpa riwayat pesanan -> dihapus permanen. Dengan riwayat -> tidak bisa masuk lagi, data transaksi tetap disimpan.
     */
    public function hapusAkun(Request $request)
    {
        $klien = $request->user('klien');

        $request->validate([
            'password' => ['required', 'string'],
            'konfirmasi' => ['accepted'],
        ], [
            'password.required' => 'Masukkan kata sandi Anda untuk melanjutkan.',
            'konfirmasi.accepted' => 'Centang kotak persetujuan untuk menghapus akun.',
        ]);

        if (! Hash::check($request->input('password'), $klien->password)) {
            return back()->withErrors(['password' => 'Kata sandi salah.']);
        }

        if ($klien->penghalangHapusAkun()) {
            return redirect()->route('akun.hapus.konfirmasi')
                ->with('error', 'Akun belum bisa dihapus. Selesaikan dulu hal yang tercantum di bawah.');
        }

        $nama = $klien->nama_perusahaan;
        $dihapusPermanen = $klien->hapusAkun();

        Notifikasi::kirimAdmin('akun_dihapus', 'Akun klien dihapus',
            $nama.' menghapus akunnya'.($dihapusPermanen ? '.' : ' (riwayat pesanan tetap disimpan).'),
            route('admin.dashboard', [], false));

        Auth::guard('klien')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('success', 'Akun Anda sudah dihapus. Terima kasih telah menggunakan Segel Prima.');
    }

    public function tampilKonfirmasiLogout()
    {
        return view('auth.logout', [
            'isAdmin' => Auth::guard('admin')->check(),
        ]);
    }

    public function logout(Request $request)
    {
        $keAdmin = Auth::guard('admin')->check();

        // Keranjang klien ikut disimpan kembali ke session baru agar "tetap tersimpan"
        $keranjang = Keranjang::isi();

        Auth::guard('admin')->logout();
        Auth::guard('klien')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($keranjang) {
            session(['keranjang' => $keranjang]);
        }

        return redirect()->route($keAdmin ? 'admin.login' : 'login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
