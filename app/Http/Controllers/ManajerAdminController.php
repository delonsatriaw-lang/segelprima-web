<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Komplain;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * ManajerAdmin (class diagram): +login() +logout() +tampilDashboard()
 * (halaman login admin terpisah di /admin/login; logout memakai halaman bersama di ManajerKlienController)
 */
class ManajerAdminController extends Controller
{
    public function tampilLogin()
    {
        return view('auth.login-admin');
    }

    /** Login admin: hanya tabel admin. Akun klien tidak bisa masuk lewat sini. */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('email', trim($request->input('email')))->first();
        if ($admin && Hash::check($request->input('password'), $admin->password)) {
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function tampilDashboard()
    {
        $statistik = [
            // Pesanan baru: menunggu penawaran harga, menunggu pembayaran / pembayaran ditolak, atau sudah dibayar tetapi belum dikirim
            'pesanan_baru' => Pesanan::whereIn('status_pesanan', [Pesanan::MENUNGGU_PENAWARAN, Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::PEMBAYARAN_DITOLAK, Pesanan::DIPROSES])
                ->whereDoesntHave('pengiriman')->count(),
            'menunggu_penawaran' => Pesanan::where('status_pesanan', Pesanan::MENUNGGU_PENAWARAN)->count(),
            'menunggu_verifikasi' => Pesanan::where('status_pesanan', Pesanan::MENUNGGU_VERIFIKASI)->count(),
            'menunggu_refund' => Pesanan::where('status_refund', Pesanan::REFUND_MENUNGGU)->count(),
            'siap_dikirim' => Pesanan::where('status_pesanan', Pesanan::DIPROSES)->whereDoesntHave('pengiriman')->count(),
            'komplain_terbuka' => Komplain::whereIn('status_komplain', [Komplain::DIAJUKAN, Komplain::DIPROSES])->count(),
        ];

        $pesananTerbaru = Pesanan::with('klien')->orderByDesc('id_pesanan')->take(5)->get();

        // Penjualan bulan ini & grafik 6 bulan terakhir
        $terjualBulanIni = Pesanan::with('detail')
            ->whereIn('status_pesanan', Pesanan::STATUS_TERJUAL)
            ->whereBetween('tanggal_pesan', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->get();

        $grafik = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = now()->startOfMonth()->subMonths($i);
            $total = Pesanan::with('detail')
                ->whereIn('status_pesanan', Pesanan::STATUS_TERJUAL)
                ->whereBetween('tanggal_pesan', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
                ->get()->sum(fn ($p) => $p->total);
            $grafik[] = ['label' => $bulan->translatedFormat('M'), 'nilai' => $total];
        }

        return view('admin.dashboard', [
            'statistik' => $statistik,
            'pesananTerbaru' => $pesananTerbaru,
            'penjualanBulanIni' => $terjualBulanIni->sum(fn ($p) => $p->total),
            'jumlahBulanIni' => $terjualBulanIni->count(),
            'grafik' => $grafik,
        ]);
    }
}
