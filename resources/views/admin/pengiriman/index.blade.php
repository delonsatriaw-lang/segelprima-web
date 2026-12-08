@extends('layouts.admin')
@section('title', 'Kelola Pengiriman')
@section('judul', 'Kelola Pengiriman')
@section('sub', 'Isi data pengiriman pesanan dan barang kirim ulang dari komplain.')

@php
    $ubah = $edit ?? $editUlang;
    $tglKirim = old('tanggal_kirim', $ubah ? $ubah->tanggal_kirim->format('Y-m-d') : now()->format('Y-m-d'));
    $adaAntrean = $siapKirim->isNotEmpty() || $siapKirimUlang->isNotEmpty();
@endphp

@section('content')
    <div class="card" style="margin-bottom:24px">
        <h3 class="card-title" style="margin-bottom:10px">
            @if ($edit) Ubah pengiriman {{ $edit->pesanan->nomor }}
            @elseif ($editUlang) Ubah kirim ulang {{ $editUlang->komplain->nomor }} ({{ $editUlang->pesanan->nomor }})
            @else
                <span class="judul-antrean">Pesanan siap dikirim
                    @if ($adaAntrean)
                        <span class="tindakan" style="margin:0"><i aria-hidden="true"></i>{{ $siapKirim->count() + $siapKirimUlang->count() }} menunggu dikirim</span>
                    @endif
                </span>
            @endif
        </h3>

        @if (! $ubah && ! $adaAntrean)
            <p class="muted">Tidak ada pesanan yang menunggu dikirim. Pesanan muncul di sini setelah pembayarannya diterima, dan barang kirim ulang muncul setelah komplain diproses dengan penyelesaian "Kirim ulang barang".</p>
        @else
            <form method="POST" class="grid-3"
                  action="{{ $edit ? route('admin.pengiriman.update', $edit) : ($editUlang ? route('admin.pengiriman.ulang.update', $editUlang) : route('admin.pengiriman.store')) }}">
                @csrf
                @if ($ubah) @method('PUT') @endif
                <div class="field">
                    <label for="kiriman">Pesanan</label>
                    @if ($edit)
                        <input type="text" value="{{ $edit->pesanan->nomor }} · {{ $edit->pesanan->klien->nama_perusahaan ?? '' }}" readonly>
                    @elseif ($editUlang)
                        <input type="text" value="{{ $editUlang->pesanan->nomor }} · Kirim ulang {{ $editUlang->komplain->nomor }}" readonly>
                    @else
                        <select id="kiriman" name="kiriman" required>
                            @if ($siapKirim->isNotEmpty())
                                <optgroup label="Pesanan baru">
                                    @foreach ($siapKirim as $p)
                                        <option value="p-{{ $p->id_pesanan }}" @selected(old('kiriman', $pilih) === 'p-'.$p->id_pesanan)>{{ $p->nomor }} · {{ $p->klien->nama_perusahaan ?? '' }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($siapKirimUlang->isNotEmpty())
                                <optgroup label="Kirim ulang (komplain)">
                                    @foreach ($siapKirimUlang as $u)
                                        <option value="u-{{ $u->id_pengiriman_ulang }}" @selected(old('kiriman', $pilih) === 'u-'.$u->id_pengiriman_ulang)>{{ $u->pesanan->nomor }} · Kirim ulang {{ $u->komplain->nomor }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        @error('kiriman') <div class="error">{{ $message }}</div> @enderror
                    @endif
                </div>
                <div class="field">
                    <label for="tanggal_kirim">Tanggal kirim</label>
                    <input type="date" id="tanggal_kirim" name="tanggal_kirim" value="{{ $tglKirim }}" required>
                    @error('tanggal_kirim') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan pengiriman</button>
                    @if ($ubah)
                        <a href="{{ route('admin.pengiriman.index') }}" class="small" style="display:block;text-align:center;margin-top:8px">Batal</a>
                    @endif
                </div>
            </form>
        @endif
    </div>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>Pesanan</th><th>Klien</th><th>Kurir</th><th>Tanggal kirim</th><th>Tanggal sampai</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $b)
                    @php
                        $k = $b->data;
                        $ulang = $b->ulang;
                        $refund = $b->refund;
                        // Baris menampilkan pengiriman terakhir: kirim ulang bila ada, selain itu pengiriman awal
                        $kini = $ulang && $ulang->tanggal_kirim ? $ulang : $k;
                        $status = $ulang ? $ulang->status : ($refund ? 'Dana Dikembalikan' : $k->status);
                        $aktif = ($edit && $edit->id_pengiriman === $k->id_pengiriman)
                            || ($ulang && $editUlang && $editUlang->id_pengiriman_ulang === $ulang->id_pengiriman_ulang);
                        $sedangDikirim = $ulang
                            ? $ulang->status === \App\Models\PengirimanUlang::DIKIRIM
                            : $k->pesanan->status_pesanan === \App\Models\Pesanan::DIKIRIM;
                        $tindakan = $ulang && ! $ulang->tanggal_kirim ? 'Kirim barang pengganti' : null;
                        $adaCatatan = $ulang || $refund;
                    @endphp
                    <tr class="{{ $aktif ? 'aktif' : '' }} {{ $tindakan ? 'perlu-tindakan' : '' }}">
                        <td style="white-space:nowrap">{{ $k->pesanan->nomor }}</td>
                        <td>{{ $k->pesanan->klien->nama_perusahaan ?? '-' }}</td>
                        <td>{{ $kini->ekspedisi }}</td>
                        <td>{{ $kini->tanggal_kirim ? $kini->tanggal_kirim->translatedFormat('d M Y') : '-' }}</td>
                        <td>
                            @if ($kini->tanggal_terima)
                                {{ $kini->tanggal_terima->translatedFormat('d M Y') }}
                            @elseif ($sedangDikirim)
                                <form method="POST" action="{{ $ulang ? route('admin.pengiriman.ulang.tiba', $ulang) : route('admin.pengiriman.tiba', $k) }}"
                                      data-konfirmasi-judul="Tandai sudah sampai?"
                                      data-konfirmasi="{{ $ulang ? 'Barang kirim ulang '.$ulang->komplain->nomor.' (pesanan '.$k->pesanan->nomor.')' : 'Pesanan '.$k->pesanan->nomor }} akan ditandai sudah sampai di klien."
                                      data-konfirmasi-tombol="Ya, sudah sampai">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap">Tandai sudah sampai</button>
                                </form>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>@include('partials.badge', ['status' => $status])@include('partials.tindakan')</td>
                        <td>
                            @if ($ulang && ! $ulang->tanggal_kirim)
                                <a href="{{ route('admin.pengiriman.index', ['kirim' => 'u-'.$ulang->id_pengiriman_ulang]) }}" class="btn btn-outline btn-sm" style="white-space:nowrap">Isi pengiriman</a>
                            @elseif ($ulang)
                                <a href="{{ route('admin.pengiriman.index', ['edit_ulang' => $ulang->id_pengiriman_ulang]) }}" class="btn btn-outline btn-sm">Edit</a>
                            @else
                                <a href="{{ route('admin.pengiriman.index', ['edit' => $k->id_pengiriman]) }}" class="btn btn-outline btn-sm">Edit</a>
                            @endif
                        </td>
                    </tr>
                    @if ($adaCatatan)
                        <tr class="{{ $aktif ? 'aktif' : '' }} {{ $tindakan ? 'perlu-tindakan' : '' }}">
                            <td colspan="7" class="small muted" style="padding-top:0;border-top:0">
                                @if ($ulang)
                                    Kirim ulang untuk komplain <a href="{{ route('admin.komplain.index', ['tinjau' => $ulang->id_komplain]) }}#tinjau">{{ $ulang->komplain->nomor }}</a>: {{ $ulang->catatan }}
                                    @if ($ulang->tanggal_kirim)
                                        · Pengiriman awal {{ $k->ekspedisi }}, dikirim {{ $k->tanggal_kirim?->translatedFormat('d M Y') ?? '-' }}@if ($k->tanggal_terima), sampai {{ $k->tanggal_terima->translatedFormat('d M Y') }}@endif
                                    @endif
                                @else
                                    Komplain <a href="{{ route('admin.komplain.index', ['tinjau' => $refund->id_komplain]) }}#tinjau">{{ $refund->nomor }}</a> diselesaikan dengan pengembalian dana sebesar @rupiah($refund->nominal_refund) kepada Klien@if ($refund->tanggal_selesai) pada {{ $refund->tanggal_selesai->translatedFormat('d M Y') }}@endif. Barang tidak dikirim ulang.
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="kosong">Belum ada data pengiriman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}
@endsection
