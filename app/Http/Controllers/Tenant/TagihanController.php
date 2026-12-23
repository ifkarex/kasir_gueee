<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tagihan;
use App\Services\LanggananService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 *.
 */
class TagihanController extends Controller
{
    public function __construct(private LanggananService $langganan) {}

    public function index()
    {
        $tenant = Auth::user()->tenant;
        $terbuka = Tagihan::query()->where('status', Tagihan::MENUNGGU)->latest('id')->first();
        if ($terbuka && $this->langganan->periksaKedaluwarsa($terbuka)) {
            $terbuka = null;
        }

        return view('tenant.tagihan.index', [
            'status' => $this->langganan->status($tenant),
            'tenant' => $tenant,
            'paket' => $this->langganan->paket(),
            'terbuka' => $terbuka,
            'riwayat' => Tagihan::query()->latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['paket' => ['required', Rule::in(['bulanan', 'tiga_bulan', 'enam_bulan', 'tahunan', 'perdana'])]]);

        $terbuka = Tagihan::query()->where('status', Tagihan::MENUNGGU)->latest('id')->first();
        if ($terbuka) {
            $this->langganan->periksaKedaluwarsa($terbuka);
            if ($terbuka->status === Tagihan::MENUNGGU) {
                if ($terbuka->paket === $data['paket']) {
                    return redirect()->route('tenant.tagihan.show', $terbuka);
                }
                $terbuka->forceFill(['status' => Tagihan::BATAL])->save(); // ganti paket: tagihan lama dibatalkan
            }
        }

        $tagihan = $this->langganan->buat(Auth::user()->tenant, $data['paket']);
        AuditLog::catat('tagihan.buat', 'tagihan', $tagihan->id, ['kode' => $tagihan->kode, 'paket' => $tagihan->paket, 'nominal' => $tagihan->nominal]);

        return redirect()->route('tenant.tagihan.show', $tagihan);
    }

    public function show(Tagihan $tagihan)
    {
        $this->langganan->periksaKedaluwarsa($tagihan);

        return view('tenant.tagihan.show', [
            'tagihan' => $tagihan,
            'demo' => (bool) config('kasir.pembayaran_demo', false),
            'attempt' => \Illuminate\Support\Facades\DB::table('payment_attempts')->where('tagihan_id', $tagihan->id)->where('payment_reference', $tagihan->payment_id)->first(),
        ]);
    }

    /** Dipanggil berkala oleh halaman bayar (dan tombol "Cek sekarang"). */
    public function status(Tagihan $tagihan): JsonResponse
    {
        $this->langganan->periksaKedaluwarsa($tagihan);

        return response()->json([
            'status' => $tagihan->status,
            'label' => $tagihan->labelStatus(),
            'sisa_detik' => ($tagihan->status === Tagihan::MENUNGGU && $tagihan->kedaluwarsa_pada)
                ? max(0, (int) now()->diffInSeconds($tagihan->kedaluwarsa_pada, false)) : 0,
        ]);
    }

    //
    public function bayar(Tagihan $tagihan)
    {
        abort_unless(config('kasir.pembayaran_demo', false), 404);
        $this->langganan->periksaKedaluwarsa($tagihan);

        if ($tagihan->status !== Tagihan::MENUNGGU) {
            return redirect()->route('tenant.tagihan.show', $tagihan)
                ->withErrors(['void' => 'QR ini sudah tidak berlaku. Buat QR baru untuk membayar.']);
        }

        $this->langganan->simulasiBayar($tagihan);

        return redirect()->route('tenant.tagihan.show', $tagihan)
            ->with('ok', 'Pembayaran berhasil. Masa aktif langganan Anda sudah bertambah.');
    }

    //
    public function qrBaru(Tagihan $tagihan)
    {
        abort_unless(in_array($tagihan->status, [Tagihan::MENUNGGU, Tagihan::KEDALUWARSA], true), 404);
        $this->langganan->qrBaru($tagihan);

        return redirect()->route('tenant.tagihan.show', $tagihan)->with('ok', 'QR baru diterbitkan.');
    }

    public function batal(Tagihan $tagihan)
    {
        abort_unless(in_array($tagihan->status, [Tagihan::MENUNGGU, Tagihan::KEDALUWARSA], true), 404);
        $tagihan->forceFill(['status' => Tagihan::BATAL])->save();
        AuditLog::catat('tagihan.batal', 'tagihan', $tagihan->id, ['kode' => $tagihan->kode]);

        return redirect()->route('tenant.tagihan')->with('ok', 'Tagihan dibatalkan.');
    }
}