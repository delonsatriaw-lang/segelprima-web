@extends('layouts.klien')
@section('title', 'Pesanan Saya')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <h1 class="judul-halaman" style="margin:0">Pesanan saya</h1>
        <a href="{{ route('keranjang') }}" class="btn btn-outline btn-sm">Buka keranjang</a>
    </div>

    {{-- Filter status pesanan --}}
    @if ($jumlahStatus->isNotEmpty())
        <div class="filter-status" role="tablist" aria-label="Filter status pesanan">
            <a href="{{ route('pesanan.index') }}" class="{{ $status ? '' : 'aktif' }}">Semua <span>{{ $jumlahStatus->sum() }}</span></a>
            @foreach (\App\Models\Pesanan::DAFTAR_STATUS as $s)
                @if ($jumlahStatus->has($s))
                    <a href="{{ route('pesanan.index', ['status' => $s]) }}" class="{{ $status === $s ? 'aktif' : '' }}">{{ $s }} <span>{{ $jumlahStatus[$s] }}</span></a>
                @endif
            @endforeach
        </div>
    @endif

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
                            @elseif ($p->status_pesanan === \App\Models\Pesanan::MENUNGGU_HARGA)
                                <span class="muted small">Menunggu harga</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])</td>
                        <td style="text-align:right"><a href="{{ route('pesanan.show', $p) }}" class="btn btn-outline btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">
                        @if ($status)
                            Tidak ada pesanan berstatus {{ $status }}. <a href="{{ route('pesanan.index') }}">Lihat semua pesanan</a>
                        @else
                            Belum ada pesanan. <a href="{{ route('produk.index') }}">Mulai belanja</a>
                        @endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $pesanan->links('partials.pagination') }}
@endsection
