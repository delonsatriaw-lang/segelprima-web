@extends('layouts.klien')
@section('title', 'Ubah Data Akun')

@php $tanpaDaftarError = true; @endphp

@section('content')
    <a href="{{ route('akun') }}" class="tautan" style="display:inline-block;margin-bottom:10px">&larr; Kembali ke Akun saya</a>
    <h1 class="judul-halaman">Ubah data akun</h1>
    <p class="sub-halaman">Perbarui data kontak dan alamat, atau ganti kata sandi Anda.</p>

    <div class="card">
        <h3 class="card-title">Data kontak &amp; alamat</h3>
        <form method="POST" action="{{ route('akun.update') }}" novalidate>
            @csrf
            @method('PUT')
            <div class="grid-2">
                <div class="field">
                    <label for="contact_person">Contact person</label>
                    <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $klien->contact_person) }}" maxlength="100" required>
                    @error('contact_person')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="nomor_telepon">Nomor telepon</label>
                    <input type="tel" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon', $klien->nomor_telepon) }}" maxlength="20" inputmode="tel" required>
                    <div class="hint">10–13 digit, diawali 08 / 0 kode area / +62.</div>
                    @error('nomor_telepon')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="field">
                <label for="alamat_lengkap">Alamat lengkap</label>
                <input type="text" id="alamat_lengkap" name="alamat_lengkap" value="{{ old('alamat_lengkap', $klien->alamat_lengkap) }}" minlength="10" maxlength="500" required>
                <div class="hint">Dipakai sebagai alamat bawaan saat checkout. Pengiriman hanya melayani wilayah Jabodetabek.</div>
                @error('alamat_lengkap')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="patokan_alamat">Detail / patokan alamat <span class="muted">(opsional)</span></label>
                <input type="text" id="patokan_alamat" name="patokan_alamat" value="{{ old('patokan_alamat', $klien->patokan_alamat) }}" maxlength="255"
                       placeholder="Mis. gedung biru sebelah minimarket, gudang belakang, lantai 2">
                @error('patokan_alamat')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="info-kunci">
                <strong>Data yang tidak dapat diubah sendiri</strong>
                <div class="grid-2" style="margin-top:8px">
                    <div class="info-kv"><div class="k">Nama perusahaan</div><div class="v">{{ $klien->nama_perusahaan }}</div></div>
                    <div class="info-kv"><div class="k">NPWP / NIB</div><div class="v">{{ $klien->npwp_nib }}</div></div>
                    <div class="info-kv"><div class="k">Email</div><div class="v" style="overflow-wrap:anywhere">{{ $klien->email }}</div></div>
                </div>
                <p class="small muted" style="margin:6px 0 0">
                    Data ini tercetak di faktur dan surat pemesanan, sehingga tidak dapat diubah sendiri. Bila ada yang salah, hubungi kami via
                    <a href="{{ \App\Services\WhatsApp::tautan('Halo ELID, saya ingin memperbaiki data perusahaan pada akun '.$klien->email.'.') }}" target="_blank" rel="noopener" class="tautan">WhatsApp</a>.
                </p>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:16px">Simpan perubahan</button>
        </form>
    </div>

    <div class="card" style="margin-top:24px">
        <h3 class="card-title">Ganti kata sandi</h3>
        <form method="POST" action="{{ route('akun.password') }}" novalidate style="max-width:640px">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="password_lama">Kata sandi saat ini</label>
                <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required>
                @error('password_lama')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Kata sandi baru</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Ganti kata sandi</button>
        </form>
    </div>
@endsection
