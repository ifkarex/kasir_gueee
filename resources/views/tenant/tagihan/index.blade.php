@extends('layouts.panel')
@use('App\Support\Format')
@section('title', 'Tagihan & Langganan')
@section('content')
@php $tgl = $status['sampai'] ? Format::tanggal($status['sampai']) : null; @endphp

<div class="sbox">
    <div><div class="k">Status</div>
        <div class="v">{{ $status['label'] }}
            @if (in_array($status['mode'], ['trial', 'aktif'])) <span class="badge b-green">Aktif</span>
            @elseif ($status['mode'] === 'tenggang') <span class="badge b-amber">Masa tenggang</span>
            @elseif ($status['mode'] === 'habis') <span class="badge b-red">Mode baca saja</span> @endif</div></div>
    <div><div class="k">Berlaku sampai</div><div class="v">{{ $tgl ?? 'Tanpa batas' }}</div></div>
    @if ($status['sisa'] !== null && $status['sisa'] >= 0)
        <div><div class="k">Sisa</div><div class="v">{{ $status['sisa'] }} hari</div></div>
    @elseif ($status['mode'] === 'tenggang')
        <div><div class="k">Sisa masa tenggang</div><div class="v">{{ $status['tenggang_sisa'] }} hari</div></div>
    @endif
</div>

@if ($terbuka)
    <div class="note2">Anda memiliki tagihan <b>{{ $terbuka->kode }}</b> ({{ Format::rupiah($terbuka->nominal) }}) berstatus
        <b>{{ $terbuka->labelStatus() }}</b>. <a href="{{ route('tenant.tagihan.show', $terbuka) }}"><b>Buka tagihan</b></a></div>
@endif

<h2 class="h2">Pilih Paket</h2>
<div class="plans plans-many">
    @foreach (['perdana', 'bulanan', 'tiga_bulan', 'enam_bulan', 'tahunan'] as $key)
        @php $item = $paket[$key]; @endphp
        @if ($key !== 'perdana' || empty($tenant->paket_perdana_digunakan_at))
        <div class="plan {{ $key === 'perdana' ? 'best' : '' }}">
            @if ($key === 'perdana')<span class="tag">Bayar 1, gratis 2 bulan</span>@elseif ($item['hemat'] > 0)<span class="tag">Hemat {{ Format::rupiah($item['hemat']) }}</span>@endif
            <h3>{{ $item['nama'] }}</h3>
            <div class="price">{{ Format::rupiah($item['nominal']) }} <small>/ {{ $item['bulan'] }} bulan</small></div>
            @if ($key === 'perdana')<p>Rp60.000 untuk total 3 bulan masa aktif. Promo hanya sekali per toko.</p>
            @else<p>Perpanjangan {{ $item['bulan'] }} bulan. Masa aktif disambung dari tanggal berakhir.</p>@endif
            <form method="POST" action="{{ route('tenant.tagihan.store') }}" data-once>@csrf
                <input type="hidden" name="paket" value="{{ $key }}">
                <button class="btn {{ $key === 'perdana' ? 'orange' : 'outline' }} block" type="submit">Pilih Paket</button>
            </form>
        </div>
        @endif
    @endforeach
</div>
<p class="hint section">Pembayaran lewat QRIS. Masa aktif baru disambung dari tanggal berakhir, jadi sisa hari Anda tidak hangus.</p>

<h2 class="h2">Riwayat Tagihan</h2>
<div class="tbl-wrap">
    <table class="tbl stack">
        <thead><tr><th>Kode</th><th>Paket</th><th>Nominal</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($riwayat as $t)
            <tr>
                <td data-label="Kode">{{ $t->kode }}</td>
                <td data-label="Paket">{{ $t->namaPaket() }}</td>
                <td data-label="Nominal">{{ Format::rupiah($t->nominal) }}</td>
                <td data-label="Status"><span class="badge {{ $t->kelasStatus() }}">{{ $t->labelStatus() }}</span></td>
                <td data-label="Dibuat">{{ Format::tanggal($t->created_at) }}</td>
                <td data-label="Aksi" class="noLabel"><div class="acts"><a href="{{ route('tenant.tagihan.show', $t) }}">Lihat</a></div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Belum ada tagihan. Pilih paket di atas untuk mulai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $riwayat->links() }}
@endsection
