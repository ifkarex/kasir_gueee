<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tagihan;
use App\Models\Tenant;
use App\Services\LanggananService;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Super Admin: pantau tagihan semua tenant, konfirmasi pembayaran QRIS, atur harga & QRIS. */
class TagihanController extends Controller
{
    private const STATUS = [Tagihan::MENUNGGU, Tagihan::DIPERIKSA, Tagihan::LUNAS, Tagihan::DITOLAK, Tagihan::BATAL, Tagihan::KEDALUWARSA];

    public function __construct(private LanggananService $langganan) {}

    public function index(Request $request)
    {
        $filter = in_array($request->query('status'), self::STATUS, true) ? $request->query('status') : null;

        $tagihan = Tagihan::query()->with('tenant')
            ->when($filter, fn ($q) => $q->where('status', $filter))
            ->latest('id')->paginate(15)->withQueryString();

        $bulanIni = [now()->startOfMonth(), now()->endOfMonth()];
        $lunas = Tagihan::query()->where('status', Tagihan::LUNAS);

        // Langganan tenant yang perlu perhatian: habis, tenggang, atau tinggal <= 7 hari.
        $perhatian = Tenant::query()->where('status', 'aktif')->get()
            ->map(fn ($t) => ['tenant' => $t, 'st' => $this->langganan->status($t)])
            ->filter(fn ($r) => in_array($r['st']['mode'], ['habis', 'tenggang'], true)
                || (in_array($r['st']['mode'], ['trial', 'aktif'], true) && $r['st']['sisa'] <= 7))
            ->sortBy(fn ($r) => $r['st']['sampai'])->values();

        return view('superadmin.tagihan.index', [
            'tagihan' => $tagihan,
            'filter' => $filter,
            'statusList' => self::STATUS,
            'menunggu' => Tagihan::query()->where('status', Tagihan::DIPERIKSA)->count(),
            'pemasukanBulanIni' => (int) (clone $lunas)->whereBetween('dikonfirmasi_pada', $bulanIni)->sum('nominal'),
            'pemasukanTotal' => (int) (clone $lunas)->sum('nominal'),
            'perhatian' => $perhatian,
        ]);
    }

    public function show(Tagihan $tagihan)
    {
        $tagihan->load('tenant');

        return view('superadmin.tagihan.show', [
            'tagihan' => $tagihan,
            'status' => $this->langganan->status($tagihan->tenant),
            'attempts' => DB::table('payment_attempts')->where('tagihan_id', $tagihan->id)->latest('id')->get(),
            'events' => DB::table('payment_events')->where('tagihan_id', $tagihan->id)->latest('id')->get(),
        ]);
    }

    public function konfirmasi(Tagihan $tagihan)
    {
        if (! $tagihan->terbuka()) {
            return back()->withErrors(['void' => 'Tagihan ini sudah diproses.']);
        }
        $this->langganan->konfirmasi($tagihan, Auth::user());

        return redirect()->route('superadmin.tagihan.show', $tagihan)->with('ok', 'Pembayaran dikonfirmasi dan masa aktif tenant diperpanjang.');
    }

    public function tolak(Request $request, Tagihan $tagihan)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:200']]);
        if (! $tagihan->terbuka()) {
            return back()->withErrors(['void' => 'Tagihan ini sudah diproses.']);
        }
        $this->langganan->tolak($tagihan, Auth::user(), $data['alasan']);

        return redirect()->route('superadmin.tagihan.show', $tagihan)->with('ok', 'Tagihan ditolak.');
    }

    public function pengaturan()
    {
        $p = $this->langganan->paket();

        return view('superadmin.tagihan.pengaturan', [
            'v' => [
                'harga_bulanan' => $p['bulanan']['nominal'],
                'harga_tiga_bulan' => $p['tiga_bulan']['nominal'],
                'harga_enam_bulan' => $p['enam_bulan']['nominal'],
                'harga_tahunan' => $p['tahunan']['nominal'],
                'masa_tenggang_hari' => $this->langganan->masaTenggang(),
                'kontak_wa' => Pengaturan::get('kontak_wa', ''),
                'kontak_email' => Pengaturan::get('kontak_email', ''),
            ],
        ]);
    }

    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate([
            'harga_bulanan' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'harga_tiga_bulan' => ['required', 'integer', 'min:1000', 'max:30000000'],
            'harga_enam_bulan' => ['required', 'integer', 'min:1000', 'max:60000000'],
            'harga_tahunan' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'masa_tenggang_hari' => ['required', 'integer', 'min:0', 'max:30'],
            'kontak_wa' => ['nullable', 'regex:/^\+?[0-9]{8,16}$/'],
            'kontak_email' => ['nullable', 'email', 'max:120'],
        ], [
            'kontak_wa.regex' => 'Nomor WhatsApp hanya angka (boleh diawali +), 8-16 digit.',
        ]);

        foreach (['harga_bulanan', 'harga_tiga_bulan', 'harga_enam_bulan', 'harga_tahunan', 'masa_tenggang_hari', 'kontak_wa', 'kontak_email'] as $k) {
            Pengaturan::set($k, isset($data[$k]) ? (string) $data[$k] : null);
        }

        AuditLog::catat('tagihan.pengaturan', 'pengaturan', null, [
            'harga_bulanan' => $data['harga_bulanan'], 'harga_tiga_bulan' => $data['harga_tiga_bulan'], 'harga_enam_bulan' => $data['harga_enam_bulan'], 'harga_tahunan' => $data['harga_tahunan'],
        ]);

        return back()->with('ok', 'Pengaturan tagihan disimpan.');
    }
}