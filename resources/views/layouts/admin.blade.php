<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title', 'Dashboard') — Admin Segel Prima</title>
</head>
<body>
@php
    $menuAdmin = [
        ['rute' => 'admin.dashboard', 'label' => 'Dashboard', 'pola' => 'admin.dashboard'],
        ['grup' => 'Katalog', 'isi' => [
            ['admin.produk.index', 'Produk', 'admin.produk.*'],
            ['admin.bahan.index', 'Bahan', 'admin.bahan.*'],
            ['admin.ukuran.index', 'Ukuran', 'admin.ukuran.*'],
            ['admin.warna.index', 'Warna', 'admin.warna.*'],
            ['admin.metode-penyegelan.index', 'Metode Penyegelan', 'admin.metode-penyegelan.*'],
            ['admin.opsi-cetak.index', 'Opsi Cetak', 'admin.opsi-cetak.*'],
        ]],
        ['grup' => 'Transaksi', 'isi' => [
            ['admin.pesanan.index', 'Pesanan', 'admin.pesanan.*'],
            ['admin.pembayaran.index', 'Pembayaran', 'admin.pembayaran.*'],
            ['admin.pengiriman.index', 'Pengiriman', 'admin.pengiriman.*'],
        ]],
        ['grup' => 'Layanan', 'isi' => [
            ['admin.komplain.index', 'Komplain', 'admin.komplain.*'],
            ['admin.faq.index', 'FAQ', 'admin.faq.*'],
        ]],
        ['rute' => 'admin.laporan.index', 'label' => 'Laporan Penjualan', 'pola' => 'admin.laporan.*'],
    ];
@endphp
<div class="admin">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo terang"><span class="teks">Segel Prima</span></a>
        <nav>
            @foreach ($menuAdmin as $m)
                @if (isset($m['grup']))
                    @php
                        $grupAktif = collect($m['isi'])->contains(fn ($i) => request()->routeIs($i[2]));
                        $totalGrup = collect($m['isi'])->sum(fn ($i) => $lencana[$i[0]] ?? 0);
                    @endphp
                    <details class="nav-grup" {{ $grupAktif ? 'open' : '' }}>
                        <summary>{{ $m['grup'] }} <span class="lencana lencana-grup" data-lencana-grup @if ($totalGrup <= 0) hidden @endif>{{ $totalGrup > 99 ? '99+' : $totalGrup }}</span></summary>
                        <div class="nav-isi">
                            @foreach ($m['isi'] as [$rute, $label, $pola])
                                <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'aktif' : '' }}">
                                    <span>{{ $label }}</span>
                                    @if (array_key_exists($rute, $lencana))
                                        <span class="lencana" data-lencana="{{ $rute }}" @if (($lencana[$rute] ?? 0) <= 0) hidden @endif>{{ ($lencana[$rute] ?? 0) > 99 ? '99+' : ($lencana[$rute] ?? 0) }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @else
                    <a href="{{ route($m['rute']) }}" class="{{ request()->routeIs($m['pola']) ? 'aktif' : '' }}">{{ $m['label'] }}</a>
                @endif
            @endforeach
        </nav>
        <a href="{{ route('logout.konfirmasi') }}" class="keluar">Keluar</a>
    </aside>

    <main class="admin-utama">
        <div class="admin-kepala">
            <div style="display:flex;gap:14px;align-items:flex-start">
                <button type="button" class="menu-toggle" data-toggle="#sidebar" aria-label="Menu">☰</button>
                <div>
                    <h1>@yield('judul')</h1>
                    @hasSection('sub')<p>@yield('sub')</p>@endif
                </div>
            </div>
        <div style="display:flex;align-items:center;gap:14px">
            @include('partials.notif-lonceng')
            <span class="pill-admin" title="{{ auth('admin')->user()->email }}">{{ auth('admin')->user()->nama_admin }}</span>
        </div>
        </div>

        @include('partials.alert')
        @yield('content')
    </main>
</div>
@include('partials.toast')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
