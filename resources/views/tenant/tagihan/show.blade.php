@extends('layouts.panel')
@use('App\Support\Format')
@section('title', 'Pembayaran ' . $tagihan->kode)
@section('actions')<a class="btn ghost" href="{{ route('tenant.tagihan') }}">← Kembali</a>@endsection
@section('content')
@php
    $menunggu = $tagihan->status === 'menunggu';
    $sisa = ($menunggu && $tagihan->kedaluwarsa_pada) ? max(0, (int) now()->diffInSeconds($tagihan->kedaluwarsa_pada, false)) : 0;
    $payload = $attempt->qris_payload ?? ('KASIRKU|' . $tagihan->payment_id . '|' . $tagihan->nominal);
@endphp
<div class="paycard" id="paycard"
     data-status="{{ $tagihan->status }}" data-url="{{ route('tenant.tagihan.status', $tagihan) }}" data-sisa="{{ $sisa }}">
    <div class="ph">
        <h2 class="h2 m0">QRIS</h2>
        <span class="badge {{ $tagihan->kelasStatus() }}" id="payBadge">{{ $tagihan->labelStatus() }}</span>
    </div>

    <div class="hint m0">Total dibayar</div>
    <div class="amt">{{ Format::rupiah($tagihan->nominal) }}</div>

    @if ($menunggu)
        <div class="qrbox">
            <canvas id="qrCanvas" width="240" height="240" data-qr="{{ $payload }}" aria-label="Kode QRIS pembayaran"></canvas>
            <div class="cap">QR demo sandbox — gunakan tombol simulasi untuk menyelesaikan demo</div>
        </div>
        <div class="timer"><span>Sisa waktu <b id="payTimer">--:--</b></span>
            <button type="button" class="btn ghost sm" id="payCek">Cek sekarang</button></div>
        @if ($demo)
            <form class="payform" method="POST" action="{{ route('tenant.tagihan.bayar', $tagihan) }}" data-once>@csrf
                <button class="btn orange block" type="submit">Simulasi pembayaran (sandbox)</button></form>
        @endif
    @elseif ($tagihan->status === 'lunas')
        <div class="done"><div class="tick">✓</div><b>Pembayaran berhasil</b>
            <span>Masa aktif sampai {{ Format::tanggal($tagihan->periode_selesai) }}</span></div>
    @elseif ($tagihan->status === 'kedaluwarsa')
        <div class="note2">QR sudah kedaluwarsa (batas waktu bayar {{ config('kasir.qris_menit', 15) }} menit).</div>
        <form method="POST" action="{{ route('tenant.tagihan.qrbaru', $tagihan) }}" data-once>@csrf
            <button class="btn orange block" type="submit">Buat QR baru</button></form>
    @else
        <div class="note2">Tagihan ini {{ strtolower($tagihan->labelStatus()) }}.</div>
        <a class="btn orange block" href="{{ route('tenant.tagihan') }}">Buat tagihan baru</a>
    @endif

    <dl class="rows">
        <div><dt>Langganan {{ $tagihan->namaPaket() }}</dt><dd>{{ Format::rupiah($tagihan->nominal) }}</dd></div>
        <div><dt>Biaya layanan</dt><dd>Gratis</dd></div>
        <div><dt>Kode tagihan</dt><dd>{{ $tagihan->kode }}</dd></div>
        @if ($tagihan->payment_id)
        <div><dt>ID pembayaran</dt><dd class="mono">{{ $tagihan->payment_id }}
            <button type="button" class="copy" data-copy="{{ $tagihan->payment_id }}">Salin</button></dd></div>
        @endif
    </dl>

    @if ($menunggu || $tagihan->status === 'kedaluwarsa')
        <form method="POST" action="{{ route('tenant.tagihan.batal', $tagihan) }}" data-confirm="Batalkan tagihan ini?">
            @csrf <button class="linkbtn act-red" type="submit">Batalkan tagihan</button></form>
    @endif
</div>
<script src="{{ asset('assets/kasir/qrcode.js') }}?v={{ filemtime(public_path('assets/kasir/qrcode.js')) }}" defer></script>
@endsection
