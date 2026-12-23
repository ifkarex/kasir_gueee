@extends('layouts.auth')
@section('title', 'Lupa password')
@section('content')
<div class="a-center">
    <div class="a-card">
        <h1>Lupa password?</h1>
        <p class="lead">Demi keamanan, kata sandi tidak dikirim lewat e-mail. Hubungi atasan Anda untuk mengatur ulang:</p>
        <ul class="ticks dark">
            <li><b>Kasir</b> → hubungi Admin Tenant</li>
            <li><b>Admin Tenant (Owner)</b> → hubungi pengelola KasirKu</li>
        </ul>
        <p class="swap"><a href="{{ route('tenant.login') }}">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
