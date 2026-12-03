@extends('layouts.klien')
@section('title', 'Pesanan '.$pesanan->nomor)

@php
    $kirim = $pesanan->pengiriman;
    $adaHarga = $pesanan->hargaSudahDitetapkan();
    $status = $pesanan->status_pesanan;
    $pesanWa = 'Halo Segel Prima, saya ingin menanyakan pesanan '.$pesanan->nomor.'.';
@endphp

@section('content')
    <div class="judul-status">
        <h1 class="judul-halaman" style="margin:0">Pesanan {{ $pesanan->nomor }}</h1>
        @include('partials.badge', ['status' => $status])
    </div>

    @if ($status === \App\Models\Pesanan::MENUNGGU_HARGA)
        <div class="alert alert-kuning">Surat pemesanan terkirim. Menunggu harga dari kami.</div>
    @endif

    <div class="dua-kolom" style="--sisi:442px">
        <div class="card">
            <h3 class="card-title">Rincian produk</h3>
            @foreach ($pesanan->detail as $d)
                <div class="item-ringkas">
                    <div class="thumb kecil">@include('partials.foto-produk', ['produk' => $d])</div>
                    <div>
                        <strong>{{ $d->nama_produk ?? 'Produk' }} × @angka($d->jumlah_order) pcs</strong>
                        <small>{{ $d->spesifikasi }}</small>
                        @if ($d->file_logo)
                            <small style="display:block">Logo cetak: @if ($d->logo_url)<a href="{{ $d->logo_url }}" target="_blank" rel="noopener">lihat logo</a>@else {{ \App\Support\Berkas::HILANG }}@endif</small>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- Harga satuan, subtotal, dan total ditampilkan jelas dalam daftar rincian (bukan diselipkan di spesifikasi) --}}
            @if ($adaHarga)
                @include('partials.rincian-harga', ['pesanan' => $pesanan])
            @endif

            <div class="info-kv" style="margin-top:40px"><div class="k">Alamat pengiriman</div><div class="v">{{ $pesanan->alamat_pengiriman }}</div></div>
            @if ($pesanan->catatan)
                <div class="info-kv"><div class="k">Catatan</div><div class="v" style="white-space:pre-line">{{ $pesanan->catatan }}</div></div>
            @endif
            <div class="info-kv" style="margin:0"><div class="k">Tanggal pesan</div><div class="v">{{ $pesanan->tanggal_pesan->translatedFormat('d F Y') }}</div></div>
        </div>

        <div>
            <div class="card" style="min-height:250px">
                @if ($kirim)
                    <h3 class="card-title">Informasi pengiriman</h3>
                    <div class="info-kv"><div class="k">Pengantar</div><div class="v">Kurir Internal Segel Prima</div></div>
                    <div class="info-kv"><div class="k">Tanggal kirim</div><div class="v">{{ $kirim->tanggal_kirim->translatedFormat('d F Y') }}</div></div>
                    @if ($kirim->tanggal_terima)
                        <div class="info-kv"><div class="k">Tanggal diterima</div><div class="v">{{ $kirim->tanggal_terima->translatedFormat('d F Y') }}</div></div>
                    @endif
                @else
                    <h3 class="card-title">Status pembayaran</h3>
                    @if ($status === \App\Models\Pesanan::MENUNGGU_HARGA)
                        <p class="muted">Belum ada tagihan. Harga akan dikonfirmasi tim kami setelah surat pemesanan diterima.</p>
                    @elseif ($pesanan->bisaDibayar())
                        @if ($pesanan->pembayaranDitolak())
                            <div class="info-kv"><div class="k">Status pembayaran</div><div class="v">@include('partials.badge', ['status' => $status])</div></div>
                            <div class="alert alert-error" style="margin:0 0 14px">
                                <strong>Bukti transfer ditolak.</strong><br>
                                Alasan: {{ $pesanan->catatan_verifikasi ?: '-' }}<br>
                                Silakan unggah ulang bukti transfer yang benar, atau batalkan pesanan bila tidak jadi.
                            </div>
                        @endif
                        @if ($pesanan->nomor_faktur)
                            <div class="info-kv"><div class="k">Faktur</div><div class="v">{{ $pesanan->nomor_faktur }}</div></div>
                        @endif
                        <p class="muted small">Harga sudah ditetapkan. Transfer sesuai faktur ke rekening PT Segel Prima, lalu unggah bukti transfer.</p>
                    @elseif ($status === \App\Models\Pesanan::MENUNGGU_VERIFIKASI)
                        <div class="info-kv"><div class="k">Status verifikasi</div><div class="v">@include('partials.badge', ['status' => $status])</div></div>
                        <div class="info-kv"><div class="k">Bukti transfer</div><div class="v">
                            @if ($pesanan->bukti_transfer_url)
                                <a href="{{ $pesanan->bukti_transfer_url }}" target="_blank" rel="noopener">Lihat bukti yang diunggah</a>
                            @endif
                        </div></div>
                        @if ($pesanan->tanggal_bukti_transfer)
                            <div class="info-kv"><div class="k">Tanggal unggah</div><div class="v">{{ $pesanan->tanggal_bukti_transfer->translatedFormat('d F Y H.i') }}</div></div>
                        @endif
                        <p class="muted small">Tim kami sedang memeriksa bukti transfer Anda.</p>
                    @elseif ($status === \App\Models\Pesanan::DIBATALKAN)
                        <p class="muted" style="margin-bottom:10px">Pesanan ini dibatalkan.</p>
                        @if ($pesanan->alasan_pembatalan)
                            <div class="info-kv"><div class="k">Alasan pembatalan</div><div class="v" style="white-space:pre-line">{{ $pesanan->alasan_pembatalan }}</div></div>
                        @endif
                        @if ($pesanan->status_refund === \App\Models\Pesanan::REFUND_MENUNGGU)
                            <div class="alert alert-kuning" style="margin:0">
                                <strong>Dana sedang dikembalikan.</strong><br>
                                Pengembalian dana maksimal 1x24 jam, paling lambat {{ $pesanan->batas_refund->translatedFormat('d F Y H.i') }}.
                            </div>
                        @elseif ($pesanan->status_refund === \App\Models\Pesanan::REFUND_SELESAI)
                            <div class="info-kv"><div class="k">Pengembalian dana</div><div class="v">@include('partials.badge', ['status' => $pesanan->status_refund])</div>
                                <div class="hint">{{ $pesanan->tanggal_refund?->translatedFormat('d F Y H.i') }} · {{ $pesanan->keterangan_refund }}
                                    @if ($pesanan->bukti_refund_url) · <a href="{{ $pesanan->bukti_refund_url }}" target="_blank" rel="noopener">Lihat bukti</a> @endif</div></div>
                        @endif
                    @else
                        <p class="muted small">Pembayaran telah dikonfirmasi. Pesanan sedang disiapkan untuk dikirim.</p>
                    @endif
                @endif
            </div>

            <div class="dua-tombol" style="margin-top:20px">
                @if ($pesanan->bisaDibayar())
                    <a href="{{ route('pembayaran.form', $pesanan) }}" class="btn btn-primary">{{ $pesanan->pembayaranDitolak() ? 'Unggah ulang bukti transfer' : 'Bayar via Transfer' }}</a>
                @elseif ($pesanan->bisaDiselesaikan())
                    <a href="{{ route('pesanan.terima', $pesanan) }}" class="btn btn-primary">Pesanan selesai</a>
                @else
                    <a href="{{ route('pesanan.index') }}" class="btn btn-primary">Kembali ke daftar</a>
                @endif

                <a href="{{ route('pesanan.surat', $pesanan) }}" class="btn btn-outline">Unduh Surat Pemesanan</a>

                @if ($pesanan->fakturSiap())
                    <a href="{{ route('pesanan.faktur', $pesanan) }}" class="btn btn-outline">Unduh Faktur</a>
                @endif

                @if ($pesanan->bisaDibatalkan())
                    <a href="{{ route('pesanan.batal', $pesanan) }}" class="btn btn-danger">{{ $pesanan->sudahDibayar() ? 'Batalkan pesanan & minta refund' : 'Batalkan pesanan' }}</a>
                @elseif ($status === \App\Models\Pesanan::MENUNGGU_VERIFIKASI)
                    <p class="small muted" style="margin:0;flex-basis:100%">{{ $pesanan->alasanTidakBisaBatal() }}</p>
                @endif

                @if ($pesanan->bisaDikomplain())
                    <a href="{{ route('komplain.form', ['pesanan' => $pesanan->id_pesanan]) }}" class="btn btn-outline">Ajukan komplain</a>
                @endif
            </div>

            <a href="{{ \App\Services\WhatsApp::tautan($pesanWa) }}" class="btn btn-wa btn-block" style="margin-top:16px" target="_blank" rel="noopener">Tanya info lebih lanjut via WhatsApp</a>

            @if ($pesanan->komplain->isNotEmpty())
                <p class="small muted" style="margin-top:14px">
                    Komplain untuk pesanan ini:
                    @foreach ($pesanan->komplain as $k)
                        <a href="{{ route('komplain.index', ['lihat' => $k->id_komplain]) }}">{{ $k->nomor }}</a> ({{ $k->status_komplain }}){{ $loop->last ? '' : ',' }}
                    @endforeach
                </p>
            @endif
        </div>
    </div>
@endsection
