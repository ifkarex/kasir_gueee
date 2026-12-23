<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#132a6b">
    <title>@yield('title', 'Masuk') · KasirKu</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/kasir/auth.css') }}?v={{ filemtime(public_path('assets/kasir/auth.css')) }}">
    <script src="{{ asset('assets/kasir/auth.js') }}?v={{ filemtime(public_path('assets/kasir/auth.js')) }}" defer></script>
</head>
<body class="auth @yield('variant')">
<header class="a-nav"><div class="a-nav-in">
    @hasSection('simplenav')
        {{-- Subdomain Super Admin: tanpa tautan ke halaman publik --}}
        <span class="a-brand"><span class="a-mark">K</span>KasirKu Admin</span>
    @else
        <a class="a-brand" href="{{ route('portal') }}"><span class="a-mark">K</span>KasirKu</a>
        <nav class="a-menu" aria-label="Navigasi utama">
            <a href="{{ route('portal') }}#solusi">Solusi Bisnis</a>
            <a href="{{ route('portal') }}#fitur">Produk &amp; Fitur</a>
            <a href="{{ route('portal') }}#mulai">Cara Mulai</a>
            <a href="{{ route('portal') }}#harga">Harga</a>
            <a href="{{ route('portal') }}#faq">FAQ</a>
        </nav>
        <nav class="a-links" aria-label="Menu">
            <a class="a-link" href="{{ route('register') }}">Daftar</a>
            <a class="a-btn-sm" href="{{ route('tenant.login') }}">Masuk</a>
        </nav>
    @endif
</div></header>

@yield('strip')

<main class="a-main">
    @yield('content')
</main>

<footer class="a-foot">© {{ date('Y') }} KasirKu</footer>
</body>
</html>
