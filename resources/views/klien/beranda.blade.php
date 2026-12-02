@extends('layouts.klien')
@section('title', 'Beranda')

@section('content')
    <section class="hero">
        <div class="isi">
            <span class="kicker">Pemesanan seal tutup botol untuk perusahaan</span>
            <h1>Seal tutup botol<br>yang pas untuk produk Anda</h1>
            <p>Pilih bahan, ukuran, dan warna, lalu tentukan metode penyegelan dan cetak logo dalam satu alur.</p>
            <div class="aksi">
                <a href="{{ route('produk.index') }}" class="btn btn-primary btn-lg">Lihat produk</a>
                <a href="{{ route('chatbot') }}" class="btn btn-ghost btn-lg">Tanya asisten</a>
            </div>
        </div>
        <img src="{{ asset('images/hero-seal.jpg') }}" alt="Seal tutup botol Segel Prima" class="hero-gambar">
    </section>

    <section class="keunggulan">
        <div class="item">
            <span class="ikon-k"><svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/></svg></span>
            <div><strong>Minimal 100 pcs</strong><small>Cocok untuk kebutuhan produksi</small></div>
        </div>
        <div class="item">
            <span class="ikon-k"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg></span>
            <div><strong>Cetak logo sendiri</strong><small>Unggah logo saat memesan</small></div>
        </div>
        <div class="item">
            <span class="ikon-k"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12l3 3 5-6"/></svg></span>
            <div><strong>Stok terlihat jelas</strong><small>Tahu ketersediaan sebelum memesan</small></div>
        </div>
        <div class="item">
            <span class="ikon-k"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span>
            <div><strong>Harga dari tim kami</strong><small>Harga dikonfirmasi tim kami setelah pesanan diajukan</small></div>
        </div>
    </section>

    <h2 class="judul-seksi">Produk populer</h2>
    <p class="sub-seksi">Seal aluminium foil siap dipesan dalam jumlah besar.</p>

    <div class="produk-grid">
        @forelse ($produkPopuler as $p)
            {{-- Seluruh kartu bisa diklik dan langsung membuka form pemesanan produk (tamu diarahkan ke halaman masuk) --}}
            <a href="{{ route('produk.show', $p) }}" class="produk-card klik" aria-label="Pesan {{ $p->nama_produk }}">
                <div class="foto">@include('partials.foto-produk', ['produk' => $p])</div>
                <h3>{{ $p->nama_produk }}</h3>
                <p class="harga-kecil">MOQ @angka($p->moq) pcs · {{ $p->stok_label }}</p>
                <div class="bawah">
                    <span class="btn btn-primary btn-sm">Pesan</span>
                </div>
            </a>
        @empty
            <p class="muted">Belum ada produk.</p>
        @endforelse
    </div>

    <h2 class="judul-seksi">Cara memesan</h2>
    <p class="sub-seksi">Empat langkah dari memilih seal sampai barang dikirim.</p>
    <div class="langkah-grid">
        <div class="langkah"><div class="no">1</div><h3>Pilih produk</h3><p>Tentukan bahan, ukuran (diameter), dan warna seal.</p></div>
        <div class="langkah"><div class="no">2</div><h3>Atur pesanan</h3><p>Pilih metode penyegelan, opsi cetak, dan jumlah; unggah logo bila perlu.</p></div>
        <div class="langkah"><div class="no">3</div><h3>Ajukan pesanan</h3><p>Konfirmasi pesanan, surat pemesanan dibuat, lalu tunggu harga dari kami.</p></div>
        <div class="langkah"><div class="no">4</div><h3>Bayar &amp; terima barang</h3><p>Transfer sesuai faktur, unggah bukti transfer, lalu pantau pesanan sampai dikirim.</p></div>
    </div>

    <section class="cta">
        <div>
            <h2>Butuh bantuan memilih seal?</h2>
            <p>Asisten Segel Prima siap menjawab soal ukuran, bahan, dan cara memesan.</p>
        </div>
        <a href="{{ route('chatbot') }}" class="btn btn-primary btn-lg">Tanya asisten Segel Prima</a>
    </section>
@endsection
