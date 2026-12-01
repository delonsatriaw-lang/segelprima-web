@extends('layouts.admin')
@section('title', 'Ubah Produk')
@section('judul', 'Ubah Produk')
@section('sub', 'Perbarui harga, stok, spesifikasi, atau status produk. Perubahan langsung tampil di katalog klien.')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <a href="{{ route('admin.produk.index') }}" class="tautan">&larr; Kembali ke Kelola Produk</a>
        <a href="{{ route('admin.produk.index') }}#tambah-produk" class="btn btn-outline btn-sm">+ Tambah produk baru</a>
    </div>

    <div class="card" style="max-width:820px">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px">
            <div>
                <h3 class="card-title" style="margin-bottom:4px">{{ $edit->nama_produk }}</h3>
                <p class="small muted" style="margin:0">
                    Stok saat ini @angka($edit->stok) pcs · @rupiah($edit->harga) / pcs ·
                    {{ $edit->detail_pesanan_count ? 'sudah dipesan '.$edit->detail_pesanan_count.'×' : 'belum pernah dipesan' }}
                </p>
            </div>
            @include('partials.badge', ['status' => $edit->status_aktif ? 'Aktif' : 'Nonaktif'])
        </div>

        @include('admin.produk._form', ['edit' => $edit])

        <a href="{{ route('admin.produk.index') }}" class="btn btn-outline btn-block" style="margin-top:10px">Batal</a>
    </div>
@endsection
