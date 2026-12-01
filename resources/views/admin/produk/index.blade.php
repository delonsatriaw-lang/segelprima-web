@extends('layouts.admin')
@section('title', 'Kelola Produk')
@section('judul', 'Kelola Produk')
@section('sub', 'Atur bahan, ukuran, warna, harga, dan stok per produk. Metode penyegelan dan opsi cetak dipilih klien saat memesan.')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <p class="small muted" style="margin:0">Klik <strong>Edit</strong> untuk mengubah produk di halaman tersendiri. Perubahan langsung tampil di katalog klien.</p>
        <a href="#tambah-produk" class="btn btn-primary btn-sm" onclick="document.getElementById('nama_produk')?.focus()">+ Tambah produk</a>
    </div>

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

        <div class="card" id="tambah-produk" style="scroll-margin-top:90px">
            <h3 class="card-title" style="margin-bottom:4px">+ Tambah produk</h3>
            <p class="small muted" style="margin:0 0 12px">Isi form ini untuk menambah produk baru ke katalog.</p>
            @include('admin.produk._form', ['edit' => null])
        </div>
    </div>
@endsection
