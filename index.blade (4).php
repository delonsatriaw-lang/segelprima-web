@extends('layouts.admin')
@section('title', 'Kelola FAQ')
@section('judul', 'Kelola FAQ')
@section('sub', 'Tambah, ubah, atau hapus data. FAQ aktif dipakai sebagai sumber jawaban chatbot.')

@php
    $buka = $edit || $errors->any();
    $v = fn ($k, $d = '') => old($k, $edit ? $edit->$k : $d);
@endphp

@section('content')
    <div class="baris-aksi">
        @unless ($edit)
            <button type="button" class="btn btn-primary" data-toggle="#formFaq" style="min-width:167px">+ Tambah data</button>
        @endunless
    </div>

    <div id="formFaq" class="card {{ $buka ? '' : 'hidden' }}" data-kelas="hidden" style="margin-bottom:24px">
        <div class="panel-judul">{{ $edit ? 'Ubah FAQ' : 'Tambah FAQ' }}</div>
        <form method="POST" action="{{ $edit ? route('admin.faq.update', $edit) : route('admin.faq.store') }}">
            @csrf
            @if ($edit) @method('PUT') @endif
            <div class="grid-2 rapat">
                <div class="field">
                    <label for="kategori_faq">Kategori</label>
                    <input type="text" id="kategori_faq" name="kategori_faq" list="daftarKategori" maxlength="64" value="{{ $v('kategori_faq') }}" placeholder="Contoh: Pemesanan" required>
                    <datalist id="daftarKategori">
                        @foreach ($kategori as $kat)
                            <option value="{{ $kat }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="field">
                    <label for="kata_kunci">Kata kunci (pisahkan dengan koma)</label>
                    <input type="text" id="kata_kunci" name="kata_kunci" maxlength="255" value="{{ $v('kata_kunci') }}" placeholder="moq, minimal">
                </div>
            </div>
            <div class="field">
                <label for="pertanyaan">Pertanyaan</label>
                <input type="text" id="pertanyaan" name="pertanyaan" value="{{ $v('pertanyaan') }}" placeholder="Berapa minimal pemesanan?" required>
            </div>
            <div class="field">
                <label for="jawaban">Jawaban</label>
                <textarea id="jawaban" name="jawaban" rows="3" required placeholder="Jawaban yang akan diberikan chatbot">{{ $v('jawaban') }}</textarea>
            </div>
            <label class="check"><input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $edit ? $edit->status_aktif : true))> Aktif (dipakai chatbot)</label>
            <div style="display:flex;gap:12px;margin-top:12px">
                <button type="submit" class="btn btn-primary">Simpan</button>
                @if ($edit)
                    <a href="{{ route('admin.faq.index') }}" class="btn btn-outline">Batal</a>
                @else
                    <button type="button" class="btn btn-outline" data-toggle="#formFaq">Batal</button>
                @endif
            </div>
        </form>
    </div>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>Kategori</th><th>Pertanyaan</th><th>Kata kunci</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $f)
                    <tr class="{{ $edit && $edit->id_faq === $f->id_faq ? 'aktif' : '' }}">
                        <td><strong style="font-weight:600">{{ $f->kategori_faq }}</strong></td>
                        <td>{{ $f->pertanyaan }}</td>
                        <td>{{ $f->kata_kunci ?: '-' }}</td>
                        <td>@include('partials.badge', ['status' => $f->status_aktif ? 'Aktif' : 'Nonaktif'])</td>
                        <td>
                            <div class="aksi">
                                <a href="{{ route('admin.faq.index', ['edit' => $f->id_faq]) }}" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.faq.destroy', $f) }}" data-konfirmasi-judul="Hapus FAQ?" data-konfirmasi="FAQ ini akan dihapus dan tidak lagi dipakai chatbot." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="kosong">Belum ada FAQ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
