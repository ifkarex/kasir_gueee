<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Format;
use App\Support\Security\Md5Password;
use App\Support\Security\SessionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pendaftaran mandiri: membuat Tenant baru + akun Admin Tenant (owner) dengan masa percobaan gratis.
 * Menulis lewat DB::table agar tidak bergantung pada cast/hook model dan selalu memakai Md5Password.
 */
class RegisterController extends Controller
{
    public function __construct(private SessionService $sessions) {}

    public function show(Request $request)
    {
        $user = $this->sessions->resolve($request->cookie($this->sessions->cookieName()))?->user;
        if ($user && $user->isActive() && $user->role === User::ADMIN_TENANT) {
            return redirect($user->homeRoute());
        }

        return view('auth.register', ['trialDays' => (int) config('kasir.trial_days', 30)]);
    }

    public function store(Request $request)
    {
        // Honeypot: kolom ini tersembunyi untuk manusia. Bot yang mengisinya diabaikan diam-diam.
        if ($request->filled('website')) {
            return redirect()->route('tenant.login');
        }

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nama_tenants' => ['required', 'string', 'max:100'],
            'kategori_usaha' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'email.unique' => 'E-mail ini sudah terdaftar. Silakan masuk.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        try {
            [$userId, $tenantId, $trialEnds] = DB::transaction(function () use ($data) {
                $trialEnds = now()->addDays((int) config('kasir.trial_days', 30));

                $tenantId = DB::table('tenants')->insertGetId([
                    'nama_tenants' => $data['nama_tenants'],
                    'slug' => $this->slugUnik($data['nama_tenants']),
                    'kategori_usaha' => $data['kategori_usaha'] ?: null,
                    'penanggung_jawab' => $data['nama'],
                    'status' => 'aktif',
                    'trial_ends_at' => $trialEnds,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $userId = DB::table('users')->insertGetId([
                    'tenant_id' => $tenantId,
                    'nama' => $data['nama'],
                    'email' => $data['email'],
                    'username' => $this->usernameUnik($data['email']),
                    'password' => Md5Password::make($data['password']),
                    'role' => User::ADMIN_TENANT,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return [$userId, $tenantId, $trialEnds];
            });
        } catch (UniqueConstraintViolationException) {
            // dua pendaftaran bersamaan dengan e-mail yang sama
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'E-mail ini sudah terdaftar. Silakan masuk.']);
        }

        $user = User::query()->with('tenant')->findOrFail($userId);
        AuditLog::catat('register', 'tenants', $tenantId, ['trial_ends_at' => $trialEnds->toDateString()], $user, $tenantId);

        // Langsung masuk (sesi baru, ID sesi CSRF dirotasi)
        $request->session()->regenerate();
        $cookie = $this->sessions->start($user, $request);

        return redirect($user->homeRoute())->withCookie($cookie)->with('ok',
            'Selamat datang di KasirKu! Masa percobaan gratis ' . config('kasir.trial_days', 30)
            . ' hari Anda aktif sampai ' . Format::tanggal($trialEnds) . '.');
    }

    private function slugUnik(string $nama): string
    {
        $base = Str::slug($nama) ?: 'tenant';
        $slug = $base;
        for ($i = 1; DB::table('tenants')->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }

    /** Username dibuat otomatis dari bagian depan e-mail (login tetap bisa pakai e-mail). */
    private function usernameUnik(string $email): string
    {
        $base = preg_replace('/[^a-z0-9._-]/', '', Str::before($email, '@')) ?: 'owner';
        $base = str_pad(substr($base, 0, 40), 3, '0');
        $name = $base;
        for ($i = 1; DB::table('users')->where('username', $name)->exists(); $i++) {
            $name = $base . $i;
        }

        return $name;
    }
}
