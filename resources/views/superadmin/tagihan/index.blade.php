@extends('layouts.panel')
@use('App\Support\Format')
@section('title', 'Tagihan')
@section('actions')<a class="btn ghost" href="{{ route('superadmin.tagihan.pengaturan') }}">Pengaturan Harga & Kontak</a>@endsection
@section('content')
<div class="stats">
    <div class="stat"><div class="l">Menunggu Konfirmasi</div><div class="v c-amber">{{ $menunggu }}</div><div class="s">pembayaran perlu diperiksa</div></div>
    <div class="stat"><div class="l">Pemasukan Bulan Ini</div><div class="v c-green">{{ Format::rupiah($pemasukanBulanIni) }}</div><div class="s">tagihan lunas</div></div>
    <div class="stat"><div class="l">Total Pemasukan</div><div class="v c-blue">{{ Format::rupiah($pemasukanTotal) }}</div><div class="s">seluruh tagihan lunas</div></div>
    <div class="stat"><div class="l">Perlu Perhatian</div><div class="v">{{ $perhatian->count() }}</div><div class="s">tenant akan/sudah habis</div></div>
</div>

<h2 class="h2">Daftar Tagihan</h2>
<form class="toolbar" method="GET" action="{{ route('superadmin.tagihan') }}">
    <div class="field"><label for="status">Filter status</label>
        <select class="input" id="status" name="status">
            <option value="">Semua</option>
            @foreach ($statusList as $s)
                <option value="{{ $s }}" @selected($filter === $s)>{{ ['menunggu' => 'Menunggu pembayaran', 'diperiksa' => 'Menunggu konfirmasi', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak', 'batal' => 'Dibatalkan', 'kedaluwarsa' => 'Kedaluwarsa'][$s] }}</option>
            @endforeach
        </select></div>
    <button class="btn orange" type="submit">Terapkan</button>
</form>
<div class="tbl-wrap section">
    <table class="tbl stack">
        <thead><tr><th>Kode</th><th>Tenant</th><th>Paket</th><th>Nominal</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($tagihan as $t)
            <tr>
                <td data-label="Kode">{{ $t->kode }}</td>
                <td data-label="Tenant">{{ $t->tenant?->nama_tenants ?? '-' }}</td>
                <td data-label="Paket">{{ ucfirst($t->paket) }}</td>
                <td data-label="Nominal">{{ Format::rupiah($t->nominal) }}</td>
                <td data-label="Status"><span class="badge {{ $t->kelasStatus() }}">{{ $t->labelStatus() }}</span></td>
                <td data-label="Dibuat">{{ Format::tanggal($t->created_at) }}</td>
                <td data-label="Aksi" class="noLabel"><div class="acts"><a href="{{ route('superadmin.tagihan.show', $t) }}">{{ $t->terbuka() ? 'Periksa' : 'Lihat' }}</a></div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Belum ada tagihan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $tagihan->links() }}

<h2 class="h2">Langganan Perlu Perhatian</h2>
<div class="tbl-wrap">
    <table class="tbl stack">
        <thead><tr><th>Tenant</th><th>Status</th><th>Berakhir</th><th>Sisa</th></tr></thead>
        <tbody>
        @forelse ($perhatian as $r)
            @php $st = $r['st']; @endphp
            <tr>
                <td data-label="Tenant">{{ $r['tenant']->nama_tenants }}</td>
                <td data-label="Status"><span class="badge {{ $st['mode'] === 'habis' ? 'b-red' : ($st['mode'] === 'tenggang' ? 'b-amber' : 'b-blue') }}">{{ $st['label'] }}</span></td>
                <td data-label="Berakhir">{{ Format::tanggal($st['sampai']) }}</td>
                <td data-label="Sisa">{{ $st['sisa'] >= 0 ? $st['sisa'] . ' hari' : 'lewat ' . abs($st['sisa']) . ' hari' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Semua langganan aman (tidak ada yang habis dalam 7 hari).</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
