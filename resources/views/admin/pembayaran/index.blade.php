@extends('layouts.admin')
@section('title', 'Kelola Pembayaran')
@section('judul', 'Kelola Pembayaran')
@section('sub', 'Pantau tagihan dan periksa bukti transfer Klien.')

@section('content')
    @include('partials.filter-tindakan', [
        'jumlah' => $jumlahTindakan, 'aktif' => $perlu,
        'urlSemua' => route('admin.pembayaran.index'), 'urlTindakan' => route('admin.pembayaran.index', ['perlu' => 1]),
    ])
    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No. pesanan</th><th>Klien</th><th>Faktur</th><th>Total</th><th>Bukti transfer</th><th>Tanggal unggah</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $p)
                    @php $tindakan = $p->tindakanAdmin('pembayaran'); @endphp
                    <tr class="{{ $tindakan ? 'perlu-tindakan' : '' }}">
                        <td>{{ $p->nomor }}</td>
                        <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
                        <td>{{ $p->nomor_faktur ?? '-' }}</td>
                        <td>{{ $p->hargaSudahDitetapkan() ? 'Rp '.number_format($p->total, 0, ',', '.') : '-' }}</td>
                        <td>
                            @if ($p->bukti_transfer_url)
                                <a href="{{ $p->bukti_transfer_url }}" target="_blank" rel="noopener">Lihat bukti</a>
                            @else
                                <span class="muted small">{{ $p->bukti_transfer ? \App\Support\Berkas::HILANG : 'Belum ada' }}</span>
                            @endif
                        </td>
                        <td class="small">{{ $p->tanggal_bukti_transfer ? $p->tanggal_bukti_transfer->translatedFormat('d M Y H.i') : '-' }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])@include('partials.tindakan')</td>
                        <td>
                            <a href="{{ route('admin.pesanan.index', ['kelola' => $p->id_pesanan]) }}#kelola" class="btn btn-outline btn-sm">
                                {{ $p->status_pesanan === \App\Models\Pesanan::MENUNGGU_VERIFIKASI ? 'Periksa' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="kosong">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}
@endsection
