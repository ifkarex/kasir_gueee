<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Kasir;
use App\Http\Middleware\EnsureLangganan;
use App\Http\Controllers\SuperAdmin;
use App\Http\Controllers\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// ==============================
// DOMAIN
// Super Admin berada di subdomain sendiri (SUPERADMIN_DOMAIN, mis. admin.kasirku.id),
// sedangkan Admin Tenant, Kasir, dan halaman publik di domain utama (APP_DOMAIN).
// Jika keduanya dikosongkan di .env, semua rute tetap bisa diakses dari satu host (mode lokal).
// ==============================

$mainDomain  = config('kasir.app_domain');
$adminDomain = config('kasir.superadmin_domain');

$domainOpt = fn (?string $domain) => $domain ? ['domain' => $domain] : [];


// ==============================
// LOGIN BERDASARKAN ROLE
// (dipanggil per domain di bawah)
// ==============================

$loginRoutes = function (array $roles) {

    foreach ([
        'superadmin' => [User::SUPER_ADMIN, 'superadmin.login'],
        'tenant'     => [User::ADMIN_TENANT, 'tenant.login'],
        'kasir'      => [User::KASIR, 'kasir.login'],
    ] as $prefix => [$role, $name]) {

        if (! in_array($role, $roles, true)) {
            continue;
        }

        Route::get("/$prefix/login", [LoginController::class, 'show'])
            ->defaults('role', $role)
            ->name($name);

        Route::post("/$prefix/login", [LoginController::class, 'login'])
            ->defaults('role', $role)
            ->middleware('throttle:login')
            ->name("$name.submit");
    }
};


// ==============================
// DIPAKAI DI KEDUA DOMAIN
// (tanpa batas domain: URL dibuat relatif terhadap host yang sedang dipakai,
//  sehingga sesi/CSRF tidak pernah menyeberang antar-domain)
// ==============================

Route::view('/lupa-sandi', 'lupa')->name('lupa');

Route::post('/keluar', [LoginController::class, 'logout'])
    ->name('logout');



// ==============================
// SUBDOMAIN SUPER ADMIN
// Mengelola seluruh tenant
// ==============================

Route::group($domainOpt($adminDomain), function () use ($loginRoutes, $adminDomain) {

    // Di subdomain, halaman awal langsung ke login Super Admin
    if ($adminDomain) {
        Route::redirect('/', '/superadmin/login');
    }

    $loginRoutes([User::SUPER_ADMIN]);

    Route::prefix('superadmin')
        ->name('superadmin.')
        ->middleware('auth.session:' . User::SUPER_ADMIN)
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [SuperAdmin\DashboardController::class, 'index'])
                ->name('dashboard');

            // Kelola Tenant
            Route::get('/tenants', [SuperAdmin\TenantController::class, 'index'])
                ->name('tenants');

            Route::get('/tenants/tambah', [SuperAdmin\TenantController::class, 'create'])
                ->name('tenants.create');

            Route::post('/tenants', [SuperAdmin\TenantController::class, 'store'])
                ->name('tenants.store');

            Route::get('/tenants/{tenant}/edit', [SuperAdmin\TenantController::class, 'edit'])
                ->name('tenants.edit');

            Route::put('/tenants/{tenant}', [SuperAdmin\TenantController::class, 'update'])
                ->name('tenants.update');

            Route::post('/tenants/{tenant}/status', [SuperAdmin\TenantController::class, 'toggle'])
                ->name('tenants.toggle');


            // Kelola Admin Tenant
            Route::get('/admin-tenant', [SuperAdmin\AdminTenantController::class, 'index'])
                ->name('admin');

            Route::get('/admin-tenant/tambah', [SuperAdmin\AdminTenantController::class, 'create'])
                ->name('admin.create');

            Route::post('/admin-tenant', [SuperAdmin\AdminTenantController::class, 'store'])
                ->name('admin.store');

            Route::get('/admin-tenant/{admin}/edit', [SuperAdmin\AdminTenantController::class, 'edit'])
                ->name('admin.edit');

            Route::put('/admin-tenant/{admin}', [SuperAdmin\AdminTenantController::class, 'update'])
                ->name('admin.update');


            // Tagihan & langganan (pembayaran QRIS manual)
            Route::get('/tagihan', [SuperAdmin\TagihanController::class, 'index'])
                ->name('tagihan');

            Route::get('/tagihan/pengaturan', [SuperAdmin\TagihanController::class, 'pengaturan'])
                ->name('tagihan.pengaturan');

            Route::post('/tagihan/pengaturan', [SuperAdmin\TagihanController::class, 'simpanPengaturan'])
                ->name('tagihan.pengaturan.simpan');

            Route::get('/tagihan/{tagihan}', [SuperAdmin\TagihanController::class, 'show'])
                ->whereNumber('tagihan')
                ->name('tagihan.show');

            Route::post('/tagihan/{tagihan}/konfirmasi', [SuperAdmin\TagihanController::class, 'konfirmasi'])
                ->whereNumber('tagihan')
                ->name('tagihan.konfirmasi');

            Route::post('/tagihan/{tagihan}/tolak', [SuperAdmin\TagihanController::class, 'tolak'])
                ->whereNumber('tagihan')
                ->name('tagihan.tolak');


            // Pengaturan
            Route::get('/pengaturan', [SuperAdmin\SettingsController::class, 'index'])
                ->name('pengaturan');

            Route::post('/pengaturan/sandi', [SuperAdmin\SettingsController::class, 'password'])
                ->name('pengaturan.sandi');
        });
});


// ==============================
// DOMAIN UTAMA
// Halaman publik, daftar, Admin Tenant, dan Kasir
// ==============================

Route::group($domainOpt($mainDomain), function () use ($loginRoutes) {

    Route::view('/', 'portal')->name('portal');

    // Pendaftaran mandiri (gratis percobaan 30 hari)
    Route::get('/daftar', [RegisterController::class, 'show'])
        ->name('register');

    Route::post('/daftar', [RegisterController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('register.submit');

    $loginRoutes([User::ADMIN_TENANT, User::KASIR]);


    Route::prefix('owner')
        ->name('tenant.')
        ->middleware(['auth.session:' . User::ADMIN_TENANT, EnsureLangganan::class])
        ->group(function () {

            // Dashboard dan informasi tenant
            Route::get('/dashboard', [Tenant\DashboardController::class, 'index'])
                ->name('dashboard');


            // ==========================
            // KELOLA PRODUK DAN STOK
            // ==========================

            Route::get('/produk', [Tenant\ProductController::class, 'index'])
                ->name('produk');

            Route::get('/produk/tambah', [Tenant\ProductController::class, 'create'])
                ->name('produk.create');

            Route::post('/produk', [Tenant\ProductController::class, 'store'])
                ->name('produk.store');

            Route::get('/produk/{product}/edit', [Tenant\ProductController::class, 'edit'])
                ->name('produk.edit');

            Route::put('/produk/{product}', [Tenant\ProductController::class, 'update'])
                ->name('produk.update');

            // Tambah atau kurangi stok
            Route::post('/produk/{product}/stok', [Tenant\ProductController::class, 'stok'])
                ->name('produk.stok');

            // Hapus produk (jika sudah pernah terjual: otomatis dinonaktifkan)
            Route::delete('/produk/{product}', [Tenant\ProductController::class, 'destroy'])
                ->name('produk.destroy');

            // Aktifkan atau nonaktifkan produk
            Route::post('/produk/{product}/status', [Tenant\ProductController::class, 'toggle'])
                ->name('produk.toggle');


            // ==========================
            // KELOLA PEGAWAI
            // ==========================

            Route::get('/pegawai', [Tenant\PegawaiController::class, 'index'])
                ->name('pegawai');

            Route::get('/pegawai/tambah', [Tenant\PegawaiController::class, 'create'])
                ->name('pegawai.create');

            Route::post('/pegawai', [Tenant\PegawaiController::class, 'store'])
                ->name('pegawai.store');

            Route::get('/pegawai/{id}/edit', [Tenant\PegawaiController::class, 'edit'])
                ->whereNumber('id')
                ->name('pegawai.edit');

            Route::put('/pegawai/{id}', [Tenant\PegawaiController::class, 'update'])
                ->whereNumber('id')
                ->name('pegawai.update');

            Route::delete('/pegawai/{id}', [Tenant\PegawaiController::class, 'destroy'])
                ->whereNumber('id')
                ->name('pegawai.destroy');

            Route::post('/pegawai/{id}/status', [Tenant\PegawaiController::class, 'toggle'])
                ->whereNumber('id')
                ->name('pegawai.toggle');


            //

            Route::get('/tagihan', [Tenant\TagihanController::class, 'index'])
                ->name('tagihan');

            Route::post('/tagihan', [Tenant\TagihanController::class, 'store'])
                ->name('tagihan.store');

            Route::get('/tagihan/{tagihan}', [Tenant\TagihanController::class, 'show'])
                ->whereNumber('tagihan')
                ->name('tagihan.show');

            Route::get('/tagihan/{tagihan}/status', [Tenant\TagihanController::class, 'status'])
                ->whereNumber('tagihan')
                ->name('tagihan.status');

            Route::post('/tagihan/{tagihan}/bayar', [Tenant\TagihanController::class, 'bayar'])
                ->whereNumber('tagihan')
                ->name('tagihan.bayar');

            Route::post('/tagihan/{tagihan}/qr-baru', [Tenant\TagihanController::class, 'qrBaru'])
                ->whereNumber('tagihan')
                ->name('tagihan.qrbaru');

            Route::post('/tagihan/{tagihan}/batal', [Tenant\TagihanController::class, 'batal'])
                ->whereNumber('tagihan')
                ->name('tagihan.batal');


            // ==========================
            // LAPORAN
            // ==========================

            Route::get('/laporan', [Tenant\ReportController::class, 'index'])
                ->name('laporan');

            Route::get('/laporan/ekspor', [Tenant\ReportController::class, 'export'])
                ->name('laporan.ekspor');
        });

    Route::prefix('kasir')
        ->name('kasir.')
        ->middleware(['auth.session:' . User::KASIR, EnsureLangganan::class])
        ->group(function () {

            Route::get('/transaksi', [Kasir\TransaksiController::class, 'create'])
                ->name('transaksi');

            Route::post('/transaksi', [Kasir\TransaksiController::class, 'store'])
                ->name('transaksi.store');

            Route::get('/struk/{transaksi}', [Kasir\TransaksiController::class, 'struk'])
                ->name('struk');

            Route::post('/struk/{transaksi}/batal', [Kasir\TransaksiController::class, 'batal'])
                ->name('batal');

            Route::get('/riwayat', [Kasir\TransaksiController::class, 'riwayat'])
                ->name('riwayat');
        });
});
