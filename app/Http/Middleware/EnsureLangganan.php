<?php

namespace App\Http\Middleware;

use App\Services\LanggananService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setelah masa tenggang habis aplikasi masuk MODE BACA SAJA: semua halaman masih bisa dilihat
 * (data aman), tetapi aksi yang mengubah data diblokir sampai langganan diperpanjang.
 * Halaman Tagihan tetap bisa dipakai agar owner dapat membayar.
 */
class EnsureLangganan
{
    public function __construct(private LanggananService $langganan) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->tenant_id && ! $request->isMethodSafe() && ! $request->routeIs('tenant.tagihan*', 'tenant.pegawai.toggle')) {
            if ($this->langganan->status($user->tenant)['baca_saja']) {
                $pesan = $user->role === 'admin_tenant'
                    ? 'Langganan berakhir, aplikasi dalam mode baca saja. Perpanjang lewat menu Tagihan agar bisa mengubah data.'
                    : 'Langganan toko berakhir, transaksi baru dinonaktifkan. Hubungi pemilik toko untuk memperpanjang.';

                return back()->withErrors(['void' => $pesan]);
            }
        }

        return $next($request);
    }
}
