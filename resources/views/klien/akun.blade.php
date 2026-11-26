@extends('layouts.klien')
@section('title', 'Akun Saya')

@section('content')
    <h1 class="judul-halaman">Akun saya</h1>
    <p class="sub-halaman">Data perusahaan yang Anda daftarkan di ELID.</p>

    <div class="card">
        <h3 class="card-title">Data perusahaan</h3>
        <div class="grid-2">
            <div class="info-kv"><div class="k">Nama perusahaan</div><div class="v">{{ $klien->nama_perusahaan }}</div></div>
            <div class="info-kv"><div class="k">NPWP / NIB</div><div class="v">{{ $klien->npwp_nib }}</div></div>
            <div class="info-kv"><div class="k">Contact person</div><div class="v">{{ $klien->contact_person }}</div></div>
            <div class="info-kv"><div class="k">Nomor telepon</div><div class="v">{{ $klien->nomor_telepon }}</div></div>
            <div class="info-kv"><div class="k">Email</div><div class="v" style="overflow-wrap:anywhere">{{ $klien->email }}</div></div>
            <div class="info-kv"><div class="k">Alamat lengkap</div><div class="v">{{ $klien->alamat_lengkap }}</div></div>
            <div class="info-kv"><div class="k">Detail / patokan alamat</div><div class="v">{{ $klien->patokan_alamat ?: '-' }}</div></div>
        </div>
    </div>

    <div class="card kartu-bahaya" style="margin-top:24px">
        <h3 class="card-title" style="margin-bottom:8px">Hapus akun</h3>
        <p class="muted" style="max-width:640px">
            Salah memasukkan data perusahaan saat mendaftar? Anda bisa menghapus akun ini, lalu mendaftar ulang dengan data yang benar.
            Akun hanya bisa dihapus bila tidak ada pesanan yang sedang berjalan.
        </p>
        <a href="{{ route('akun.hapus.konfirmasi') }}" class="btn btn-danger" style="margin-top:18px">Hapus akun saya</a>
    </div>
@endsection
