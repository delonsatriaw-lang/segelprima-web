@extends('layouts.klien')
@section('title', 'Konfirmasi Penerimaan')

@section('content')
    <div class="kotak-tengah" style="margin-top:110px;padding-top:40px">
        <img src="{{ asset('images/seal.svg') }}" alt="" style="width:96px;margin:0 auto 18px">
        <h2 style="font-size:20px">Apakah pesanan {{ $pesanan->nomor }} sudah diterima?</h2>
        <p class="sub" style="margin-bottom:26px">{{ $pesanan->ringkasan_produk }} pcs</p>
        <form method="POST" action="{{ route('pesanan.terima.simpan', $pesanan) }}" class="dua-tombol" style="margin-top:0">
            @csrf
            <a href="{{ route('komplain.form', ['pesanan' => $pesanan->id_pesanan, 'alasan' => 'Pesanan belum diterima']) }}" class="btn btn-outline">Belum diterima</a>
            <button type="submit" class="btn btn-primary">Pesanan selesai</button>
        </form>
        <p class="muted small" style="margin-top:22px">Jika belum atau ada masalah, Anda dapat mengajukan komplain.</p>
    </div>
@endsection
