@extends('layouts.klien')
@section('title', 'Batalkan Pesanan')

@section('content')
    <div class="kotak-tengah lebar" style="max-width:640px">
        <h2>Batalkan pesanan {{ $pesanan->nomor }}?</h2>
        <p class="muted" style="margin:6px 0 18px">{{ $pesanan->ringkasan_produk }} pcs</p>

        @if ($pesanan->sudahDibayar())
            <div class="alert alert-kuning" style="margin-bottom:18px">
                Pesanan ini sudah dibayar. Setelah dibatalkan, dana{{ $pesanan->hargaSudahDitetapkan() ? ' sebesar Rp '.number_format($pesanan->total, 0, ',', '.') : '' }}
                akan dikembalikan oleh tim kami paling lambat <strong>1x24 jam</strong>.
            </div>
        @else
            <div class="alert alert-kuning" style="margin-bottom:18px">Pesanan belum dibayar, jadi tidak ada dana yang perlu dikembalikan.</div>
        @endif

        <form method="POST" action="{{ route('pesanan.batal.simpan', $pesanan) }}">
            @csrf
            <div class="field">
                <label for="alasan_pembatalan">Alasan pembatalan</label>
                <textarea id="alasan_pembatalan" name="alasan_pembatalan" rows="4" minlength="10" maxlength="500" required
                          placeholder="Ceritakan alasan Anda membatalkan pesanan ini">{{ old('alasan_pembatalan') }}</textarea>
                @error('alasan_pembatalan') <div class="error">{{ $message }}</div> @enderror
            </div>
            <p class="muted small">Pembatalan tidak dapat diurungkan. Anda perlu membuat pesanan baru bila ingin memesan lagi.</p>
            <div class="dua-tombol">
                <a href="{{ route('pesanan.show', $pesanan) }}" class="btn btn-outline">Kembali</a>
                <button type="submit" class="btn btn-danger" data-konfirmasi-judul="Batalkan pesanan?" data-konfirmasi="Yakin batalkan pesanan ini? Tindakan ini tidak dapat diurungkan." data-konfirmasi-tombol="Ya, batalkan" data-konfirmasi-bahaya>Ya, batalkan pesanan</button>
            </div>
        </form>
    </div>
@endsection
