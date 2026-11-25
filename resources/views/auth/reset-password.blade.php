@extends('layouts.auth')
@section('title', 'Atur ulang kata sandi')
@section('kiri-judul', 'Buat kata sandi baru')
@section('kiri-sub', 'Gunakan minimal 8 karakter.')
@section('kiri-poin')
    <li>Jangan gunakan kata sandi yang mudah ditebak</li>
    <li>Simpan kata sandi dengan aman</li>
    <li>Masuk kembali setelah selesai</li>
@endsection

@section('content')
    <h2>Atur ulang kata sandi</h2>
    <p class="sub">Masukkan kata sandi baru untuk akun Anda.</p>

    @include('partials.alert', ['tanpaDaftarError' => true])

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input type="password" id="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required autofocus>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan kata sandi baru</button>
    </form>

    <p class="bawah"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
