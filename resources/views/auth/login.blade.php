@extends('layouts.auth')
@section('title', 'Masuk')
@section('kiri-judul', 'Masuk ke akun ELID')
@section('kiri-sub', 'Semua pesanan Anda dalam satu tempat.')
@section('kiri-poin')
    <li>Pantau pesanan dan pembayaran</li>
    <li>Tanya chatbot kapan saja</li>
    <li>Unduh laporan dan riwayat</li>
@endsection

@section('content')
    <h2>Selamat datang kembali</h2>
    <p class="sub">Masuk dengan akun perusahaan Anda.</p>

    @include('partials.alert')

    <form method="POST" action="{{ route('login.proses') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id" required autofocus>
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
        </div>
        <div class="baris-lupa">
            <span class="muted">Belum bisa masuk?</span>
            <a href="#" data-toggle="#infoLupa">Lupa kata sandi?</a>
        </div>
        <div id="infoLupa" class="alert alert-kuning hidden" data-kelas="hidden" style="margin-top:-30px">
            Silakan hubungi admin ELID melalui email atau telepon perusahaan untuk mengatur ulang kata sandi.
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
    </form>

    <p class="bawah">Belum punya akun? <a href="{{ route('registrasi') }}">Daftar sebagai Klien</a></p>
@endsection
