<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Faktur {{ $pesanan->nomor_faktur }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1B2A22; }
        .kop { border-bottom: 2px solid #1F3D2F; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h1 { color: #1F3D2F; font-size: 17px; margin: 0; }
        .kop p { margin: 3px 0 0; color: #6B766F; }
        h2 { font-size: 13px; color: #1F3D2F; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        .judul { text-align: center; margin: 6px 0 14px; }
        .judul strong { font-size: 15px; color: #1F3D2F; text-transform: uppercase; letter-spacing: 1px; }
        .judul span { display: block; margin-top: 3px; color: #6B766F; }
        .info td { padding: 3px 0; vertical-align: top; }
        .info td.k { width: 130px; color: #6B766F; }
        .data th { background: #F1EBDD; color: #6B766F; text-align: left; padding: 6px; border: 1px solid #E3DCCB; }
        .data td { padding: 6px; border: 1px solid #E3DCCB; vertical-align: top; }
        .data tfoot td { background: #F1EBDD; font-size: 12px; }
        .kanan { text-align: right; }
        .tengah { text-align: center; }
        .bayar { margin-top: 18px; padding: 12px; border: 1px solid #1F3D2F; }
        .bayar h2 { margin-top: 0; }
        .bayar .rek { font-size: 14px; font-weight: bold; color: #1F3D2F; }
        .foot { margin-top: 18px; font-size: 9px; color: #6B766F; }
    </style>
</head>
<body>
@php $klien = $pesanan->klien; @endphp
<div class="kop">
    <h1>PT Segel Prima</h1>
    <p>Produsen seal tutup botol</p>
</div>

<div class="judul">
    <strong>Faktur</strong>
    <span>Nomor: {{ $pesanan->nomor_faktur }}</span>
</div>

<table class="info">
    <tr><td class="k">Tanggal faktur</td><td>: {{ optional($pesanan->tanggal_faktur)->translatedFormat('j F Y') ?? now()->translatedFormat('j F Y') }}</td></tr>
    <tr><td class="k">No. pesanan</td><td>: {{ $pesanan->nomor }}</td></tr>
    <tr><td class="k">Surat pemesanan</td><td>: {{ $pesanan->nomor_surat }}</td></tr>
</table>

<h2>Data Klien</h2>
<table class="info">
    <tr><td class="k">Nama perusahaan</td><td>: {{ $klien->nama_perusahaan ?? '-' }}</td></tr>
    <tr><td class="k">NPWP / NIB</td><td>: {{ $klien->npwp_nib ?? '-' }}</td></tr>
    <tr><td class="k">Contact person</td><td>: {{ $klien->contact_person ?? '-' }}</td></tr>
    <tr><td class="k">Telepon</td><td>: {{ $klien->nomor_telepon ?? '-' }}</td></tr>
    <tr><td class="k">Alamat</td><td>: {{ $klien->alamat_lengkap ?? '-' }}</td></tr>
    @if (! empty($klien->patokan_alamat))
    <tr><td class="k">Patokan</td><td>: {{ $klien->patokan_alamat }}</td></tr>
    @endif
</table>

<h2>Rincian Tagihan</h2>
<table class="data">
    <thead>
    <tr>
        <th class="tengah">No</th><th>Produk</th><th>Spesifikasi</th><th class="kanan">Jumlah (pcs)</th>
        <th class="kanan">Harga per pcs</th><th class="kanan">Subtotal</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($pesanan->detail as $d)
        <tr>
            <td class="tengah">{{ $loop->iteration }}</td>
            <td>{{ $d->nama_produk ?? 'Produk' }}</td>
            <td>{{ $d->spesifikasi_lengkap }}</td>
            <td class="kanan">{{ number_format($d->jumlah_order, 0, ',', '.') }}</td>
            <td class="kanan">Rp {{ number_format((float) $d->harga_satuan, 0, ',', '.') }}</td>
            <td class="kanan">Rp {{ number_format($d->hitungSubtotal(), 0, ',', '.') }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr><td colspan="5" class="kanan"><strong>Total</strong></td><td class="kanan"><strong>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</strong></td></tr>
    </tfoot>
</table>

<div class="bayar">
    <h2>Informasi Pembayaran</h2>
    <table class="info">
        <tr><td class="k">Nama bank</td><td>: {{ $bank['nama'] }}</td></tr>
        <tr><td class="k">Nomor rekening</td><td>: <span class="rek">{{ $bank['nomor_rekening'] }}</span></td></tr>
        <tr><td class="k">Atas nama</td><td>: {{ $bank['atas_nama'] }}</td></tr>
        <tr><td class="k">Jumlah transfer</td><td>: <strong>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</strong></td></tr>
    </table>
    <p style="margin:8px 0 0">Setelah transfer, unggah bukti transfer di halaman pesanan {{ $pesanan->nomor }} pada aplikasi Segel Prima agar pembayaran dapat diverifikasi.</p>
</div>

<p class="foot">Faktur ini dibuat otomatis oleh sistem Segel Prima.</p>
</body>
</html>
