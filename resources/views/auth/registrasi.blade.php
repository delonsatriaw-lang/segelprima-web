@extends('layouts.auth')
@section('title', 'Daftar sebagai Klien')
@section('kiri-judul', 'Cetak lebih mudah')
@section('kiri-sub', 'Daftar sekali, pesan kapan saja.')
@section('kiri-poin')
    <li>Pilihan seal sesuai kebutuhan</li>
    <li>Harga transparan</li>
    <li>Pemesanan tanpa chat berulang</li>
@endsection

@section('content')
    <h2>Daftar sebagai Klien</h2>
    <p class="sub">Buat akun perusahaan untuk mulai memesan.</p>

    @include('partials.alert', ['tanpaDaftarError' => true])

    <form method="POST" action="{{ route('registrasi.simpan') }}">
        @csrf
        <div class="grid-2">
            <div class="field">
                <label for="nama_perusahaan">Nama perusahaan</label>
                <input type="text" id="nama_perusahaan" name="nama_perusahaan" value="{{ old('nama_perusahaan') }}" placeholder="PT Sinar Botol Nusantara" maxlength="100" required>
                @error('nama_perusahaan')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="npwp_nib">NPWP / NIB</label>
                <input type="text" id="npwp_nib" name="npwp_nib" value="{{ old('npwp_nib') }}" placeholder="01.234.567.8-901.000" maxlength="24"
                       inputmode="numeric" required>
                <div class="hint">NPWP 15 digit (01.234.567.8-901.000), NPWP 16 digit, atau NIB 13 digit.</div>
                @error('npwp_nib')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="contact_person">Contact person</label>
                <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" placeholder="Nama penanggung jawab" maxlength="100" required>
                @error('contact_person')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="nomor_telepon">Nomor telepon</label>
                <input type="tel" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon') }}" placeholder="081234567890" maxlength="20"
                       inputmode="tel" required>
                <div class="hint">10–13 digit, diawali 08 / 0 kode area / +62.</div>
                @error('nomor_telepon')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id" maxlength="100" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="alamat_lengkap">Alamat lengkap</label>
            <input type="text" id="alamat_lengkap" name="alamat_lengkap" value="{{ old('alamat_lengkap') }}" placeholder="Jl. Industri Raya No. 12, Tangerang, Banten 15710"
                   minlength="10" maxlength="500" required>
            @error('alamat_lengkap')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="patokan_alamat">Detail / patokan alamat <span class="muted">(opsional)</span></label>
            <input type="text" id="patokan_alamat" name="patokan_alamat" value="{{ old('patokan_alamat') }}" maxlength="255"
                   placeholder="Mis. gedung biru sebelah minimarket, gudang belakang, lantai 2">
            <div class="hint">Membantu kurir menemukan lokasi Anda.</div>
            @error('patokan_alamat')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="password">Kata sandi</label>
                <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required>
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Konfirmasi kata sandi</label>
                <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">Daftar</button>
    </form>

    <p class="bawah">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
