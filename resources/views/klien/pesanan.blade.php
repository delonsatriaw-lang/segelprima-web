@extends('layouts.klien')
@section('title', 'Pesanan Saya')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <h1 class="judul-halaman" style="margin:0">Pesanan saya</h1>
        <a href="{{ route('keranjang') }}" class="btn btn-outline btn-sm">Buka keranjang</a>
    </div>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No. pesanan</th><th>Tanggal</th><th>Produk</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($pesanan as $p)
                    <tr>
                        <td><a href="{{ route('pesanan.show', $p) }}" class="baris"><strong>{{ $p->nomor }}</strong></a></td>
                        <td>{{ $p->tanggal_pesan->translatedFormat('d M Y') }}</td>
                        <td>{{ $p->ringkasan_produk }}</td>
                        <td>
                            @if ($p->hargaSudahDitetapkan())
                                @rupiah($p->total)
                            @elseif ($p->status_pesanan === \App\Models\Pesanan::MENUNGGU_PENAWARAN)
                                <span class="muted small">Menunggu penawaran</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])</td>
                        <td style="text-align:right"><a href="{{ route('pesanan.show', $p) }}" class="btn btn-outline btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada pesanan. <a href="{{ route('produk.index') }}">Mulai belanja</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $pesanan->links('partials.pagination') }}
@endsection
