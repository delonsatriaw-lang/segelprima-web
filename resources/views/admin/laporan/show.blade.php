@extends('layouts.admin')
@section('title', 'Hasil Laporan Penjualan')
@section('judul', 'Hasil Laporan Penjualan')
@section('sub', 'Laporan siap diunduh.')

@php
    $maks = max(1, collect($grafik)->max('nilai'));
    $puncak = collect($grafik)->search(fn ($g) => $g['nilai'] == collect($grafik)->max('nilai') && $g['nilai'] > 0);
@endphp

@section('content')
    <div class="card" style="padding:28px">
        <h2 style="font-size:22px;color:var(--hijau-tua)">{{ $laporan->judul }}</h2>
        <span class="badge" style="margin:12px 0 22px">Selesai</span>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px">
            <div class="stat-krem"><div class="k">Total penjualan</div><div class="v">@rupiah($laporan->total_penjualan)</div></div>
            <div class="stat-krem"><div class="k">Jumlah pesanan</div><div class="v">{{ $laporan->jumlah_pesanan }}</div></div>
            <div class="stat-krem"><div class="k">Periode</div><div class="v">{{ $laporan->periode_label }}</div></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr auto;gap:30px;align-items:end;margin-top:20px">
            <div class="grafik terang" style="min-height:230px;max-width:520px">
                @foreach ($grafik as $i => $g)
                    <div class="batang {{ $i === $puncak ? 'puncak' : '' }}" title="{{ $g['label'] }}: Rp {{ number_format($g['nilai'], 0, ',', '.') }}">
                        <i style="height: {{ max(2, round($g['nilai'] / $maks * 100)) }}%"></i>
                        <span>{{ $g['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div style="display:flex;gap:16px;flex-wrap:wrap">
                <a href="{{ route('admin.laporan.unduh', [$laporan, 'excel']) }}" class="btn btn-outline btn-lg" style="min-width:142px">Unduh Excel</a>
                <a href="{{ route('admin.laporan.unduh', [$laporan, 'pdf']) }}" class="btn btn-primary btn-lg" style="min-width:142px">Unduh PDF</a>
            </div>
        </div>
    </div>

    <h2 style="font-size:18px;margin:30px 0 14px">Rincian pesanan</h2>
    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No.</th><th>Tanggal</th><th>Klien</th><th>Produk</th><th>Status</th><th>Total</th></tr></thead>
                <tbody>
                @forelse ($pesanan as $p)
                    <tr>
                        <td>{{ $p->nomor }}</td>
                        <td>{{ $p->tanggal_pesan->translatedFormat('d M Y') }}</td>
                        <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
                        <td>{{ $p->ringkasan_produk }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])</td>
                        <td>@rupiah($p->total)</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Tidak ada penjualan pada periode ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p style="margin-top:18px"><a href="{{ route('admin.laporan.index') }}">&larr; Buat laporan lain</a></p>
@endsection
