@extends('layouts.auth')
@section('title', 'Daftar Gratis ' . $trialDays . ' Hari')

@section('strip')
    <div class="strip">Gratis {{ $trialDays }} hari, tanpa kartu kredit</div>
@endsection

@section('content')
<div class="a-wrap reg">
    <section class="a-card" aria-labelledby="judul">
        <h1 id="judul">Daftar Akun Owner</h1>
        <p class="lead">Buat toko Anda dan langsung mulai berjualan.</p>

        <div class="note"><b>Gratis {{ $trialDays }} hari</b> masa percobaan untuk pendaftaran pertama. Tidak perlu kartu kredit.</div>

        <form method="POST" action="{{ route('register.submit') }}" data-once autocomplete="on" novalidate>
            @csrf
            <div class="hp" aria-hidden="true">
                <label for="website">Jangan diisi</label>
                <input id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="g2">
                <div class="f">
                    <label for="nama">Nama Lengkap</label>
                    <input id="nama" name="nama" class="in @error('nama') bad @enderror" value="{{ old('nama') }}" maxlength="100" required autofocus autocomplete="name" placeholder="Ahmad Ifkar">
                    @error('nama')<div class="e" role="alert">{{ $message }}</div>@enderror
                </div>
                <div class="f">
                    <label for="nama_tenants">Nama Usaha</label>
                    <input id="nama_tenants" name="nama_tenants" class="in @error('nama_tenants') bad @enderror" value="{{ old('nama_tenants') }}" maxlength="100" required autocomplete="organization" placeholder="Toko Ifkar">
                    @error('nama_tenants')<div class="e" role="alert">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="f">
                <label for="kategori_usaha">Jenis Usaha <span class="opt">(opsional)</span></label>
                <input id="kategori_usaha" name="kategori_usaha" list="jenis" class="in @error('kategori_usaha') bad @enderror" value="{{ old('kategori_usaha') }}" maxlength="60" placeholder="mis. Sembako">
                <datalist id="jenis">
                    @foreach (['Sembako', 'Kuliner / Kafe', 'Fashion', 'Elektronik', 'Pet Shop', 'Apotek', 'Kebutuhan Rumah'] as $j)<option value="{{ $j }}">@endforeach
                </datalist>
                @error('kategori_usaha')<div class="e" role="alert">{{ $message }}</div>@enderror
            </div>

            <div class="f">
                <label for="email">E-Mail</label>
                <input id="email" name="email" type="email" class="in @error('email') bad @enderror" value="{{ old('email') }}" maxlength="150" required autocomplete="email" autocapitalize="none" placeholder="nama@contoh.com">
                @error('email')<div class="e" role="alert">{{ $message }}</div>@enderror
            </div>

            <div class="g2">
                <div class="f">
                    <label for="password">Password</label>
                    <div class="pw">
                        <input id="password" name="password" type="password" class="in @error('password') bad @enderror" minlength="8" maxlength="100" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                        <button type="button" data-toggle-pass="password" aria-pressed="false">Lihat</button>
                    </div>
                    @error('password')<div class="e" role="alert">{{ $message }}</div>@enderror
                </div>
                <div class="f">
                    <label for="password_confirmation">Ulangi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="in" minlength="8" maxlength="100" required autocomplete="new-password" placeholder="Ketik ulang">
                </div>
            </div>

            <button class="btn accent" type="submit">Daftar &amp; Mulai Gratis {{ $trialDays }} Hari</button>
        </form>

        <p class="swap">Sudah punya akun? <a href="{{ route('tenant.login') }}">Masuk</a></p>
    </section>

    <aside class="a-panel" aria-label="Penawaran">
        <span class="badge">GRATIS</span>
        <div class="big">{{ $trialDays }}<small>hari</small></div>
        <h2>Masa percobaan pertama</h2>
        <p>Mulai dari nol: tambah produk, buat akun kasir, lalu catat penjualan pertama Anda hari ini juga.</p>
        <ul class="ticks">
            <li>Akun Owner langsung aktif setelah daftar</li>
            <li>Kelola produk, stok, dan akun kasir</li>
            <li>Kasir bisa dipakai di HP dan laptop</li>
            <li>Laporan penjualan dan ekspor Excel</li>
        </ul>
        <p class="fine">Tanpa kartu kredit.</p>
    </aside>
</div>
@endsection
