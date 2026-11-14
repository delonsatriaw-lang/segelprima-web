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
        .foot { margin-top: 18px; font-size: 9px; color: #6B766F; }
    </style>
</head>
<body>
<div class="kop">
    <h1>PT Elid Inti Kemasan — {{ $laporan->judul }}</h1>
    <p>Periode {{ $laporan->periode_awal->translatedFormat('j F Y') }} s.d. {{ $laporan->periode_akhir->translatedFormat('j F Y') }}</p>
</div>

<table class="ringkas" cellspacing="6">
    <tr>
        <td>Total penjualan<strong>Rp {{ number_format($laporan->total_penjualan, 0, ',', '.') }}</strong></td>
        <td>Jumlah pesanan<strong>{{ $laporan->jumlah_pesanan }}</strong></td>
        <td>Periode<strong>{{ $laporan->periode_label }}</strong></td>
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
