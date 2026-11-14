@extends('layouts.klien')
@section('title', 'Pembayaran')

@section('content')
    <h1 class="judul-halaman">Pembayaran</h1>
    <p class="sub-halaman">Transfer ke rekening PT Elid Inti Kemasan sesuai faktur, lalu unggah bukti transfer.</p>

    @if ($pesanan->catatan_verifikasi)
        <div class="alert alert-error">
            <strong>Bukti transfer sebelumnya ditolak.</strong>
            Alasan: {{ $pesanan->catatan_verifikasi }} Silakan unggah ulang bukti transfer yang benar.
        </div>
    @endif

    <div class="dua-kolom">
        <div class="card">
            <h3 class="card-title">Rekening tujuan transfer</h3>
            <div class="info-kv"><div class="k">Nama bank</div><div class="v">{{ $bank['nama'] }}</div></div>
            <div class="info-kv"><div class="k">Nomor rekening</div><div class="v besar">{{ $bank['nomor_rekening'] }}</div></div>
            <div class="info-kv"><div class="k">Atas nama</div><div class="v">{{ $bank['atas_nama'] }}</div></div>

            <h3 class="card-title" style="margin-top:28px" id="unggah">Unggah bukti transfer</h3>
            <form method="POST" action="{{ route('pembayaran.unggah', $pesanan) }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="bukti_transfer">Bukti transfer (JPG, JPEG, PNG, atau PDF, maks. 2 MB)</label>
                    <input type="file" id="bukti_transfer" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
                    @error('bukti_transfer') <div class="error">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary btn-block">Kirim bukti transfer</button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title">Total pembayaran</h3>
            <div style="font-size:32px;font-weight:800;color:var(--hijau-tua)">@rupiah($pesanan->total)</div>
            <p class="muted small" style="margin:8px 0 18px">No. pesanan {{ $pesanan->nomor }}@if ($pesanan->nomor_faktur) · Faktur {{ $pesanan->nomor_faktur }}@endif</p>
            @if ($pesanan->fakturSiap())
                <a href="{{ route('pesanan.faktur', $pesanan) }}" class="btn btn-outline btn-block">Unduh Faktur</a>
            @endif
            <a href="{{ route('pesanan.show', $pesanan) }}" class="btn btn-outline btn-block" style="margin-top:10px">Kembali ke pesanan</a>
        </div>
    </div>
@endsection
