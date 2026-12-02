@extends('layouts.klien')
@section('title', 'Pesanan Saya')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <h1 class="judul-halaman" style="margin:0">Pesanan saya</h1>
        <a href="{{ route('keranjang') }}" class="btn btn-outline btn-sm">Buka keranjang</a>
    </div>

    {{-- Filter status pesanan --}}
    @if ($jumlahStatus->isNotEmpty())
        <div class="filter-status filter-tindakan" role="tablist" aria-label="Filter status pesanan">
            <a href="{{ route('pesanan.index') }}" class="{{ $status || $perlu ? '' : 'aktif' }}">Semua <span>{{ $jumlahStatus->sum() }}</span></a>
            @if ($jumlahTindakan > 0 || $perlu)
                <a href="{{ route('pesanan.index', ['perlu' => 1]) }}" class="perlu {{ $perlu ? 'aktif' : '' }}"><i aria-hidden="true"></i>Perlu tindakan <span>{{ $jumlahTindakan }}</span></a>
            @endif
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
                    @php $tindakan = $p->tindakanKlien(); @endphp
                    <tr class="{{ $tindakan ? 'perlu-tindakan' : '' }}">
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
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])@include('partials.tindakan')</td>
                        <td style="text-align:right"><a href="{{ route('pesanan.show', $p) }}" class="btn btn-outline btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">
                        @if ($perlu)
                            Tidak ada pesanan yang menunggu tindakan Anda. <a href="{{ route('pesanan.index') }}">Lihat semua pesanan</a>
                        @elseif ($status)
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
