@extends('layouts.admin')
@section('title', 'Kelola '.$cfg['judul'])
@section('judul', 'Kelola '.$cfg['judul'])
@section('sub', 'Pilihan '.strtolower($cfg['judul']).' di sini akan muncul pada dropdown di halaman Produk.')

@php
    $buka = $edit || $errors->any();
    $nilai = old('nilai', $edit ? $edit->{$cfg['kolom']} : '');
    $tampil = fn ($v) => $cfg['angka'] ? \App\Models\Produk::labelUkuran((float) $v) : $v;
    $rute = fn ($aksi, ...$p) => route('admin.'.$cfg['slug'].'.'.$aksi, ...$p);
@endphp

@section('content')
    <div class="baris-aksi">
        @unless ($edit)
            <button type="button" class="btn btn-primary" data-toggle="#formSpek" style="min-width:167px">+ Tambah data</button>
        @endunless
    </div>

    <div id="formSpek" class="card {{ $buka ? '' : 'hidden' }}" data-kelas="hidden" style="margin-bottom:24px;max-width:560px">
        <div class="panel-judul">{{ $edit ? 'Ubah '.strtolower($cfg['judul']) : 'Tambah '.strtolower($cfg['judul']) }}</div>
        <form method="POST" action="{{ $edit ? $rute('update', $edit->getKey()) : $rute('store') }}">
            @csrf
            @if ($edit) @method('PUT') @endif
            <div class="field">
                <label for="nilai">{{ $cfg['label_isian'] }}</label>
                @if ($cfg['angka'])
                    <input type="number" id="nilai" name="nilai" min="1" max="999" step="0.01" value="{{ $nilai }}" placeholder="{{ $cfg['contoh'] }}" required>
                @else
                    <input type="text" id="nilai" name="nilai" maxlength="100" value="{{ $nilai }}" placeholder="Contoh: {{ $cfg['contoh'] }}" required>
                @endif
                @error('nilai') <div class="error">{{ $message }}</div> @enderror
                @if ($cfg['angka'])
                    <div class="hint">Ukuran adalah diameter seal dalam mm. Isi angka saja (maksimal 2 angka di belakang titik desimal, contoh 28 atau 28.5); ukuran yang tidak presisi ditolak.</div>
                @endif
                @if ($edit)
                    <div class="hint">@if ($cfg['pakai'][0] === 'produk')Mengubah nama akan ikut memperbarui semua produk yang memakainya.@else Daftar ini tampil sebagai pilihan klien di halaman detail produk. Mengubah nama ikut memperbarui riwayat pesanan yang memakainya.@endif</div>
                @endif
            </div>
            <div style="display:flex;gap:12px">
                <button type="submit" class="btn btn-primary">Simpan</button>
                @if ($edit)
                    <a href="{{ $rute('index') }}" class="btn btn-outline">Batal</a>
                @else
                    <button type="button" class="btn btn-outline" data-toggle="#formSpek">Batal</button>
                @endif
            </div>
        </form>
    </div>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th style="width:70px">No.</th><th>{{ $cfg['angka'] ? 'Ukuran (diameter)' : $cfg['judul'] }}</th><th>{{ $cfg['pakai'][0] === 'produk' ? 'Dipakai produk' : 'Dipakai di pesanan' }}</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $i => $item)
                    <tr class="{{ $edit && $edit->getKey() === $item->getKey() ? 'aktif' : '' }}">
                        <td>{{ $i + 1 }}</td>
                        <td><strong style="font-weight:600">{{ $tampil($item->{$cfg['kolom']}) }}</strong></td>
                        <td>{{ $item->jumlah_produk ? $item->jumlah_produk.' '.($cfg['pakai'][0] === 'produk' ? 'produk' : 'baris pesanan') : '-' }}</td>
                        <td>
                            <div class="aksi">
                                <a href="{{ $rute('index', ['edit' => $item->getKey()]) }}" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="{{ $rute('destroy', $item->getKey()) }}" data-konfirmasi-judul="Hapus {{ strtolower($cfg['judul']) }}?" data-konfirmasi="Pilihan {{ strtolower($cfg['judul']) }} ini akan dihapus dari daftar." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="kosong">Belum ada data {{ strtolower($cfg['judul']) }}. Klik "+ Tambah data".</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
