<?php

return [
    // Batas keamanan login (SRS UC-01: terkunci 15 menit setelah 5 kali gagal)
    'max_login_attempts' => 5,
    'lock_minutes'       => 15,

    // Masa hidup sesi (token opaque tersimpan di basis data) — Bab 6: TTL + cek tiap permintaan
    'session_ttl_hours'  => 8,
    'session_cookie'     => 'kasir_session',

    // Aturan bisnis
    'void_minutes'       => 15,  // batas waktu kasir membatalkan transaksi (FR-KAS-04)
    'low_stock'          => 5,   // stok <= angka ini dianggap "menipis"
    'trx_start'          => 1000,

    // Domain (kosong = semua host, cocok untuk pengembangan lokal tanpa subdomain)
    'app_domain'         => env('APP_DOMAIN'),         // mis. kasirku.id
    'superadmin_domain'  => env('SUPERADMIN_DOMAIN'),  // mis. admin.kasirku.id

    // Masa percobaan gratis untuk pendaftar baru
    'trial_days'         => 30,

    // Langganan (nilai awal; bisa diubah Super Admin di menu Tagihan > Pengaturan)
    'harga_bulanan'      => 50000,
    'harga_tiga_bulan'   => 150000,
    'harga_enam_bulan'   => 300000,
    'harga_tahunan'      => 500000,   // penawaran 1 tahun (hemat 2 bulan)
    'masa_tenggang_hari' => 5,        // setelah habis: masih bisa dipakai N hari, lalu mode baca saja

    // Pembayaran QRIS dinamis (FakeQrisGateway untuk demo; bukan provider produksi)
    'qris_menit'         => 15,                              // batas waktu bayar per QR
    'pembayaran_demo'    => env('PEMBAYARAN_DEMO', false),    // true hanya untuk demo lokal; default false untuk keamanan hosting
];