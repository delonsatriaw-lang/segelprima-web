@extends('layouts.admin')
@section('title', 'Ubah Produk')
@section('judul', 'Ubah Produk')

@php
    $v = fn ($kolom, $default = '') => old($kolom, $edit ? $edit->$kolom : $default);
    // [kolom produk, label, halaman master untuk menambah pilihan]. Produk = bahan + ukuran + warna;
    // metode penyegelan & opsi cetak dipilih klien saat memesan (daftarnya dikelola di menu masing-masing).
    $isian = [
        ['bahan', 'Bahan', 'admin.bahan.index'],
        ['ukuran_mm', 'Ukuran (diameter)', 'admin.ukuran.index'],
        ['warna', 'Warna', 'admin.warna.index'],
    ];
@endphp

@section('content')
    <a href="{{ route('admin.produk.index') }}" class="tautan" style="display:inline-block;margin-bottom:14px">&larr; Kembali ke Kelola Produk</a>
    <div style="max-width:760px">
    <div class="card">
        <h3 class="card-title" style="margin-bottom:12px">{{ $edit ? 'Ubah produk' : 'Tambah produk' }}</h3>
        <form method="POST" enctype="multipart/form-data"
              action="{{ $edit ? route('admin.produk.update', $edit) : route('admin.produk.store') }}">
            @csrf
            @if ($edit) @method('PUT') @endif
            @include('admin.produk._nama-otomatis')
            <div class="grid-2 rapat">
                @foreach ($isian as [$kolom, $label, $ruteMaster])
                    @php
                        $angka = $kolom === 'ukuran_mm';
                        $terpilih = $v($kolom);
                        $opsiIni = $pilihan[$kolom];
                        // nilai lama yang sudah tidak ada di daftar tetap ditampilkan agar tidak hilang diam-diam
                        $ada = collect($opsiIni)->contains(fn ($o) => $angka ? (float) $o === (float) $terpilih : $o === $terpilih);
                    @endphp
                    <div class="field">
                        <label for="{{ $kolom }}">{{ $label }}</label>
                        <select id="{{ $kolom }}" name="{{ $kolom }}" required>
                            <option value="" disabled @selected($terpilih === '' || $terpilih === null)>Pilih…</option>
                            @foreach ($opsiIni as $o)
                                <option value="{{ $o }}" @selected($terpilih !== '' && $terpilih !== null && ($angka ? (float) $o === (float) $terpilih : $o === $terpilih))>{{ $angka ? \App\Models\Produk::labelUkuran($o) : $o }}</option>
                            @endforeach
                            @if (! $ada && $terpilih !== '' && $terpilih !== null)
                                <option value="{{ $terpilih }}" selected>{{ $angka ? \App\Models\Produk::labelUkuran((float) $terpilih) : $terpilih }} (belum ada di daftar)</option>
                            @endif
                        </select>
                        @error($kolom) <div class="error">{{ $message }}</div> @enderror
                        <div class="hint"><a href="{{ route($ruteMaster) }}" class="tautan" title="Buka halaman {{ $label }} untuk menambah pilihan">+ Tambah pilihan</a></div>
                    </div>
                @endforeach
                <div class="field">
                    <label for="harga">Harga per pcs (Rp)</label>
                    <input type="number" id="harga" name="harga" min="0" step="1" value="{{ $v('harga') }}" placeholder="120" required>
                </div>
                <div class="field">
                    <label for="moq">MOQ (pcs)</label>
                    <input type="number" id="moq" name="moq" min="1" value="{{ $v('moq', 100) }}" required>
                </div>
                <div class="field">
                    <label for="stok">Stok produk jadi (pcs)</label>
                    <input type="number" id="stok" name="stok" min="0" step="1" value="{{ $v('stok', 0) }}" required>
                    @error('stok') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
            @include('admin.produk._wadah-foto')
            <label class="check"><input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $edit ? $edit->status_aktif : true))> Tampilkan di katalog (aktif)</label>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:10px">Simpan produk</button>
            @if ($edit)
                <a href="{{ route('admin.produk.index') }}" class="btn btn-outline btn-block" style="margin-top:10px">Batal</a>
            @endif
        </form>
    </div>
    </div>
@endsection
