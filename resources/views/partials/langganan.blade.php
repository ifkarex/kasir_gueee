@inject('lg', 'App\Services\LanggananService')
@php
    $lgUser = auth()->user();
    $lgSt = ($lgUser && $lgUser->tenant_id) ? $lg->status($lgUser->tenant) : null;
    $lgOwner = $lgUser && $lgUser->role === 'admin_tenant';
@endphp
<link rel="stylesheet" href="{{ asset('assets/kasir/tagihan.css') }}?v={{ filemtime(public_path('assets/kasir/tagihan.css')) }}">
<script src="{{ asset('assets/kasir/tagihan.js') }}?v={{ filemtime(public_path('assets/kasir/tagihan.js')) }}" defer></script>
@if ($lgSt && ! request()->routeIs('tenant.tagihan*'))
    @php $tgl = $lgSt['sampai'] ? \App\Support\Format::tanggal($lgSt['sampai']) : ''; @endphp
    @if ($lgSt['mode'] === 'habis')
        <div class="bn bad" role="alert"><span><b>Mode baca saja.</b> Langganan berakhir pada {{ $tgl }}. Data aman, tetapi perubahan dan transaksi baru dinonaktifkan.</span>
            @if ($lgOwner)<a href="{{ route('tenant.tagihan') }}">Perpanjang sekarang</a>@else<span>Hubungi pemilik toko.</span>@endif</div>
    @elseif ($lgSt['mode'] === 'tenggang')
        <div class="bn warn" role="alert"><span><b>Langganan berakhir.</b> Masa tenggang tersisa {{ $lgSt['tenggang_sisa'] }} hari, setelah itu aplikasi menjadi mode baca saja.</span>
            @if ($lgOwner)<a href="{{ route('tenant.tagihan') }}">Perpanjang sekarang</a>@else<span>Hubungi pemilik toko.</span>@endif</div>
    @elseif ($lgOwner && in_array($lgSt['mode'], ['trial', 'aktif'], true) && ($lgSt['mode'] === 'trial' || $lgSt['sisa'] <= 7))
        <div class="bn {{ $lgSt['sisa'] <= 7 ? 'warn' : 'info' }}"><span>
            <b>{{ $lgSt['label'] }}:</b> sisa {{ $lgSt['sisa'] }} hari (sampai {{ $tgl }}).</span>
            <a href="{{ route('tenant.tagihan') }}">{{ $lgSt['mode'] === 'trial' ? 'Lihat paket' : 'Perpanjang' }}</a></div>
    @endif
@endif
