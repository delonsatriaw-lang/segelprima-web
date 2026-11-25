@extends('layouts.auth')
@section('title', 'Lupa kata sandi')
@section('kiri-judul', 'Lupa kata sandi?')
@section('kiri-sub', 'Atur ulang lewat email perusahaan Anda.')
@section('kiri-poin')
    <li>Masukkan email akun Klien</li>
    <li>Buka tautan yang kami kirim</li>
    <li>Buat kata sandi baru</li>
@endsection

@section('content')
    <h2>Lupa kata sandi</h2>
    <p class="sub">Masukkan email yang terdaftar. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

    @include('partials.alert', ['tanpaDaftarError' => true])

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Kirim tautan atur ulang</button>
    </form>

    <p class="bawah">Sudah ingat kata sandi? <a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
