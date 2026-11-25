{{--
    Rincian harga pesanan: per produk Jumlah (pcs), Harga satuan, Subtotal, lalu Total di baris paling bawah.
    Dipakai di Detail Pesanan (Klien) dan Kelola Pesanan (Admin). Hanya tampil bila harga sudah ditetapkan Admin.
    Variabel: $pesanan
--}}
<div class="rincian-harga">
    <h3 class="card-title">Rincian harga</h3>
    <div class="rincian-harga-scroll">
        <table>
            <thead>
            <tr>
                <th>Produk</th>
                <th class="kanan">Jumlah (pcs)</th>
                <th class="kanan">Harga satuan</th>
                <th class="kanan">Subtotal</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($pesanan->detail as $d)
                <tr>
                    <td data-label="Produk">{{ $d->nama_produk ?? 'Produk' }}</td>
                    <td data-label="Jumlah (pcs)" class="kanan">@angka($d->jumlah_order)</td>
                    <td data-label="Harga satuan" class="kanan">@rupiah($d->harga_satuan) / pcs</td>
                    <td data-label="Subtotal" class="kanan">@rupiah($d->hitungSubtotal())</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3">Total pesanan</td>
                <td class="kanan">@rupiah($pesanan->total)</td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>
