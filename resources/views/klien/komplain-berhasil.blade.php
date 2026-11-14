@extends('layouts.klien')
@section('title', 'Komplain Terkirim')

@section('content')
    <div class="kotak-tengah">
        <div class="ikon-status"><span>@include('partials.ikon-cek')</span></div>
        <h2>Komplain berhasil dikirim</h2>
        <p class="sub">Admin akan menanggapi. Pantau status di menu Komplain.</p>
        <div class="nomor">No. komplain {{ $komplain->nomor }}</div>
        <div class="dua-tombol">
            <a href="{{ route('komplain.index', ['lihat' => $komplain->id_komplain]) }}" class="btn btn-primary">Lihat status komplain</a>
            <a href="{{ route('beranda') }}" class="btn btn-outline">Kembali ke beranda</a>
        </div>
    </div>
@endsection
