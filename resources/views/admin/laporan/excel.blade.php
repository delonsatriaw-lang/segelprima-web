<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="UTF-8"></head>
<body>
<table border="1">
    <tr><th colspan="8" style="font-size:15px">PT Elid Inti Kemasan — {{ $laporan->judul }}</th></tr>
    <tr><td colspan="8">Periode: {{ $laporan->periode_awal->translatedFormat('j F Y') }} s.d. {{ $laporan->periode_akhir->translatedFormat('j F Y') }}</td></tr>
    <tr><td colspan="8">Total penjualan: Rp {{ number_format($laporan->total_penjualan, 0, ',', '.') }} | Jumlah pesanan: {{ $laporan->jumlah_pesanan }}</td></tr>
    <tr>
        <th>No</th><th>No. pesanan</th><th>Tanggal</th><th>Klien</th><th>Produk</th><th>Jumlah (pcs)</th><th>Harga satuan</th><th>Subtotal</th>
    </tr>
    @php $no = 1; @endphp
    @foreach ($pesanan as $p)
        @foreach ($p->detail as $d)
            <tr>
                <td>{{ $no++ }}</td>
                <td>{{ $p->nomor }}</td>
                <td>{{ $p->tanggal_pesan->format('Y-m-d') }}</td>
                <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
                <td>{{ $d->nama_produk ?? 'Produk' }}</td>
                <td>{{ $d->jumlah_order }}</td>
                <td>{{ $d->harga_satuan }}</td>
                <td>{{ $d->hitungSubtotal() }}</td>
            </tr>
        @endforeach
    @endforeach
    <tr><td colspan="7"><strong>Total</strong></td><td><strong>{{ $laporan->total_penjualan }}</strong></td></tr>
</table>
</body>
</html>
