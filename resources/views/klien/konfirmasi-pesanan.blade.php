@extends('layouts.klien')
@section('title', 'Periksa Pesanan')

@section('content')
    <div class="kotak-tengah lebar">
        <h2>Periksa pesanan Anda</h2>
        <p class="muted small" style="margin:6px 0 26px">Pastikan spesifikasi, jumlah, dan alamat sudah benar.</p>

        @foreach ($item as $i)
            <div class="item-ringkas">
                <div class="thumb kecil">@include('partials.foto-produk', ['produk' => $i->produk])</div>
                <div>
                    <strong>{{ $i->produk->nama_produk }} × @angka($i->jumlah) pcs</strong>
                    <small>{{ $i->spesifikasi }}</small>
                    @if ($i->logo)
                        <small style="display:block">Logo cetak: <a href="{{ asset('storage/'.$i->logo) }}" target="_blank" rel="noopener">lihat logo</a></small>
                    @endif
                </div>
            </div>
        @endforeach

        <div style="display:flex;justify-content:space-between;gap:20px;margin-top:24px;flex-wrap:wrap">
            <div>
                <div class="info-kv"><div class="k">Alamat pengiriman</div><div class="v">{{ $checkout['alamat_pengiriman'] }}</div></div>
                <div class="info-kv"><div class="k">Nomor telepon</div><div class="v">{{ $checkout['nomor_telepon'] }}</div></div>
                <div class="info-kv"><div class="k">Catatan</div><div class="v">{{ $checkout['catatan'] ?: '-' }}</div></div>
            </div>
            <div style="text-align:right;align-self:center">
                <div class="muted small">Total jumlah</div>
                <div style="font-size:24px;font-weight:800;color:var(--hijau-tua)">@angka($totalPcs) pcs</div>
            </div>
        </div>

        <div class="alert alert-kuning" style="margin:24px 0 0">
            Setelah dikonfirmasi, surat pemesanan (PDF) dibuat otomatis dan tim kami akan mengirim penawaran harga.
        </div>

        <form method="POST" action="{{ route('pesanan.buat') }}" style="display:flex;gap:16px;margin-top:30px;flex-wrap:wrap">
            @csrf
            <a href="{{ route('checkout') }}" class="btn btn-outline" style="min-width:126px">Kembali</a>
            <button type="submit" class="btn btn-primary" style="min-width:217px">Konfirmasi pesanan</button>
        </form>
    </div>
@endsection
