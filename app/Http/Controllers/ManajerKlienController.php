<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Klien;
use App\Services\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * ManajerKlien (class diagram): +registrasi() +login() +logout()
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
            'npwp_nib' => 'required|string|max:32',
            'contact_person' => 'required|string|max:100',
            'nomor_telepon' => 'required|string|max:16',
            'email' => 'required|email|max:100|unique:klien,email|unique:admin,email',
            'alamat_lengkap' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $data['password'] = Hash::make($data['password']);
        $klien = Klien::create($data);

        Auth::guard('klien')->login($klien);
        $request->session()->regenerate();

        return redirect()->route('beranda')->with('success', 'Registrasi berhasil. Selamat datang di ELID!');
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
