@extends('layouts.admin')
@section('title', 'Kelola Produk')
@section('judul', 'Kelola Produk')
@section('sub', 'Atur bahan, ukuran, warna, harga, dan stok per produk. Metode penyegelan dan opsi cetak dipilih klien saat memesan.')

@section('content')
    <div class="form-samping" style="--sisi:400px">
        <div class="tabel-wrap">
            <div class="tabel-scroll">
                <table class="tabel">
                    <thead><tr><th>Produk</th><th>Spesifikasi</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        <tr>
                            <td><strong style="font-weight:600">{{ $p->nama_produk }}</strong></td>
                            <td class="small muted">{{ $p->bahan }}<br>{{ $p->ukuran_label }} · {{ $p->warna }}</td>
                            <td style="white-space:nowrap">@rupiah($p->harga) / pcs</td>
                            <td style="white-space:nowrap">
                                @angka($p->stok) pcs
                                @if ($p->stok <= 0)
                                    <br><span class="badge badge-merah">Habis</span>
                                @elseif ($p->stok < \App\Models\Produk::STOK_MENIPIS)
                                    <br><span class="badge badge-kuning">Menipis</span>
                                @endif
                            </td>
                            <td>@include('partials.badge', ['status' => $p->status_aktif ? 'Aktif' : 'Nonaktif'])</td>
                            <td>
                                <div class="aksi">
                                    <a href="{{ route('admin.produk.edit', $p) }}" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.produk.destroy', $p) }}"
                                          data-konfirmasi-judul="{{ $p->detail_pesanan_count ? 'Nonaktifkan produk?' : 'Hapus produk?' }}" data-konfirmasi="{{ $p->detail_pesanan_count ? 'Produk ini sudah pernah dipesan, jadi tidak dihapus melainkan dinonaktifkan (tidak tampil di katalog).' : 'Produk '.$p->nama_produk.' akan dihapus permanen.' }}" data-konfirmasi-tombol="{{ $p->detail_pesanan_count ? 'Ya, nonaktifkan' : 'Ya, hapus' }}" data-konfirmasi-bahaya>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kosong">Belum ada produk.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3 class="card-title" style="margin-bottom:12px">Tambah produk</h3>
            @include('admin.produk._form', ['edit' => null])
        </div>
    </div>
@endsection
