@extends('layouts.admin')
@section('title', 'Dashboard')
@section('judul', 'Dashboard')
@section('sub', 'Ringkasan aktivitas dan operasional.')

@php $maks = max(1, collect($grafik)->max('nilai')); @endphp

@section('content')
    <div class="stat-grid">
        <a href="{{ route('admin.pesanan.index') }}" class="stat" style="text-decoration:none"><div class="k">Pesanan baru</div><div class="v">{{ $statistik['pesanan_baru'] }}</div></a>
        <a href="{{ route('admin.pesanan.index', ['status' => \App\Models\Pesanan::MENUNGGU_PENAWARAN]) }}" class="stat" style="text-decoration:none"><div class="k">Menunggu penawaran</div><div class="v kuning">{{ $statistik['menunggu_penawaran'] }}</div></a>
        <a href="{{ route('admin.pembayaran.index') }}" class="stat" style="text-decoration:none"><div class="k">Menunggu verifikasi pembayaran</div><div class="v kuning">{{ $statistik['menunggu_verifikasi'] }}</div></a>
        <a href="{{ route('admin.pesanan.index', ['status' => \App\Models\Pesanan::DIBATALKAN]) }}" class="stat" style="text-decoration:none"><div class="k">Menunggu pengembalian dana</div><div class="v merah">{{ $statistik['menunggu_refund'] }}</div></a>
        <a href="{{ route('admin.pengiriman.index') }}" class="stat" style="text-decoration:none"><div class="k">Siap dikirim</div><div class="v hijau">{{ $statistik['siap_dikirim'] }}</div></a>
        <a href="{{ route('admin.komplain.index') }}" class="stat" style="text-decoration:none"><div class="k">Komplain terbuka</div><div class="v merah">{{ $statistik['komplain_terbuka'] }}</div></a>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <h3 class="card-title">Pesanan terbaru</h3>
            <div class="tabel-wrap">
                <table class="tabel">
                    <thead><tr><th>No.</th><th>Klien</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($pesananTerbaru as $p)
                        <tr>
                            <td><a href="{{ route('admin.pesanan.index', ['kelola' => $p->id_pesanan]) }}" class="baris">{{ $p->nomor }}</a></td>
                            <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
                            <td>@include('partials.badge', ['status' => $p->status_pesanan])</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="kosong">Belum ada pesanan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="kartu-gelap">
            <div class="k">Penjualan bulan ini</div>
            <div class="v">@rupiah($penjualanBulanIni)</div>
            <small>{{ $jumlahBulanIni }} pesanan</small>
            <div class="grafik" aria-label="Grafik penjualan 6 bulan terakhir">
                @foreach ($grafik as $g)
                    <div class="batang {{ $loop->last ? 'akhir' : '' }}" title="{{ $g['label'] }}: Rp {{ number_format($g['nilai'], 0, ',', '.') }}">
                        <i style="height: {{ max(2, round($g['nilai'] / $maks * 100)) }}%"></i>
                        <span>{{ $g['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
