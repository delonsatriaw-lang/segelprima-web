@extends('layouts.klien')
@section('title', 'Komplain Saya')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <h1 class="judul-halaman" style="margin:0">Komplain saya</h1>
        @if ($bisaKomplain)
            <a href="{{ route('komplain.form') }}" class="btn btn-primary btn-sm">+ Ajukan komplain</a>
        @endif
    </div>

    <div class="dua-kolom" style="--sisi:400px">
        <div class="tabel-wrap">
            <div class="tabel-scroll">
                <table class="tabel">
                    <thead><tr><th>No.</th><th>Pesanan</th><th>Alasan</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($komplain as $k)
                        <tr class="{{ $dipilih && $dipilih->id_komplain === $k->id_komplain ? 'aktif' : '' }}">
                            <td><a href="{{ route('komplain.index', ['lihat' => $k->id_komplain]) }}" class="baris">{{ $k->nomor }}</a></td>
                            <td><a href="{{ route('pesanan.show', $k->pesanan) }}" class="baris">{{ $k->pesanan->nomor }}</a></td>
                            <td><a href="{{ route('komplain.index', ['lihat' => $k->id_komplain]) }}" class="baris">{{ $k->alasan_komplain }}</a></td>
                            <td>@include('partials.badge', ['status' => $k->status_komplain])</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="kosong">Belum ada komplain.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="min-height:276px">
            <h3 class="card-title" style="margin-bottom:8px">Tanggapan admin</h3>
            @if ($dipilih)
                <p class="small muted" style="font-weight:600;margin-bottom:14px">{{ $dipilih->nomor }} · {{ $dipilih->alasan_komplain }}</p>
                <div class="tanggapan">
                    @if ($dipilih->tanggapan_admin)
                        {{ $dipilih->tanggapan_admin }}
                    @else
                        <span class="muted">Belum ada tanggapan. Komplain Anda sedang menunggu ditinjau admin.</span>
                    @endif
                </div>
                @if ($dipilih->solusi)
                    <div class="info-kv" style="margin-top:14px"><div class="k">Penyelesaian</div><div class="v" style="font-size:14px">{{ $dipilih->teks_solusi }}</div></div>
                @endif
                @if ($dipilih->solusi === 'Refund')
                    <div class="info-kv"><div class="k">Dana dikembalikan</div><div class="v" style="font-size:14px">
                        Rp {{ number_format((float) $dipilih->nominal_refund, 0, ',', '.') }}
                        @if ($dipilih->bukti_refund_url) · <a href="{{ $dipilih->bukti_refund_url }}" target="_blank" rel="noopener">Lihat bukti transfer</a> @endif
                    </div></div>
                @endif
                @if ($dipilih->pengirimanUlang)
                    @php $ulang = $dipilih->pengirimanUlang; @endphp
                    <div class="info-kv"><div class="k">Pengiriman ulang barang</div><div class="v" style="font-size:14px">
                        @include('partials.badge', ['status' => $ulang->status])
                        <span class="small muted" style="display:block;margin-top:6px">
                            @if ($ulang->tanggal_terima) Sampai {{ $ulang->tanggal_terima->translatedFormat('d M Y') }}
                            @elseif ($ulang->tanggal_kirim) Dikirim {{ $ulang->tanggal_kirim->translatedFormat('d M Y') }} oleh {{ $ulang->ekspedisi }}
                            @else Barang pengganti sedang disiapkan
                            @endif
                        </span>
                        @if ($ulang->catatan) <span class="small" style="display:block;margin-top:4px;white-space:pre-line">{{ $ulang->catatan }}</span> @endif
                    </div></div>
                @endif
                @if ($dipilih->keterangan_selesai)
                    <div class="info-kv"><div class="k">Keterangan penyelesaian</div><div class="v" style="font-size:14px;white-space:pre-line">{{ $dipilih->keterangan_selesai }}</div></div>
                @endif
                <p class="small muted" style="margin-top:12px">Diajukan {{ $dipilih->tanggal_komplain->translatedFormat('d M Y H.i') }}</p>
            @else
                <p class="muted">Pilih komplain untuk melihat tanggapan.</p>
            @endif
        </div>
    </div>
@endsection
