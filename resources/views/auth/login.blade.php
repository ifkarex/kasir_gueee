@extends('layouts.auth')
@php
    $isSuper = $role === 'super_admin';
    $isKasir = $role === 'kasir';
    $action = route($isSuper ? 'superadmin.login.submit' : ($isKasir ? 'kasir.login.submit' : 'tenant.login.submit'));
    $trial = (int) config('kasir.trial_days', 30);
@endphp
@section('title', $isSuper ? 'Masuk Super Admin' : ($isKasir ? 'Masuk Kasir' : 'Masuk Owner'))

{{-- ============ FORMULIR (dipakai semua peran) ============ --}}
@section('content')
@if ($isSuper)
    <div class="a-center">
        <div class="a-card">
            <span class="tag">KHUSUS PENGELOLA PLATFORM</span>
            <h1>Masuk Super Admin</h1>
            <p class="lead">Kelola seluruh client/tenant pada satu platform.</p>
            @include('auth._form')
        </div>
    </div>
@else
    <div class="a-wrap">
        <section class="a-card" aria-labelledby="judul">
            <h1 id="judul">{{ $isKasir ? 'Login Kasir' : 'Login Owner' }}</h1>
            <p class="lead">{{ $isKasir ? 'Gunakan akun yang diberikan Admin Tenant.' : 'Kelola produk, stok, pegawai, dan laporan toko Anda.' }}</p>

            <div class="seg" role="navigation" aria-label="Masuk sebagai">
                <span class="lbl">Masuk sebagai</span>
                <a href="{{ route('tenant.login') }}" class="{{ $isKasir ? '' : 'on' }}" @if(! $isKasir) aria-current="page" @endif>Owner</a>
                <a href="{{ route('kasir.login') }}" class="{{ $isKasir ? 'on' : '' }}" @if($isKasir) aria-current="page" @endif>Kasir</a>
            </div>

            @include('auth._form')

            <p class="swap">
                @if ($isKasir) Belum punya akun? Minta Admin Tenant membuatkannya.
                @else Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a> @endif
            </p>
        </section>

        <aside class="a-panel" aria-label="Penawaran">
            <span class="badge">PENAWARAN BARU</span>
            <div class="big">{{ $trial }}<small>hari gratis</small></div>
            <h2>Coba KasirKu tanpa biaya</h2>
            <p>Catat penjualan, kelola stok, dan pantau laporan toko Anda dari HP maupun laptop.</p>
            <ul class="ticks">
                <li>Kasir cepat dan nyaman di layar HP</li>
                <li>Stok berkurang otomatis setiap transaksi</li>
                <li>Laporan harian dan ekspor Excel</li>
            </ul>
            <a class="cta" href="{{ route('register') }}">Daftar Sekarang</a>
            <p class="fine">Tanpa kartu kredit.</p>
        </aside>
    </div>
@endif
@endsection

@if ($isSuper)
    @section('variant', 'admin')
    @section('simplenav', '1')
@else
    @section('strip')
        <div class="strip">Gratis {{ $trial }} hari untuk pendaftar baru — <a href="{{ route('register') }}">Daftar sekarang</a></div>
    @endsection
@endif
