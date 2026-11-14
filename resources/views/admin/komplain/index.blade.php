@extends('layouts.admin')
@section('title', 'Kelola Komplain')
@section('judul', 'Kelola Komplain')
@section('sub', 'Tinjau komplain dan berikan penyelesaian.')

@section('content')
    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No.</th><th>Klien</th><th>Pesanan</th><th>Alasan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $k)
                    <tr class="{{ $tinjau && $tinjau->id_komplain === $k->id_komplain ? 'aktif' : '' }}">
                        <td>{{ $k->nomor }}</td>
                        <td>{{ $k->pesanan->klien->nama_perusahaan ?? '-' }}</td>
                        <td><a href="{{ route('admin.pesanan.index', ['kelola' => $k->id_pesanan]) }}">{{ $k->pesanan->nomor }}</a></td>
                        <td>{{ $k->alasan_komplain }}</td>
                        <td class="small">{{ $k->tanggal_komplain->translatedFormat('d M Y') }}</td>
                        <td>@include('partials.badge', ['status' => $k->status_komplain])</td>
                        <td><a href="{{ route('admin.komplain.index', array_filter(['tinjau' => $k->id_komplain, 'page' => request('page')])) }}#tinjau" class="btn btn-outline btn-sm">Tinjau</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Belum ada komplain.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}

    @if ($tinjau)
        <div class="panel" id="tinjau">
            <div class="panel-judul"><span>Tinjau {{ $tinjau->nomor }}</span>@include('partials.badge', ['status' => $tinjau->status_komplain])</div>
            <div class="form-samping" style="grid-template-columns:290px 1fr;gap:36px">
                <div>
                    <div class="info-kv"><div class="k">Deskripsi</div><div class="v" style="font-size:14px;white-space:pre-line">{{ $tinjau->deskripsi }}</div></div>
                    @if ($tinjau->bukti_url)
                        <a href="{{ $tinjau->bukti_url }}" target="_blank" rel="noopener" class="bukti" style="min-height:158px;text-decoration:none">
                            @if ($tinjau->bukti_pdf)
                                Bukti pendukung (PDF)<br>Klik untuk membuka
                            @else
                                <img src="{{ $tinjau->bukti_url }}" alt="Foto bukti">
                            @endif
                        </a>
                    @else
                        <div class="bukti" style="min-height:158px">Tidak ada foto bukti</div>
                    @endif
                    <p class="small muted" style="margin-top:10px">Pesanan {{ $tinjau->pesanan->nomor }}: {{ $tinjau->pesanan->ringkasan_produk }}</p>
                </div>
                <form method="POST" action="{{ route('admin.komplain.update', $tinjau) }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="tanggapan_admin">Tanggapan admin</label>
                        <textarea id="tanggapan_admin" name="tanggapan_admin" rows="4" required placeholder="Tulis tanggapan untuk Klien">{{ old('tanggapan_admin', $tinjau->tanggapan_admin) }}</textarea>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1.15fr;gap:16px;align-items:end">
                        <div class="field" style="margin:0">
                            <label for="status_komplain">Status komplain</label>
                            <select id="status_komplain" name="status_komplain">
                                @foreach ($daftarStatus as $s)
                                    <option value="{{ $s }}" @selected(old('status_komplain', $tinjau->status_komplain === 'Diajukan' ? 'Diproses' : $tinjau->status_komplain) === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Simpan tanggapan</button>
                    </div>
                    @if ($tinjau->admin)
                        <p class="small muted" style="margin-top:12px">Terakhir ditanggapi oleh {{ $tinjau->admin->nama_admin }}</p>
                    @endif
                </form>
            </div>
        </div>
    @endif
@endsection
