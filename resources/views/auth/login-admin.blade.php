@extends('layouts.auth')
@section('title', 'Masuk Admin')
@section('kiri-judul', 'Panel Admin Segel Prima')
@section('kiri-sub', 'Kelola produk, pesanan, pembayaran, dan pengiriman.')
@section('kiri-poin')
    <li>Verifikasi pesanan dan pembayaran</li>
    <li>Atur pengiriman dan komplain</li>
    <li>Unduh laporan penjualan</li>
@endsection

@section('content')
    <h2>Masuk sebagai Admin</h2>
    <p class="sub">Halaman ini khusus admin Segel Prima.</p>

    @include('partials.alert')

    <form method="POST" action="{{ route('admin.login.proses') }}">
        @csrf
        <div class="field">
            <label for="email">Email admin</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="admin@perusahaan.co.id" required autofocus>
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
    </form>
@endsection