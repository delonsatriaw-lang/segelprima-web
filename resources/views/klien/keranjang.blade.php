@extends('layouts.klien')
@section('title', 'Keranjang')

@section('content')
    <h1 class="judul-halaman" style="margin-bottom:18px">Keranjang</h1>

    @if ($item->isEmpty())
        <div class="card" style="text-align:center;padding:50px">
            <p class="muted" style="margin-bottom:18px">Keranjang Anda masih kosong.</p>
            <a href="{{ route('produk.index') }}" class="btn btn-primary">Lihat produk</a>
        </div>
    @else
        <div class="dua-kolom">
            <div class="card" style="padding:8px">
                @foreach ($item as $i)
                    <div class="item-keranjang">
                        <div class="thumb">@include('partials.foto-produk', ['produk' => $i->produk])</div>
                        <div>
                            <h3>{{ $i->produk->nama_produk }}</h3>
                            <p class="spes">Metode penyegelan: {{ $i->metode }} · Opsi cetak: {{ $i->opsi }}</p>
                            @if ($i->butuhLogo)
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:8px 0">
                                    @if ($i->logo)
                                        <img src="{{ asset('storage/'.$i->logo) }}" alt="Logo" style="width:44px;height:44px;object-fit:contain;border:1px solid var(--garis);border-radius:8px;background:var(--krem)">
                                        <span class="small">Logo terunggah</span>
                                    @else
                                        <span class="small" style="color:#b42318">Logo belum diunggah</span>
                                    @endif
                                    <form method="POST" action="{{ route('keranjang.logo', $i->kunci) }}" enctype="multipart/form-data" style="display:flex;gap:6px;align-items:center">
                                        @csrf
                                        <input type="file" name="logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required style="max-width:190px;font-size:12px" aria-label="File logo">
                                        <button type="submit" class="btn btn-outline btn-sm">{{ $i->logo ? 'Ganti logo' : 'Unggah logo' }}</button>
                                    </form>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('keranjang.ubah', $i->kunci) }}" class="qty">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="jumlah" value="{{ $i->jumlah }}" min="{{ $i->produk->moq }}" max="{{ max($i->produk->stok, $i->produk->moq) }}" step="1" aria-label="Jumlah pcs">
                                <span class="small">pcs</span>
                                <button type="submit" class="btn btn-outline btn-sm">Ubah</button>
                            </form>
                            @if ($i->jumlah > $i->produk->stok)
                                <span class="small" style="color:#b42318">Melebihi stok ({{ $i->produk->stok_label }}). Kurangi jumlah pesanan.</span>
                            @endif
                            <form method="POST" action="{{ route('keranjang.hapus', $i->kunci) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-hapus">Hapus dari keranjang</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card ringkasan">
                <h3 class="card-title">Ringkasan pesanan</h3>
                <div class="baris"><span>Jenis produk</span><span>{{ $item->count() }}</span></div>
                <div class="total"><span>Total jumlah</span><strong>@angka($totalPcs) pcs</strong></div>
                <p class="muted small" style="margin:0 0 14px">Harga akan dikonfirmasi tim kami setelah pesanan diajukan.</p>
                <a href="{{ route('checkout') }}" class="btn btn-primary btn-block">Lanjut ke checkout</a>
            </div>
        </div>
    @endif
@endsection
