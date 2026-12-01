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
            @php
                $jenisLama = old('jenis_identitas');
                $digitLama = preg_replace('/\D+/', '', (string) old('npwp_nib'));
            @endphp
            <div class="field">
                <label for="jenis_identitas">NPWP / NIB</label>
                <select id="jenis_identitas" name="jenis_identitas" required data-pilih-identitas>
                    <option value="" disabled @selected(! $jenisLama)>Pilih NPWP atau NIB…</option>
                    <option value="npwp" @selected($jenisLama === 'npwp')>NPWP</option>
                    <option value="nib" @selected($jenisLama === 'nib')>NIB</option>
                </select>
                @error('jenis_identitas')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        {{-- NPWP: 15 kotak angka berformat 00.000.000.0-000.000; NIB: satu isian biasa --}}
        <div class="field" data-isian-identitas="npwp" @if ($jenisLama !== 'npwp') hidden @endif>
            <label>Nomor NPWP</label>
            <div class="kotak-npwp" data-npwp-kotak>
                @foreach ([2, 3, 3, 1, 3, 3] as $g => $jumlah)
                    @if ($g > 0)<span class="pemisah" aria-hidden="true">{{ $g === 4 ? '-' : '.' }}</span>@endif
                    @for ($i = 0; $i < $jumlah; $i++)
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Digit NPWP">
                    @endfor
                @endforeach
            </div>
            <input type="hidden" name="npwp_nib" value="{{ $jenisLama === 'npwp' ? $digitLama : '' }}" data-npwp-nilai @disabled($jenisLama !== 'npwp')>
            @if ($jenisLama === 'npwp') @error('npwp_nib')<div class="error">{{ $message }}</div>@enderror @endif
        </div>
        <div class="field" data-isian-identitas="nib" @if ($jenisLama !== 'nib') hidden @endif>
            <label for="nomor_nib">Nomor NIB</label>
            <input type="text" id="nomor_nib" name="npwp_nib" value="{{ $jenisLama === 'nib' ? $digitLama : '' }}" placeholder="1234567890123" maxlength="13"
                   inputmode="numeric" @disabled($jenisLama !== 'nib')>
            @if ($jenisLama === 'nib') @error('npwp_nib')<div class="error">{{ $message }}</div>@enderror @endif
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="contact_person">Contact person</label>
                <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" placeholder="Nama penanggung jawab" maxlength="100" required>
                @error('contact_person')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="nomor_telepon">Nomor telepon</label>
                @include('partials.input-telepon', ['nilai' => ''])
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
                   minlength="10" maxlength="500" required autocomplete="off" data-saran-alamat>
            @error('alamat_lengkap')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="patokan_alamat">Detail / patokan alamat <span class="muted">(opsional)</span></label>
            <input type="text" id="patokan_alamat" name="patokan_alamat" value="{{ old('patokan_alamat') }}" maxlength="255"
                   placeholder="Mis. gedung biru sebelah minimarket, gudang belakang, lantai 2">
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
