@extends('layouts.auth')
@section('title', 'Aplikasi Kasir untuk Toko Anda')
@inject('lg', 'App\Services\LanggananService')
@php
    $trial = (int) config('kasir.trial_days', 30);
    $paket = $lg->paket();
    $tenggang = $lg->masaTenggang();
    $wa = \App\Support\Pengaturan::get('kontak_wa');
    $mail = \App\Support\Pengaturan::get('kontak_email');
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

@section('strip')
    <div class="strip">Gratis {{ $trial }} hari untuk pendaftar baru — <a href="{{ route('register') }}">Daftar sekarang</a></div>
@endsection

@section('content')
<section class="hero">
    <div>
        <span class="badge">COBA GRATIS {{ $trial }} HARI</span>
        <h1>Kasir toko <em>lebih mudah</em>, dari HP maupun laptop</h1>
        <p class="lead">Catat penjualan, kelola stok produk, dan lihat laporan harian toko Anda dalam satu aplikasi.</p>
        <div class="btns">
            <a class="btn accent" href="{{ route('register') }}">Coba Gratis {{ $trial }} Hari</a>
            <a class="btn ghost" href="{{ route('tenant.login') }}">Masuk</a>
        </div>
    </div>
    <div class="who">
        <h3>Masuk sebagai</h3>
        <a href="{{ route('tenant.login') }}"><b>Owner</b><span>Kelola produk, stok, pegawai, dan laporan</span></a>
        <a href="{{ route('kasir.login') }}"><b>Kasir</b><span>Catat transaksi penjualan</span></a>
    </div>
</section>

<section class="sec alt" id="solusi"><div class="sec-in">
    <div class="sec-h">
        <span class="eyebrow">Solusi Bisnis</span>
        <h2>Cocok untuk berbagai jenis usaha</h2>
        <p>Satu aplikasi kasir yang bisa menyesuaikan dengan cara Anda berjualan.</p>
    </div>
    <div class="cards">
        <div class="cc"><div class="ico">T</div><h3>Toko &amp; Warung</h3><p>Penjualan cepat untuk sembako, kelontong, dan toko harian dengan stok yang selalu terpantau.</p></div>
        <div class="cc"><div class="ico">F</div><h3>Kafe &amp; Makanan</h3><p>Catat pesanan dan menu dengan cepat, termasuk saat jam ramai.</p></div>
        <div class="cc"><div class="ico">B</div><h3>Fashion &amp; Butik</h3><p>Kelola ragam produk dan stok barang yang cepat berganti.</p></div>
        <div class="cc"><div class="ico">U</div><h3>Usaha Lainnya</h3><p>Apotek, bengkel, laundry, atau usaha lain — tambahkan jenis usaha Anda sendiri.</p></div>
    </div>
</div></section>

<section class="sec" id="fitur">
    <div class="sec-h">
        <span class="eyebrow">Produk &amp; Fitur</span>
        <h2>Semua yang dibutuhkan untuk kelola toko</h2>
        <p>Dari kasir sampai laporan, tersedia untuk Owner dan Kasir.</p>
    </div>
    <div class="cards c3">
        <div class="cc"><div class="ico">K</div><h3>Kasir Cepat</h3><p>Antarmuka sederhana yang nyaman dipakai di HP, tablet, maupun laptop.</p></div>
        <div class="cc"><div class="ico">S</div><h3>Stok Otomatis</h3><p>Stok berkurang otomatis setiap transaksi, sehingga tidak ada barang yang terlewat.</p></div>
        <div class="cc"><div class="ico">L</div><h3>Laporan Harian</h3><p>Pantau omzet dan penjualan, lalu ekspor ke Excel kapan saja.</p></div>
        <div class="cc"><div class="ico">P</div><h3>Kelola Produk</h3><p>Tambah, ubah, dan atur produk beserta harga dan stoknya.</p></div>
        <div class="cc"><div class="ico">A</div><h3>Akun Pegawai</h3><p>Buat akun Kasir untuk tiap pegawai dengan hak akses yang terbatas.</p></div>
        <div class="cc"><div class="ico">M</div><h3>Aman</h3><p>Data tiap toko terpisah dan hanya bisa diakses oleh pemiliknya.</p></div>
    </div>
</section>

<section class="sec alt" id="mulai"><div class="sec-in">
    <div class="sec-h">
        <span class="eyebrow">Cara Mulai</span>
        <h2>Mulai berjualan dalam 3 langkah</h2>
    </div>
    <div class="steps">
        <div class="step"><h3>Daftar gratis</h3><p>Isi data toko dan email. Masa percobaan {{ $trial }} hari langsung aktif, tanpa kartu kredit.</p></div>
        <div class="step"><h3>Tambah produk &amp; kasir</h3><p>Masukkan produk, harga, stok, dan buat akun untuk pegawai Anda.</p></div>
        <div class="step"><h3>Mulai berjualan</h3><p>Catat transaksi pertama dan pantau laporan toko setiap hari.</p></div>
    </div>
</div></section>

<section class="sec" id="harga">
    <div class="sec-h">
        <span class="eyebrow">Harga</span>
        <h2>Mulai gratis {{ $trial }} hari, lalu pilih paket</h2>
        <p>Pilih masa langganan yang sesuai. Alur QRIS tersedia dalam mode simulasi sandbox untuk demonstrasi.</p>
    </div>
    <div class="prices">
        <div class="price-card promo">
            <span class="ribbon">Penawaran perdana</span>
            <h3>Langganan Perdana</h3>
            <div class="pr">{{ $rp(60000) }}<small> / 3 bulan</small></div>
            <p class="was">Bayar 1 bulan, gratis 2 bulan. Hanya sekali per toko.</p>
            <ul class="ticks dark"><li>Total masa aktif 3 bulan</li><li>Semua fitur kasir, stok, dan laporan</li><li>Berlaku satu kali untuk setiap toko</li></ul>
            <a class="btn accent" href="{{ route('register') }}">Daftar lalu pilih Langganan Perdana</a>
        </div>
        <div class="price-card">
            <h3>Bulanan</h3>
            <div class="pr">{{ $rp($paket['bulanan']['nominal']) }}<small> / bulan</small></div>
            <ul class="ticks dark"><li>Semua fitur kasir, stok, dan laporan</li><li>Akun Owner dan Kasir</li><li>Perpanjang kapan saja</li></ul>
            <a class="btn ghost" href="{{ route('register') }}">Coba Gratis {{ $trial }} Hari</a>
        </div>
        <div class="price-card">
            <h3>3 Bulan</h3>
            <div class="pr">{{ $rp($paket['tiga_bulan']['nominal']) }}<small> / 3 bulan</small></div>
            <ul class="ticks dark"><li>Semua fitur paket bulanan</li><li>Lebih praktis dari perpanjangan bulanan</li></ul>
            <a class="btn ghost" href="{{ route('register') }}">Daftar</a>
        </div>
        <div class="price-card">
            <h3>6 Bulan</h3>
            <div class="pr">{{ $rp($paket['enam_bulan']['nominal']) }}<small> / 6 bulan</small></div>
            <ul class="ticks dark"><li>Semua fitur paket bulanan</li><li>Langganan jangka menengah</li></ul>
            <a class="btn ghost" href="{{ route('register') }}">Daftar</a>
        </div>
        <div class="price-card best">
            @if ($paket['tahunan']['hemat'] > 0)<span class="ribbon">Hemat {{ $rp($paket['tahunan']['hemat']) }}</span>@endif
            <h3>Tahunan</h3>
            <div class="pr">{{ $rp($paket['tahunan']['nominal']) }}<small> / tahun</small></div>
            <p class="was">Setara 12 bulan, harga normal {{ $rp($paket['tahunan']['normal']) }}</p>
            <ul class="ticks dark"><li>Semua fitur paket bulanan</li><li>Penawaran khusus 1 tahun</li><li>Tidak perlu perpanjang tiap bulan</li></ul>
            <a class="btn accent" href="{{ route('register') }}">Daftar</a>
        </div>
    </div>
</section>

<section class="sec alt" id="faq"><div class="sec-in">
    <div class="sec-h">
        <span class="eyebrow">FAQ</span>
        <h2>Pertanyaan yang sering diajukan</h2>
    </div>
    <div class="faq">
        <details><summary>Apakah benar gratis {{ $trial }} hari? Perlu kartu kredit?</summary>
            <p>Benar. Setelah mendaftar, masa percobaan {{ $trial }} hari langsung aktif dan Anda tidak perlu memasukkan kartu kredit.</p></details>
        <details><summary>Apa yang terjadi setelah masa percobaan habis?</summary>
            <p>Anda mendapat masa tenggang {{ $tenggang }} hari. Setelah itu aplikasi menjadi mode baca saja: data tetap aman dan bisa dilihat, tetapi transaksi baru dan perubahan data dinonaktifkan sampai langganan diperpanjang. Data tidak dihapus.</p></details>
        <details><summary>Bagaimana cara membayar?</summary>
            <p>Masuk sebagai Owner, buka menu <b>Tagihan &amp; Langganan</b>, pilih paket, lalu ikuti alur QRIS. Pada mode demo, pembayaran disimulasikan melalui gateway sandbox; bukan transaksi uang sungguhan. QR demo berlaku 15 menit dan bisa diterbitkan ulang.</p></details>
        <details><summary>Apakah langganan diperpanjang otomatis?</summary>
            <p>Tidak. Setiap perpanjangan dibuat lewat tagihan baru, jadi Anda tidak ditagih tanpa sepengetahuan Anda. Jika masih aktif, masa baru disambung dari tanggal berakhir sehingga sisa hari tidak hangus.</p></details>
        <details><summary>Apakah bisa dipakai di HP dan laptop?</summary>
            <p>Bisa. Tampilan Owner dan Kasir menyesuaikan layar HP, tablet, maupun laptop lewat browser, tanpa perlu menginstal aplikasi.</p></details>
        <details><summary>Siapa saja yang bisa memakai aplikasi ini?</summary>
            <p>Owner (Admin Tenant) mengelola produk, stok, pegawai, laporan, dan tagihan. Kasir hanya mencatat transaksi penjualan dengan akun yang dibuatkan Owner.</p></details>
        <details><summary>Apakah data toko saya aman?</summary>
            <p>Data tiap toko dipisahkan dan hanya bisa diakses oleh akun toko tersebut. Sesi login diperiksa di setiap permintaan, dan percobaan login yang salah berulang akan mengunci akun sementara.</p></details>
        <details><summary>Saya lupa kata sandi, bagaimana?</summary>
            <p>Kasir menghubungi Owner, dan Owner menghubungi admin platform. Lihat <a href="{{ route('lupa') }}">panduan lupa kata sandi</a>.</p></details>
    </div>
</div></section>

<section class="sec" id="kontak">
    <div class="sec-h">
        <span class="eyebrow">Kontak</span>
        <h2>Butuh bantuan?</h2>
        <p>Tim kami siap membantu pendaftaran, pembayaran, dan penggunaan aplikasi.</p>
    </div>
    <div class="contact">
        @if ($wa)<a class="btn accent" href="https://wa.me/{{ ltrim($wa, '+') }}" rel="noopener">WhatsApp {{ $wa }}</a>@endif
        @if ($mail)<a class="btn ghost" href="mailto:{{ $mail }}">{{ $mail }}</a>@endif
        @if (! $wa && ! $mail)<p class="lead">Kontak admin akan segera tersedia di halaman ini.</p>@endif
    </div>
</section>

<section class="cta-band"><div class="cta-in">
    <h2>Siap mencoba KasirKu?</h2>
    <p>Gratis {{ $trial }} hari untuk pendaftaran pertama. Tanpa kartu kredit.</p>
    <a class="btn accent" href="{{ route('register') }}">Daftar &amp; Mulai Gratis</a>
</div></section>
@endsection
