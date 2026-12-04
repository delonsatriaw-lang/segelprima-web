<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="UTF-8"></head>
<body>
<table border="1">
    <tr><th colspan="8" style="font-size:15px">PT Segel Prima — {{ $laporan->judul }}</th></tr>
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
<br>
<table border="1">
    <tr><th colspan="4" style="font-size:13px">Produk terlaris (5 teratas)</th></tr>
    <tr><th>Peringkat</th><th>Produk</th><th>Jumlah terjual (pcs)</th><th>Nilai penjualan</th></tr>
    @forelse ($peringkat['produk'] as $i => $r)
        <tr><td>{{ $i + 1 }}</td><td>{{ $r['nama'] }}</td><td>{{ $r['pcs'] }}</td><td>{{ $r['nilai'] }}</td></tr>
    @empty
        <tr><td colspan="4">Belum ada produk terjual pada periode ini.</td></tr>
    @endforelse
</table>
<br>
<table border="1">
    <tr><th colspan="4" style="font-size:13px">Klien paling sering memesan (5 teratas)</th></tr>
    <tr><th>Peringkat</th><th>Perusahaan</th><th>Jumlah pesanan</th><th>Total belanja</th></tr>
    @forelse ($peringkat['klien'] as $i => $r)
        <tr><td>{{ $i + 1 }}</td><td>{{ $r['nama'] }}</td><td>{{ $r['pesanan'] }}</td><td>{{ $r['nilai'] }}</td></tr>
    @empty
        <tr><td colspan="4">Belum ada pesanan pada periode ini.</td></tr>
    @endforelse
</table>
</body>
</html>
