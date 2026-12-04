<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $laporan->judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1B2A22; }
        .kop { border-bottom: 2px solid #1F3D2F; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h1 { color: #1F3D2F; font-size: 17px; margin: 0; }
        .kop p { margin: 3px 0 0; color: #6B766F; }
        h2 { font-size: 13px; color: #1F3D2F; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        .ringkas td { background: #F1EBDD; padding: 10px; width: 33%; }
        .ringkas strong { display: block; font-size: 15px; color: #1F3D2F; margin-top: 4px; }
        .data th { background: #F1EBDD; color: #6B766F; text-align: left; padding: 6px; border: 1px solid #E3DCCB; }
        .data td { padding: 6px; border: 1px solid #E3DCCB; vertical-align: top; }
        .kanan { text-align: right; }
        .grafik-m td { vertical-align: top; width: 50%; padding: 0 6px 0 0; }
        .pr { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        .pr td { padding: 0; border: none; }
        .pr .nm { font-size: 10px; }
        .pr .vl { font-size: 10px; font-weight: bold; color: #1F3D2F; text-align: right; white-space: nowrap; }
        .jalur { background: #D4E6DC; height: 9px; width: 100%; }
        .jalur div { background: #3E7C6E; height: 9px; }
        .jalur.emas { background: #EFE7D2; }
        .jalur.emas div { background: #B8954A; }
        .ket { font-size: 9px; color: #6B766F; }
        .foot { margin-top: 18px; font-size: 9px; color: #6B766F; }
    </style>
</head>
<body>
<div class="kop">
    <h1>PT Segel Prima — {{ $laporan->judul }}</h1>
    <p>Periode {{ $laporan->periode_awal->translatedFormat('j F Y') }} s.d. {{ $laporan->periode_akhir->translatedFormat('j F Y') }}</p>
</div>

<table class="ringkas" cellspacing="6">
    <tr>
        <td>Total penjualan<strong>Rp {{ number_format($laporan->total_penjualan, 0, ',', '.') }}</strong></td>
        <td>Jumlah pesanan<strong>{{ $laporan->jumlah_pesanan }}</strong></td>
        <td>Periode<strong>{{ $laporan->periode_label }}</strong></td>
    </tr>
</table>

@php
    $maksPcs = max(1, collect($peringkat['produk'])->max('pcs'));
    $maksPesanan = max(1, collect($peringkat['klien'])->max('pesanan'));
@endphp
<h2>Grafik manajemen</h2>
<table class="grafik-m">
    <tr>
        <td>
            <strong>Produk terlaris (5 teratas)</strong><br><span class="ket">berdasarkan jumlah terjual</span><br><br>
            @forelse ($peringkat['produk'] as $i => $r)
                <table class="pr">
                    <tr><td class="nm">{{ $i + 1 }}. {{ $r['nama'] }}</td><td class="vl">{{ number_format($r['pcs'], 0, ',', '.') }} pcs</td></tr>
                    <tr><td colspan="2"><div class="jalur"><div style="width: {{ max(3, round($r['pcs'] / $maksPcs * 100)) }}%"></div></div></td></tr>
                    <tr><td colspan="2" class="ket">Nilai penjualan Rp {{ number_format($r['nilai'], 0, ',', '.') }}</td></tr>
                </table>
            @empty
                <span class="ket">Belum ada produk terjual pada periode ini.</span>
            @endforelse
        </td>
        <td>
            <strong>Klien paling sering memesan (5 teratas)</strong><br><span class="ket">berdasarkan jumlah pesanan</span><br><br>
            @forelse ($peringkat['klien'] as $i => $r)
                <table class="pr">
                    <tr><td class="nm">{{ $i + 1 }}. {{ $r['nama'] }}</td><td class="vl">{{ $r['pesanan'] }} pesanan</td></tr>
                    <tr><td colspan="2"><div class="jalur emas"><div style="width: {{ max(3, round($r['pesanan'] / $maksPesanan * 100)) }}%"></div></div></td></tr>
                    <tr><td colspan="2" class="ket">Total belanja Rp {{ number_format($r['nilai'], 0, ',', '.') }}</td></tr>
                </table>
            @empty
                <span class="ket">Belum ada pesanan pada periode ini.</span>
            @endforelse
        </td>
    </tr>
</table>

<h2>Rincian pesanan</h2>
<table class="data">
    <thead>
    <tr><th>No</th><th>No. pesanan</th><th>Tanggal</th><th>Klien</th><th>Produk</th><th>Status</th><th class="kanan">Total</th></tr>
    </thead>
    <tbody>
    @forelse ($pesanan as $p)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $p->nomor }}</td>
            <td>{{ $p->tanggal_pesan->translatedFormat('d M Y') }}</td>
            <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
            <td>
                @foreach ($p->detail as $d)
                    {{ $d->nama_produk ?? 'Produk' }} × {{ number_format($d->jumlah_order, 0, ',', '.') }} @ Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}@if (! $loop->last)<br>@endif
                @endforeach
            </td>
            <td>{{ $p->status_pesanan }}</td>
            <td class="kanan">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td colspan="7" style="text-align:center">Tidak ada penjualan pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot>
    <tr><td colspan="6" class="kanan"><strong>Total</strong></td><td class="kanan"><strong>Rp {{ number_format($laporan->total_penjualan, 0, ',', '.') }}</strong></td></tr>
    </tfoot>
</table>

<p class="foot">Dibuat {{ $laporan->tanggal_dibuat->translatedFormat('d F Y H.i') }} oleh {{ $laporan->admin->nama_admin ?? '-' }} · Penjualan dihitung dari pesanan yang pembayarannya sudah diterima.</p>
</body>
</html>
