@extends('layouts.klien')
@section('title', 'Checkout')

@section('content')
    <h1 class="judul-halaman">Checkout</h1>
    <p class="sub-halaman">Lengkapi data pengiriman sebelum konfirmasi.</p>

    <form method="POST" action="{{ route('checkout.simpan') }}" class="dua-kolom">
        @csrf
        <div class="card">
            <h3 class="card-title" style="margin-bottom:10px">Pengiriman</h3>
            <div class="grid-2">
                <div class="field">
                    <label>Nama perusahaan</label>
                    <input type="text" value="{{ $klien->nama_perusahaan }}" readonly>
                </div>
                <div class="field">
                    <label for="nomor_telepon">Nomor telepon</label>
                    <input type="tel" id="nomor_telepon" name="nomor_telepon" maxlength="16" required
                           value="{{ old('nomor_telepon', $checkout['nomor_telepon']) }}" placeholder="0812 3456 7890">
                </div>
            </div>
            <div class="field">
                <label for="alamat_pengiriman">Alamat pengiriman</label>
                <input type="text" id="alamat_pengiriman" name="alamat_pengiriman" maxlength="500" required
                       value="{{ old('alamat_pengiriman', $checkout['alamat_pengiriman']) }}" placeholder="Jl. Industri Raya No. 12, Tangerang">
            </div>
            <div class="field">
                <label for="catatan">Catatan pesanan</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="500" placeholder="Mis. kirim pagi hari">{{ old('catatan', $checkout['catatan'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="card ringkasan">
            <h3 class="card-title">Ringkasan</h3>
            <p class="muted small" style="margin-bottom:16px">{{ $item->count() }} produk</p>
            @foreach ($item as $i)
                <div class="baris">
                    <span style="color:var(--teks)">{{ $i->produk->nama_produk }}</span>
                    <span style="color:var(--teks)">@angka($i->jumlah) pcs</span>
                </div>
            @endforeach
            <div class="total"><span>Total jumlah</span><strong>@angka($totalPcs) pcs</strong></div>
            <p class="muted small" style="margin:0 0 14px">Harga akan dikonfirmasi tim kami setelah pesanan diajukan.</p>
            <button type="submit" class="btn btn-primary btn-block">Lanjutkan</button>
        </div>
    </form>
@endsection
