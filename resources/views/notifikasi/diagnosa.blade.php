@extends('layouts.admin')
@section('title', 'Diagnosa Notifikasi')
@section('judul', 'Diagnosa Notifikasi')
@section('sub', 'Uji simpan notifikasi ke database')

@section('content')
<div class="tabel-wrap" style="padding:20px">
    @if ($galat === null)
        <p><strong>Berhasil.</strong> Notifikasi percobaan tersimpan. Lonceng admin akan menampilkannya dalam beberapa detik. Artinya database sudah benar.</p>
    @else
        <p><strong>Gagal menyimpan notifikasi.</strong> Kirimkan pesan di bawah ini kepada pengembang:</p>
        <pre style="white-space:pre-wrap;word-break:break-word;background:#f4f4f4;padding:12px;border-radius:8px">{{ $galat }}</pre>
    @endif

    <h3 style="margin-top:20px">Struktur tabel notifikasi</h3>
    <div class="tabel-scroll">
        <table class="tabel">
            <thead><tr><th>Kolom</th><th>Kunci</th><th>Extra</th><th>Default</th><th>Boleh NULL</th></tr></thead>
            <tbody>
            @forelse ($kolom as $k)
                <tr>
                    <td data-label="Kolom">{{ $k->COLUMN_NAME }}</td>
                    <td data-label="Kunci">{{ $k->COLUMN_KEY }}</td>
                    <td data-label="Extra">{{ $k->EXTRA }}</td>
                    <td data-label="Default">{{ $k->COLUMN_DEFAULT }}</td>
                    <td data-label="Boleh NULL">{{ $k->IS_NULLABLE }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tabel notifikasi tidak ditemukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
