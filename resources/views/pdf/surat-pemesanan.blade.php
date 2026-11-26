<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pemesanan {{ $pesanan->nomor_surat }}</title>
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
        .kanan { text-align: right; }
        .tengah { text-align: center; }
        .catatan { margin-top: 16px; padding: 10px; background: #F1EBDD; }
        .foot { margin-top: 18px; font-size: 9px; color: #6B766F; }
    </style>
</head>
<body>
@php $klien = $pesanan->klien; @endphp
<div class="kop">
    <h1>PT Elid Inti Kemasan</h1>
    <p>Produsen seal tutup botol</p>
</div>

<div class="judul">
    <strong>Surat Pemesanan</strong>
    <span>Nomor: {{ $pesanan->nomor_surat }}</span>
</div>

<table class="info">
    <tr><td class="k">Tanggal</td><td>: {{ $pesanan->tanggal_pesan->translatedFormat('j F Y') }}</td></tr>
    <tr><td class="k">No. pesanan</td><td>: {{ $pesanan->nomor }}</td></tr>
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

<h2>Alamat Pengiriman</h2>
<p style="margin:0">{{ $pesanan->alamat_pengiriman }}</p>

@if ($pesanan->catatan)
    <h2>Catatan</h2>
    <p style="margin:0;white-space:pre-line">{{ $pesanan->catatan }}</p>
@endif

<h2>Rincian Pesanan</h2>
<table class="data">
    <thead>
    <tr>
        <th class="tengah">No</th><th>Nama produk</th><th>Bahan</th><th>Ukuran</th><th>Warna</th>
        <th>Metode penyegelan</th><th>Opsi cetak</th><th class="kanan">Jumlah (pcs)</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($pesanan->detail as $d)
        <tr>
            <td class="tengah">{{ $loop->iteration }}</td>
            <td>{{ $d->nama_produk ?? 'Produk' }}</td>
            <td>{{ $d->bahan ?? '-' }}</td>
            <td>{{ $d->ukuran_mm !== null ? \App\Models\Produk::labelUkuran($d->ukuran_mm) : '-' }}</td>
            <td>{{ $d->warna ?? '-' }}</td>
            <td>{{ $d->metode_penyegelan ?? '-' }}</td>
            <td>{{ $d->opsi_cetak ?? '-' }}</td>
            <td class="kanan">{{ number_format($d->jumlah_order, 0, ',', '.') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="catatan">
    Harga akan dikonfirmasi oleh PT Elid Inti Kemasan setelah surat ini diterima.
</div>

<p class="foot">Dibuat otomatis oleh sistem ELID pada {{ now()->translatedFormat('d F Y H.i') }}.</p>
</body>
</html>
