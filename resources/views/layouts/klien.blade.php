<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title', 'Beranda') — ELID</title>
</head>
<body>
@php $klien = auth('klien')->user(); @endphp
<header class="navbar">
    <div class="container">
        <a href="{{ route('beranda') }}" class="logo"><span class="bulat">E</span><span class="teks">ELID</span></a>

        <nav class="nav-menu" id="navMenu">
            <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda', 'chatbot') ? 'aktif' : '' }}">Beranda</a>
            <a href="{{ route('produk.index') }}" class="{{ request()->routeIs('produk.*') ? 'aktif' : '' }}">Produk</a>
            <a href="{{ route('pesanan.index') }}" class="{{ request()->routeIs('pesanan.*', 'keranjang', 'checkout*', 'pembayaran.*') ? 'aktif' : '' }}">Pesanan</a>
            <a href="{{ route('komplain.index') }}" class="{{ request()->routeIs('komplain.*') ? 'aktif' : '' }}">Komplain</a>
        </nav>

        <form class="nav-cari" method="GET" action="{{ route('produk.index') }}">
            <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari seal tutup botol…" aria-label="Cari produk">
        </form>

        <a href="{{ route('keranjang') }}" class="nav-keranjang" aria-label="Keranjang">
            <svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M2 5h5l3 13h13l3-9H8"/><circle cx="12" cy="23" r="1.6" fill="currentColor"/><circle cx="21" cy="23" r="1.6" fill="currentColor"/></svg>
            @if ($jumlahKeranjang > 0)
                <span class="jumlah">{{ $jumlahKeranjang }}</span>
            @endif
        </a>

        @if ($klien)
            @include('partials.notif-lonceng')

            <div style="position:relative">
                <button type="button" class="nav-akun" data-toggle="#menuAkun">
                    <span class="avatar">{{ $klien->inisial }}</span>
                    <span class="nama">{{ $klien->nama_pendek }}</span>
                </button>
                <div class="dropdown" id="menuAkun">
                    <a href="{{ route('akun') }}">Akun saya</a>
                    <a href="{{ route('pesanan.index') }}">Pesanan saya</a>
                    <a href="{{ route('komplain.index') }}">Komplain saya</a>
                    <a href="{{ route('notifikasi.index') }}">Notifikasi</a>
                    <a href="{{ route('chatbot') }}">Asisten ELID (chatbot)</a>
                    <a href="{{ route('logout.konfirmasi') }}">Keluar</a>
                </div>
            </div>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk</a>
        @endif

        <button type="button" class="nav-toggle" data-toggle="#navMenu" aria-label="Menu">☰</button>
    </div>
</header>

<main class="halaman">
    <div class="container">
        @include('partials.alert', ['tanpaDaftarError' => $tanpaDaftarError ?? false])
        @include('partials.banner-verifikasi')
        @yield('content')
    </div>
</main>

<footer class="footer-klien">
    <div class="container">
        <p>PT Elid Inti Kemasan · Pemesanan seal tutup botol untuk perusahaan</p>
        <a href="{{ \App\Services\WhatsApp::tautan('Halo ELID, saya ingin bertanya tentang pemesanan seal tutup botol.') }}" class="btn btn-wa btn-sm" target="_blank" rel="noopener">Tanya info lebih lanjut via WhatsApp</a>
    </div>
</footer>

@unless (request()->routeIs('chatbot'))
    <a href="{{ route('chatbot') }}" class="fab-chat" aria-label="Buka chatbot">
        <svg viewBox="0 0 32 32" fill="#fff"><path d="M6 6h20a3 3 0 0 1 3 3v11a3 3 0 0 1-3 3H13l-6 5v-5H6a3 3 0 0 1-3-3V9a3 3 0 0 1 3-3z"/></svg>
    </a>
@endunless

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>