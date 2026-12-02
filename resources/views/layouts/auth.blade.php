<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title') — Segel Prima</title>
</head>
<body>
<div class="auth">
    <div class="auth-kiri">
        <a href="{{ request()->routeIs('admin.login') ? route('admin.login') : route('beranda') }}" class="logo terang"><span class="teks">Segel Prima</span></a>
        <h1>@yield('kiri-judul')</h1>
        <p class="sub">@yield('kiri-sub')</p>
        <ul>@yield('kiri-poin')</ul>
        <div class="auth-gambar"><img src="{{ asset('images/login-seal.jpg') }}" alt="Seal tutup botol Segel Prima"></div>
    </div>
    <div class="auth-kanan">
        <div class="auth-form">
            @yield('content')
        </div>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
