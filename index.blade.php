@extends('layouts.admin')
@section('title', 'Kelola Pengiriman')
@section('judul', 'Kelola Pengiriman')
@section('sub', 'Isi data pengiriman pesanan.')

@php
    $tglKirim = old('tanggal_kirim', $edit ? $edit->tanggal_kirim->format('Y-m-d') : now()->format('Y-m-d'));
@endphp

@section('content')
    <div class="card" style="margin-bottom:24px">
        <h3 class="card-title" style="margin-bottom:10px">{{ $edit ? 'Ubah pengiriman '.$edit->pesanan->nomor : 'Pesanan siap dikirim' }}</h3>

        @if (! $edit && $siapKirim->isEmpty())
            <p class="muted">Tidak ada pesanan yang menunggu dikirim. Pesanan muncul di sini setelah pembayarannya diterima.</p>
        @else
            <form method="POST" action="{{ $edit ? route('admin.pengiriman.update', $edit) : route('admin.pengiriman.store') }}"
                  class="grid-3">
                @csrf
                @if ($edit) @method('PUT') @endif
                <div class="field">
                    <label for="id_pesanan">Pesanan</label>
                    @if ($edit)
                        <input type="text" value="{{ $edit->pesanan->nomor }} · {{ $edit->pesanan->klien->nama_perusahaan ?? '' }}" readonly>
                    @else
                        <select id="id_pesanan" name="id_pesanan" required>
                            @foreach ($siapKirim as $p)
                                <option value="{{ $p->id_pesanan }}" @selected(old('id_pesanan', $pilihPesanan) == $p->id_pesanan)>{{ $p->nomor }} · {{ $p->klien->nama_perusahaan ?? '' }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="field">
                    <label for="tanggal_kirim">Tanggal kirim</label>
                    <input type="date" id="tanggal_kirim" name="tanggal_kirim" value="{{ $tglKirim }}" required>
                </div>
                <div class="field">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan pengiriman</button>
                    @if ($edit)
                        <a href="{{ route('admin.pengiriman.index') }}" class="small" style="display:block;text-align:center;margin-top:8px">Batal</a>
                    @endif
                </div>
            </form>
        @endif
    </div>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>Pesanan</th><th>Klien</th><th>Kurir</th><th>Tanggal kirim</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $k)
                    <tr class="{{ $edit && $edit->id_pengiriman === $k->id_pengiriman ? 'aktif' : '' }}">
                        <td>{{ $k->pesanan->nomor }}</td>
                        <td>{{ $k->pesanan->klien->nama_perusahaan ?? '-' }}</td>
                        <td>{{ $k->ekspedisi }}</td>
                        <td>{{ $k->tanggal_kirim->translatedFormat('d M Y') }}</td>
                        <td>@include('partials.badge', ['status' => $k->status])</td>
                        <td style="display:flex;gap:8px;align-items:center">
                            <a href="{{ route('admin.pengiriman.index', ['edit' => $k->id_pengiriman]) }}" class="btn btn-outline btn-sm">Edit</a>
                            @if ($k->pesanan->status_pesanan === 'Dikirim')
                                <form method="POST" action="{{ route('admin.pengiriman.tiba', $k) }}"
                                      data-konfirmasi-judul="Pesanan sudah sampai?" data-konfirmasi="Tandai pesanan {{ $k->pesanan->nomor }} sudah sampai di Klien? Klien akan menerima notifikasi dan email." data-konfirmasi-tombol="Ya, sudah sampai">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">Tandai sudah sampai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada data pengiriman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}
@endsection