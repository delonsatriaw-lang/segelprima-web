@extends('layouts.admin')
@section('title', 'Buat Laporan Penjualan')
@section('judul', 'Buat Laporan Penjualan')
@section('sub', 'Tentukan periode dan format laporan.')

@section('content')
    <div class="form-samping" style="--sisi:342px">
        <form method="POST" action="{{ route('admin.laporan.buat') }}" class="card" style="min-height:350px">
            @csrf
            <h3 class="card-title" style="margin-bottom:8px">Parameter laporan</h3>
            <div class="grid-2">
                <div class="field">
                    <label for="tanggal_mulai">Tanggal mulai</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $awal) }}" required>
                </div>
                <div class="field">
                    <label for="tanggal_akhir">Tanggal akhir</label>
                    <input type="date" id="tanggal_akhir" name="tanggal_akhir" value="{{ old('tanggal_akhir', $akhir) }}" required>
                </div>
            </div>
            <div class="field" style="margin-top:10px">
                <span class="label">Format laporan</span>
                <div class="format-pilih">
                    <label><input type="radio" name="format_file" value="PDF" @checked(old('format_file', 'PDF') === 'PDF')><span>PDF</span></label>
                    <label><input type="radio" name="format_file" value="Excel" @checked(old('format_file') === 'Excel')><span>Excel</span></label>
                </div>
            </div>
            <div class="baris-tombol" style="margin-top:30px">
                <button type="submit" class="btn btn-primary btn-lg">Buat laporan</button>
                <button type="submit" formmethod="GET" formaction="{{ route('admin.laporan.index') }}" class="btn btn-outline btn-lg" title="Hitung ringkasan tanpa menyimpan laporan">Pratinjau</button>
            </div>
        </form>

        <div class="kartu-gelap" style="min-height:350px">
            <div class="k">Ringkasan periode</div>
            <div class="v" style="font-size:26px;margin-top:16px">@rupiah($ringkasan['total'])</div>
            <small>total penjualan</small>
            <div class="v" style="font-size:26px;margin-top:40px">{{ $ringkasan['jumlah'] }}</div>
            <small>jumlah pesanan</small>
            <small style="margin-top:auto;font-size:11.5px">{{ \Illuminate\Support\Carbon::parse($awal)->translatedFormat('j M Y') }} – {{ \Illuminate\Support\Carbon::parse($akhir)->translatedFormat('j M Y') }} · pesanan dengan pembayaran diterima</small>
        </div>
    </div>

    <h2 style="font-size:18px;margin:34px 0 14px">Riwayat laporan</h2>
    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>Periode</th><th>Total penjualan</th><th>Jumlah pesanan</th><th>Format</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($riwayat as $l)
                    <tr>
                        <td><a href="{{ route('admin.laporan.show', $l) }}" class="baris"><strong style="font-weight:600">{{ $l->periode_label }}</strong></a></td>
                        <td>@rupiah($l->total_penjualan)</td>
                        <td>{{ $l->jumlah_pesanan }}</td>
                        <td>{{ $l->format_file }}</td>
                        <td class="small">{{ $l->tanggal_dibuat->translatedFormat('d M Y H.i') }}<br><span class="muted">{{ $l->admin->nama_admin ?? '-' }}</span></td>
                        <td>
                            <div class="aksi">
                                <a href="{{ route('admin.laporan.show', $l) }}" class="btn btn-outline btn-sm">Lihat</a>
                                <form method="POST" action="{{ route('admin.laporan.destroy', $l) }}" data-konfirmasi-judul="Hapus laporan?" data-konfirmasi="Laporan dan file PDF-nya akan dihapus permanen." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada laporan yang dibuat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
