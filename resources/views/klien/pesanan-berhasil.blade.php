@extends('layouts.klien')
@section('title', 'Pesanan Berhasil Dibuat')

@section('content')
    <div class="kotak-tengah">
        <div class="ikon-status"><span>@include('partials.ikon-cek')</span></div>
        <h2>Pesanan berhasil dibuat</h2>
        <p class="sub">Surat pemesanan terkirim. Menunggu penawaran harga dari kami.</p>
        <div class="nomor">No. pesanan {{ $pesanan->nomor }}</div>
        <div class="dua-tombol">
            <a href="{{ route('pesanan.surat', $pesanan) }}" class="btn btn-primary">Unduh Surat Pemesanan</a>
            <a href="{{ route('pesanan.show', $pesanan) }}" class="btn btn-outline">Lihat pesanan</a>
        </div>
    </div>
@endsection
