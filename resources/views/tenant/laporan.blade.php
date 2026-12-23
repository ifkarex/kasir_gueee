@extends('layouts.panel')
@use('App\Support\Format')
@section('title', 'Laporan Penjualan')
@section('periode', 'Periode: ' . Format::periode($from, $to))
@section('content')
<link rel="stylesheet" href="{{ asset('assets/kasir/kalender.css') }}?v={{ filemtime(public_path('assets/kasir/kalender.css')) }}">
@php
    $hariIni = now()->format('Y-m-d');
    $bln = $kalender['bulan'];
    $q = fn (array $x) => route('tenant.laporan', $x);
    $satuHari = $from->isSameDay($to);
@endphp
<div class="chips" aria-label="Pilih cepat">
    <a class="chip {{ $satuHari && $to->isToday() ? 'on' : '' }}" href="{{ $q(['dari' => $hariIni, 'sampai' => $hariIni]) }}">Hari ini</a>
    <a class="chip {{ $satuHari && $to->isYesterday() ? 'on' : '' }}" href="{{ $q(['dari' => now()->subDay()->format('Y-m-d'), 'sampai' => now()->subDay()->format('Y-m-d')]) }}">Kemarin</a>
    <a class="chip" href="{{ $q(['dari' => now()->subDays(6)->format('Y-m-d'), 'sampai' => $hariIni]) }}">7 hari terakhir</a>
    <a class="chip" href="{{ $q(['dari' => now()->startOfMonth()->format('Y-m-d'), 'sampai' => $hariIni]) }}">Bulan ini</a>
</div>

<section class="section">
    <div class="cal">
        <div class="cal-h">
            <a class="btn outline sm" href="{{ $q(['dari' => $from->format('Y-m-d'), 'sampai' => $to->format('Y-m-d'), 'bulan' => $kalender['prev']]) }}" aria-label="Bulan sebelumnya">‹</a>
            <div><b>{{ $bln->copy()->locale('id')->translatedFormat('F Y') }}</b><div class="hint m0">Total penjualan {{ Format::rupiah($kalender['total']) }}</div></div>
            @if ($kalender['next'])
                <a class="btn outline sm" href="{{ $q(['dari' => $from->format('Y-m-d'), 'sampai' => $to->format('Y-m-d'), 'bulan' => $kalender['next']]) }}" aria-label="Bulan berikutnya">›</a>
            @else
                <span class="btn outline sm off" aria-hidden="true">›</span>
            @endif
        </div>
        <div class="cal-g cal-w"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div>
        @foreach ($kalender['minggu'] as $minggu)
            <div class="cal-g">
                @foreach ($minggu as $h)
                    @php $kls = 'd' . ($h['dalam'] ? '' : ' out') . ($h['hariIni'] ? ' today' : '') . ($h['dipilih'] ? ' sel' : '') . ($h['omzet'] > 0 ? ' has' : ''); @endphp
                    @if ($h['depan'] || ! $h['dalam'])
                        <span class="{{ $kls }}"><i>{{ $h['tgl']->day }}</i></span>
                    @else
                        <a class="{{ $kls }}" href="{{ $q(['dari' => $h['tgl']->format('Y-m-d'), 'sampai' => $h['tgl']->format('Y-m-d'), 'bulan' => $bln->format('Y-m')]) }}"
                           aria-label="{{ Format::tanggal($h['tgl']) }}: {{ $h['jumlah'] }} transaksi, {{ Format::rupiah($h['omzet']) }}">
                            <i>{{ $h['tgl']->day }}</i>
                            @if ($h['omzet'] > 0)<b>{{ Format::rupiahSingkat($h['omzet']) }}</b><em>{{ $h['jumlah'] }} trx</em>@endif
                        </a>
                    @endif
                @endforeach
            </div>
        @endforeach
        <div class="hint">Klik tanggal untuk melihat laporan harian. Penjualan dari kasir masuk otomatis.</div>
    </div>
</section>

<form class="toolbar" method="GET" action="{{ route('tenant.laporan') }}">
    <div class="field"><label for="dari">Dari</label><input class="input" type="date" id="dari" name="dari" value="{{ $from->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}"></div>
    <div class="field"><label for="sampai">Sampai</label><input class="input" type="date" id="sampai" name="sampai" value="{{ $to->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}"></div>
    <button class="btn" type="submit">Terapkan</button>
    <a class="btn outline" href="{{ route('tenant.laporan.ekspor', ['dari' => $from->format('Y-m-d'), 'sampai' => $to->format('Y-m-d')]) }}">Ekspor Excel</a>
</form>
@error('dari')<div class="alert bad">{{ $message }}</div>@enderror
@error('sampai')<div class="alert bad">{{ $message }}</div>@enderror

<div class="stats">
    <div class="stat"><div class="l">Total Pendapatan</div><div class="v c-green">{{ Format::rupiah($ringkas['omzet']) }}</div></div>
    <div class="stat"><div class="l">Jumlah Transaksi</div><div class="v">{{ $ringkas['jumlah'] }}</div></div>
    <div class="stat"><div class="l">Rata-rata / Transaksi</div><div class="v c-blue">{{ Format::rupiah($ringkas['rata']) }}</div></div>
</div>

<section class="section">
    <h2 class="h2">Tren Pendapatan Harian</h2>
    <div class="card">
        @include('partials.bars', ['items' => $harian->map(fn ($h) => ['omzet' => $h['omzet'], 'label' => $h['tanggal']->format('j')])])
    </div>
</section>

<section class="section">
    <h2 class="h2">{{ $satuHari ? 'Semua Transaksi ' . Format::tanggal($from) : 'Transaksi Terbaru' }}</h2>
    <div class="tbl-wrap"><table class="tbl stack">
        <thead><tr><th>No. Transaksi</th><th>Kasir</th><th>Total</th><th>Waktu</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($terbaru as $t)
            <tr>
                <td data-label="No. Transaksi">#{{ $t->no_transaksi }}</td><td data-label="Kasir">{{ $t->kasir?->nama }}</td>
                <td data-label="Total">{{ Format::rupiah($t->total_bayar) }}</td>
                <td data-label="Waktu">{{ $t->created_at->format('H:i') }}{{ $t->created_at->isToday() ? '' : ' · ' . $t->created_at->format('d/m') }}</td>
                <td data-label="Status"><span class="badge {{ $t->isSelesai() ? 'b-green' : 'b-red' }}">{{ $t->isSelesai() ? 'Selesai' : 'Dibatalkan' }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Tidak ada transaksi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<div class="grid2 eq">
    <section>
        <h2 class="h2">Per Produk</h2>
        <div class="tbl-wrap"><table class="tbl">
            <thead><tr><th>Produk</th><th class="num">Qty</th><th class="num">Omzet</th></tr></thead>
            <tbody>@forelse ($perProduk as $p)<tr><td>{{ $p->nama }}</td><td class="num">{{ (int) $p->qty }}</td><td class="num">{{ Format::rupiah($p->omzet) }}</td></tr>
            @empty<tr><td colspan="3" class="empty">-</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <section>
        <h2 class="h2">Per Kasir</h2>
        <div class="tbl-wrap"><table class="tbl">
            <thead><tr><th>Kasir</th><th class="num">Transaksi</th><th class="num">Omzet</th></tr></thead>
            <tbody>@forelse ($perKasir as $p)<tr><td>{{ $p->nama }}</td><td class="num">{{ (int) $p->jml }}</td><td class="num">{{ Format::rupiah($p->omzet) }}</td></tr>
            @empty<tr><td colspan="3" class="empty">-</td></tr>@endforelse</tbody>
        </table></div>
    </section>
</div>
@endsection
