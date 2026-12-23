<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tagihan;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentChargeRequest;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Status langganan tenant (masa percobaan / berbayar / tenggang / habis) dan alur tagihan QRIS manual. */
class LanggananService
{
    public function __construct(private PaymentGateway $gateway) {}

    /** Daftar paket dengan harga aktif (dari pengaturan, bawaan dari config/kasir.php). */
    public function paket(): array
    {
        $bulanan = Pengaturan::int('harga_bulanan', (int) config('kasir.harga_bulanan', 50000));
        $tigaBulan = Pengaturan::int('harga_tiga_bulan', $bulanan * 3);
        $enamBulan = Pengaturan::int('harga_enam_bulan', $bulanan * 6);
        $tahunan = Pengaturan::int('harga_tahunan', (int) config('kasir.harga_tahunan', 500000));

        return [
            'bulanan' => ['nama' => 'Bulanan', 'bulan' => 1, 'nominal' => $bulanan, 'normal' => $bulanan, 'hemat' => 0],
            'tiga_bulan' => ['nama' => '3 Bulan', 'bulan' => 3, 'nominal' => $tigaBulan, 'normal' => $bulanan * 3, 'hemat' => max(0, $bulanan * 3 - $tigaBulan)],
            'enam_bulan' => ['nama' => '6 Bulan', 'bulan' => 6, 'nominal' => $enamBulan, 'normal' => $bulanan * 6, 'hemat' => max(0, $bulanan * 6 - $enamBulan)],
            'tahunan' => ['nama' => 'Tahunan', 'bulan' => 12, 'nominal' => $tahunan, 'normal' => $bulanan * 12, 'hemat' => max(0, $bulanan * 12 - $tahunan)],
            'perdana' => ['nama' => 'Langganan Perdana', 'bulan' => 3, 'nominal' => 60000, 'normal' => $bulanan * 3, 'hemat' => max(0, $bulanan * 3 - 60000), 'bonus_bulan' => 2],
        ];
    }

    public function masaTenggang(): int
    {
        return max(0, Pengaturan::int('masa_tenggang_hari', (int) config('kasir.masa_tenggang_hari', 5)));
    }

    /** Batas akhir masa aktif (akhir hari) = yang terjauh antara masa percobaan dan langganan berbayar. */
    public function akhir(object $tenant): ?Carbon
    {
        $trial = ! empty($tenant->trial_ends_at) ? Carbon::parse($tenant->trial_ends_at) : null;
        $lang = ! empty($tenant->langganan_sampai) ? Carbon::parse($tenant->langganan_sampai) : null;

        $akhir = match (true) {
            $trial && $lang => $lang->gt($trial) ? $lang : $trial,
            default => $trial ?? $lang,
        };

        return $akhir?->copy()->endOfDay();
    }

    /**
     * @return array{mode:string,label:string,sampai:?Carbon,sisa:?int,tenggang_sisa:?int,baca_saja:bool}
     *  mode: bebas | trial | aktif | tenggang | habis
     */
    public function status(object $tenant): array
    {
        $akhir = $this->akhir($tenant);

        // Tenant lama (dibuat sebelum fitur ini) tanpa batas waktu agar data demo tidak terkunci.
        if (! $akhir) {
            return ['mode' => 'bebas', 'label' => 'Tanpa batas waktu', 'sampai' => null, 'sisa' => null, 'tenggang_sisa' => null, 'baca_saja' => false];
        }

        $now = now();
        $sisa = (int) $now->copy()->startOfDay()->diffInDays($akhir->copy()->startOfDay(), false);

        if ($now->lte($akhir)) {
            $berbayar = ! empty($tenant->langganan_sampai)
                && (empty($tenant->trial_ends_at) || Carbon::parse($tenant->langganan_sampai)->gte(Carbon::parse($tenant->trial_ends_at)));

            return ['mode' => $berbayar ? 'aktif' : 'trial', 'label' => $berbayar ? 'Langganan aktif' : 'Masa percobaan gratis',
                'sampai' => $akhir, 'sisa' => $sisa, 'tenggang_sisa' => null, 'baca_saja' => false];
        }

        $lewat = -$sisa; // hari sejak berakhir
        $tenggang = $this->masaTenggang();
        if ($lewat <= $tenggang) {
            return ['mode' => 'tenggang', 'label' => 'Masa tenggang', 'sampai' => $akhir, 'sisa' => $sisa,
                'tenggang_sisa' => $tenggang - $lewat, 'baca_saja' => false];
        }

        return ['mode' => 'habis', 'label' => 'Langganan berakhir', 'sampai' => $akhir, 'sisa' => $sisa, 'tenggang_sisa' => 0, 'baca_saja' => true];
    }

    /** Buat tagihan baru untuk tenant (nominal dikunci saat dibuat). */
    public function buat(Tenant $tenant, string $paket): Tagihan
    {
        $daftar = $this->paket();
        abort_unless(isset($daftar[$paket]), 422, 'Paket tidak tersedia.');
        $p = $daftar[$paket];

        if ($paket === 'perdana' && ! empty($tenant->paket_perdana_digunakan_at)) {
            abort(422, 'Paket Langganan Perdana hanya dapat digunakan satu kali per toko.');
        }

        do {
            $kode = 'INV-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (DB::table('tagihan')->where('kode', $kode)->exists());

        $tagihan = new Tagihan;
        $tagihan->forceFill([
            'tenant_id' => $tenant->id,
            'kode' => $kode,
            'paket' => $paket,
            'jumlah_bulan' => $p['bulan'],
            'nominal' => $p['nominal'],
            'status' => Tagihan::MENUNGGU,
            'metode' => 'qris',
        ])->save();

        $this->qrBaru($tagihan);

        return $tagihan;
    }

    /** Terbitkan QR dinamis baru: ID pembayaran baru + batas waktu bayar (bawaan 15 menit). */
    public function qrBaru(Tagihan $tagihan): void
    {
        $seconds = max(60, (int) config('kasir.qris_menit', 15) * 60);
        $paymentReference = 'PAY-'.strtoupper(Str::random(16));
        $charge = $this->gateway->createQrisCharge(new PaymentChargeRequest(
            reference: $paymentReference,
            orderNumber: $tagihan->kode,
            amount: (int) $tagihan->nominal,
            expiresInSeconds: $seconds,
        ));

        DB::transaction(function () use ($tagihan, $paymentReference, $charge): void {
            DB::table('payment_attempts')->insert([
                'tagihan_id' => $tagihan->id,
                'provider_reference' => $charge->providerReference,
                'payment_reference' => $paymentReference,
                'qris_payload' => $charge->qrisPayload,
                'status' => 'pending',
                'expires_at' => $charge->expiresAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $tagihan->forceFill([
                'payment_id' => $paymentReference,
                'kedaluwarsa_pada' => $charge->expiresAt,
                'status' => Tagihan::MENUNGGU,
            ])->save();
        });
    }

    /** Tandai kedaluwarsa bila batas waktu bayar sudah lewat. Mengembalikan true jika berubah. */
    public function periksaKedaluwarsa(Tagihan $tagihan): bool
    {
        if ($tagihan->status === Tagihan::MENUNGGU && $tagihan->kedaluwarsa_pada && $tagihan->kedaluwarsa_pada->isPast()) {
            $tagihan->forceFill(['status' => Tagihan::KEDALUWARSA])->save();
            DB::table('payment_attempts')->where('tagihan_id', $tagihan->id)
                ->where('payment_reference', $tagihan->payment_id)->where('status', 'pending')
                ->update(['status' => 'expired', 'updated_at' => now()]);

            return true;
        }

        return false;
    }

    public function tandaiDibayar(Tagihan $tagihan, ?string $catatan): void
    {
        $tagihan->forceFill([
            'status' => Tagihan::DIPERIKSA,
            'catatan_owner' => $catatan ?: null,
            'dibayar_pada' => now(),
        ])->save();
    }

    /** Simulasi callback sandbox: dedup event, validasi attempt/expiry/nominal, lalu aktifkan langganan. */
    public function simulasiBayar(Tagihan $tagihan): Tagihan
    {
        abort_unless($this->gateway->isSandbox() && config('kasir.pembayaran_demo', false), 404);
        $this->periksaKedaluwarsa($tagihan);
        abort_if($tagihan->status === Tagihan::KEDALUWARSA, 422, 'QRIS sudah kedaluwarsa. Buat QR baru.');

        return DB::transaction(function () use ($tagihan): Tagihan {
            $locked = Tagihan::query()->whereKey($tagihan->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === Tagihan::LUNAS) return $locked;
            if ($locked->status !== Tagihan::MENUNGGU) abort(422, 'Tagihan tidak sedang menunggu pembayaran.');
            if ($locked->kedaluwarsa_pada && $locked->kedaluwarsa_pada->isPast()) {
                abort(422, 'QRIS sudah kedaluwarsa. Buat QR baru.');
            }

            $attempt = DB::table('payment_attempts')->where('tagihan_id', $locked->id)
                ->where('payment_reference', $locked->payment_id)->lockForUpdate()->first();
            if (! $attempt || $attempt->status !== 'pending' || (int) $locked->nominal <= 0) {
                abort(422, 'Percobaan pembayaran tidak valid.');
            }

            $eventId = 'SBX-'.$locked->payment_id;
            $exists = DB::table('payment_events')->where('provider_event_id', $eventId)->exists();
            if (! $exists) {
                DB::table('payment_events')->insert([
                    'tagihan_id' => $locked->id,
                    'payment_attempt_id' => $attempt->id,
                    'provider_event_id' => $eventId,
                    'payload' => json_encode(['simulated' => true, 'amount' => (int) $locked->nominal, 'provider' => $this->gateway->name()], JSON_THROW_ON_ERROR),
                    'result' => 'verified',
                    'received_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('payment_attempts')->where('id', $attempt->id)->update(['status' => 'success', 'updated_at' => now()]);
            return $this->konfirmasi($locked, null, 'tagihan.bayar_sandbox');
        });
    }

    /** Super Admin mengonfirmasi: masa aktif disambung dari tanggal habis (jika masih aktif) atau dari hari ini. */
    public function konfirmasi(Tagihan $tagihan, ?User $admin = null, string $aksi = 'tagihan.konfirmasi'): Tagihan
    {
        return DB::transaction(function () use ($tagihan, $admin, $aksi) {
            $t = Tagihan::query()->whereKey($tagihan->id)->lockForUpdate()->firstOrFail();
            if (! $t->terbuka()) {
                return $t;
            }

            $tenant = DB::table('tenants')->where('id', $t->tenant_id)->lockForUpdate()->first();
            $akhir = $this->akhir($tenant);
            $mulai = ($akhir && $akhir->isFuture()) ? $akhir->copy() : now();
            $selesai = $mulai->copy()->addMonthsNoOverflow((int) $t->jumlah_bulan)->endOfDay();

            DB::table('tenants')->where('id', $t->tenant_id)->update([
                'langganan_sampai' => $selesai->toDateTimeString(),
                'updated_at' => now(),
            ]);

            if ($t->paket === 'perdana') {
                DB::table('tenants')->where('id', $t->tenant_id)->whereNull('paket_perdana_digunakan_at')->update([
                    'paket_perdana_digunakan_at' => now(),
                ]);
            }

            $t->forceFill([
                'status' => Tagihan::LUNAS,
                'dibayar_pada' => $t->dibayar_pada ?? now(),
                'dikonfirmasi_oleh' => $admin?->id,
                'dikonfirmasi_pada' => now(),
                'periode_mulai' => $mulai->toDateString(),
                'periode_selesai' => $selesai->toDateString(),
            ])->save();

            AuditLog::catat($aksi, 'tagihan', $t->id,
                ['kode' => $t->kode, 'nominal' => $t->nominal, 'sampai' => $selesai->toDateString()], $admin, $t->tenant_id);

            return $t;
        });
    }

    public function tolak(Tagihan $tagihan, User $admin, string $alasan): void
    {
        if (! $tagihan->terbuka()) {
            return;
        }
        $tagihan->forceFill([
            'status' => Tagihan::DITOLAK,
            'catatan_admin' => $alasan,
            'dikonfirmasi_oleh' => $admin->id,
            'dikonfirmasi_pada' => now(),
        ])->save();

        AuditLog::catat('tagihan.tolak', 'tagihan', $tagihan->id, ['kode' => $tagihan->kode, 'alasan' => $alasan], $admin, $tagihan->tenant_id);
    }
}