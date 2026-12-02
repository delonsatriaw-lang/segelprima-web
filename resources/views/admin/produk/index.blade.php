@extends('layouts.admin')
@section('title', 'Kelola Produk')
@section('judul', 'Kelola Produk')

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
@php
    $bahanKosong = \App\Models\Bahan::where('tersedia', false)->pluck('nama_bahan')->all();
    $ukuranKosong = \App\Models\Ukuran::where('tersedia', false)->pluck('nilai_mm')->map(fn ($v) => (float) $v)->all();
    $warnaKosong = \App\Models\Warna::where('tersedia', false)->pluck('nama_warna')->all();
@endphp
    <div class="form-samping" style="--sisi:400px">
        <div class="tabel-wrap">
            <div class="tabel-scroll">
                <table class="tabel">
                    <thead><tr><th>Produk</th><th>Spesifikasi</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        <tr class="{{ $edit && $edit->id_produk === $p->id_produk ? 'aktif' : '' }}">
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
                            @php
                                $spekKosong = array_values(array_filter([
                                    in_array($p->bahan, $bahanKosong, true) ? 'bahan' : null,
                                    in_array((float) $p->ukuran_mm, $ukuranKosong, true) ? 'ukuran' : null,
                                    in_array($p->warna, $warnaKosong, true) ? 'warna' : null,
                                ]));
                            @endphp
                            <td>
                                @include('partials.badge', ['status' => $p->status_aktif && ! $spekKosong ? 'Aktif' : 'Nonaktif'])
                                @if ($p->status_aktif && $spekKosong)
                                    <small class="muted" style="display:block;margin-top:4px">{{ ucfirst(implode(', ', $spekKosong)) }} tidak tersedia</small>
                                @endif
                            </td>
                            <td>
                                <div class="aksi">
                                    <a href="{{ route('admin.produk.edit', $p) }}" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.produk.destroy', $p) }}"
                                          data-konfirmasi-judul="{{ $p->detail_pesanan_count ? 'Nonaktifkan produk?' : 'Hapus produk?' }}" data-konfirmasi="{{ $p->detail_pesanan_count ? 'Produk ini sudah pernah dipesan, jadi tidak dihapus melainkan dinonaktifkan (tampil sebagai "Tidak tersedia" di katalog).' : 'Produk '.$p->nama_produk.' akan dihapus permanen.' }}" data-konfirmasi-tombol="{{ $p->detail_pesanan_count ? 'Ya, nonaktifkan' : 'Ya, hapus' }}" data-konfirmasi-bahaya>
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
            <h3 class="card-title" style="margin-bottom:12px">{{ $edit ? 'Ubah produk' : 'Tambah produk' }}</h3>
            <form method="POST" enctype="multipart/form-data"
                  action="{{ $edit ? route('admin.produk.update', $edit) : route('admin.produk.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif
                <div class="grid-2 rapat">
                    <div class="field">
                        <label for="nama_produk">Nama produk</label>
                        <input type="text" id="nama_produk" name="nama_produk" value="{{ $v('nama_produk') }}" maxlength="100" placeholder="Otomatis, mis. Aluminium foil 28 mm Abu-abu metalik">
                        @error('nama_produk') <div class="error">{{ $message }}</div> @enderror
                    </div>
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
                <div class="field">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Seal induksi untuk botol plastik dan kaca">{{ $v('deskripsi') }}</textarea>
                </div>
                <div class="field">
                    <label>Foto produk (opsional)</label>
                    <label class="upload" style="padding:14px">
                        <span style="margin:0">JPG/PNG/WEBP maks. 2 MB{{ $edit && $edit->foto_produk ? ' · kosongkan bila tidak diganti' : '' }}</span>
                        <div class="nama-berkas"></div>
                        <input type="file" name="foto_produk" accept=".jpg,.jpeg,.png,.webp">
                    </label>
                </div>
                <label class="check"><input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $edit ? $edit->status_aktif : true))> Tampilkan di katalog (aktif)</label>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:10px">Simpan produk</button>
                @if ($edit)
                    <a href="{{ route('admin.produk.index') }}" class="btn btn-outline btn-block" style="margin-top:10px">Batal</a>
                @endif
            </form>
        </div>
    </div>
@endsection
