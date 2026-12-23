@extends('layouts.panel')
@section('title', 'Pengaturan Tagihan')
@section('actions')<a class="btn ghost" href="{{ route('superadmin.tagihan') }}">← Kembali</a>@endsection
@section('content')
<form class="card form" method="POST" action="{{ route('superadmin.tagihan.pengaturan.simpan') }}" data-once>
    @csrf
    <h2 class="h2">Harga</h2>
    <div class="field"><label for="harga_bulanan">Harga bulanan (Rp)</label>
        <input class="input @error('harga_bulanan') invalid @enderror" id="harga_bulanan" name="harga_bulanan" type="number" min="1000" step="1000" value="{{ old('harga_bulanan', $v['harga_bulanan']) }}" required>
        @error('harga_bulanan')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="harga_tiga_bulan">Harga 3 bulan (Rp)</label>
        <input class="input @error('harga_tiga_bulan') invalid @enderror" id="harga_tiga_bulan" name="harga_tiga_bulan" type="number" min="1000" step="1000" value="{{ old('harga_tiga_bulan', $v['harga_tiga_bulan']) }}" required>
        @error('harga_tiga_bulan')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="harga_enam_bulan">Harga 6 bulan (Rp)</label>
        <input class="input @error('harga_enam_bulan') invalid @enderror" id="harga_enam_bulan" name="harga_enam_bulan" type="number" min="1000" step="1000" value="{{ old('harga_enam_bulan', $v['harga_enam_bulan']) }}" required>
        @error('harga_enam_bulan')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="harga_tahunan">Harga tahunan / penawaran 1 tahun (Rp)</label>
        <input class="input @error('harga_tahunan') invalid @enderror" id="harga_tahunan" name="harga_tahunan" type="number" min="1000" step="1000" value="{{ old('harga_tahunan', $v['harga_tahunan']) }}" required>
        @error('harga_tahunan')<div class="err">{{ $message }}</div>@enderror
        <div class="hint">Perubahan harga hanya berlaku untuk tagihan baru.</div></div>
    <div class="field"><label for="masa_tenggang_hari">Masa tenggang setelah habis (hari)</label>
        <input class="input @error('masa_tenggang_hari') invalid @enderror" id="masa_tenggang_hari" name="masa_tenggang_hari" type="number" min="0" max="30" value="{{ old('masa_tenggang_hari', $v['masa_tenggang_hari']) }}" required>
        @error('masa_tenggang_hari')<div class="err">{{ $message }}</div>@enderror
        <div class="hint">Setelah masa tenggang, aplikasi tenant menjadi mode baca saja.</div></div>

    <div class="hint">Harga Langganan Perdana tetap Rp60.000 untuk total 3 bulan (bayar 1 bulan, bonus 2 bulan) dan tidak diubah dari formulir ini.</div>

    <h2 class="h2">Kontak (tampil di halaman awal)</h2>
    <div class="field"><label for="kontak_wa">WhatsApp</label>
        <input class="input @error('kontak_wa') invalid @enderror" id="kontak_wa" name="kontak_wa" value="{{ old('kontak_wa', $v['kontak_wa']) }}" placeholder="mis. 6281234567890">
        @error('kontak_wa')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="kontak_email">Email</label>
        <input class="input @error('kontak_email') invalid @enderror" id="kontak_email" name="kontak_email" type="email" value="{{ old('kontak_email', $v['kontak_email']) }}" placeholder="halo@contoh.com">
        @error('kontak_email')<div class="err">{{ $message }}</div>@enderror</div>
    <button class="btn orange" type="submit">Simpan</button>
</form>
@endsection
