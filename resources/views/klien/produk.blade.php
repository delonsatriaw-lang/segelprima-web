@extends('layouts.klien')
@section('title', 'Produk')

@section('content')
    <h1 class="judul-halaman">Produk seal</h1>
    @if ($cari !== '')
        <p class="sub-halaman">Hasil pencarian: <strong>"{{ $cari }}"</strong> — <a href="{{ route('produk.index') }}">hapus pencarian</a></p>
    @endif

    <div class="katalog">
        <form class="filter" method="GET" action="{{ route('produk.index') }}" id="formFilter">
            @if ($cari !== '')
                <input type="hidden" name="cari" value="{{ $cari }}">
            @endif
            <h3>Filter</h3>

            <h4>Bahan</h4>
            @foreach ($daftarBahan as $b)
                <label class="check"><input type="checkbox" name="bahan[]" value="{{ $b }}" data-auto-submit @checked(in_array($b, $filter['bahan'], true))> {{ $b }}</label>
            @endforeach

            <h4>Ukuran (diameter)</h4>
            @foreach ($daftarUkuran as $u)
                <label class="check"><input type="checkbox" name="ukuran[]" value="{{ $u }}" data-auto-submit @checked(in_array($u, $filter['ukuran'], true))> {{ \App\Models\Produk::labelUkuran($u) }}</label>
            @endforeach

            <h4>Warna</h4>
            @foreach ($daftarWarna as $w)
                <label class="check"><input type="checkbox" name="warna[]" value="{{ $w }}" data-auto-submit @checked(in_array($w, $filter['warna'], true))> {{ $w }}</label>
            @endforeach

            <noscript><button type="submit" class="btn btn-primary btn-sm">Terapkan</button></noscript>
            @if (array_filter($filter))
                <a href="{{ route('produk.index', $cari !== '' ? ['cari' => $cari] : []) }}" class="small">Reset filter</a>
            @endif
        </form>

        <div>
            <div class="produk-grid tiga">
                @forelse ($produk as $p)
                    @if ($p->tampilDiKatalog())
                    {{-- Seluruh kartu bisa diklik dan langsung membuka form pemesanan produk --}}
                    <a href="{{ route('produk.show', $p) }}" class="produk-card klik" aria-label="Pesan {{ $p->nama_produk }}">
                        <div class="foto">@include('partials.foto-produk', ['produk' => $p])</div>
                        <h3>{{ $p->nama_produk }}</h3>
                        <p class="spes">{{ $p->bahan }} · {{ $p->warna }}</p>
                        <p class="harga-kecil" @if (! $p->bisaDipesan()) style="color:#b42318" @endif>{{ $p->stok_label }}</p>
                        <div class="bawah">
                            <span class="harga">MOQ @angka($p->moq) pcs</span>
                            <span class="btn btn-primary btn-sm">Pesan</span>
                        </div>
                    </a>
                    @else
                    {{-- Produk nonaktif: tetap tampil, tetapi tidak dapat dipesan --}}
                    <div class="produk-card tidak-tersedia" aria-disabled="true">
                        <div class="foto">@include('partials.foto-produk', ['produk' => $p])<span class="label-tidak-tersedia">Tidak tersedia</span></div>
                        <h3>{{ $p->nama_produk }}</h3>
                        <p class="spes">{{ $p->bahan }} · {{ $p->warna }}</p>
                        <p class="harga-kecil" style="color:#b42318">Sementara tidak tersedia</p>
                        <div class="bawah">
                            <span class="harga">MOQ @angka($p->moq) pcs</span>
                            <span class="btn btn-sm btn-nonaktif">Tidak tersedia</span>
                        </div>
                    </div>
                    @endif
                @empty
                    <div class="card muted" style="grid-column:1/-1">Produk dengan filter tersebut belum tersedia.</div>
                @endforelse
            </div>
            {{ $produk->links('partials.pagination') }}
        </div>
    </div>
@endsection
