<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockLog;
use App\Models\TransaksiDetail;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private StokService $stok) {}

    // Menampilkan produk milik tenant sendiri
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';

        return view('tenant.produk.index', [
            'q' => $q,
            'products' => Product::query()
                ->where('tenant_id', Auth::user()->tenant_id)
                ->with('category')
                ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                    $x->where('nama_product', 'like', $like)
                        ->orWhereHas('category', fn ($c) => $c->where('nama_kategori', 'like', $like));
                }))
                ->orderByDesc('is_active')
                ->orderBy('nama_product')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    // Form tambah produk
    public function create()
    {
        return view('tenant.produk.form', [
            'product' => new Product(['is_active' => true]),
            'kategori' => $this->kategori()
        ]);
    }

    // Menambahkan produk otomatis ke tenant yang login
    public function store(Request $request)
    {
        $data = $request->validate(
            $this->rules() + [
                'stok' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:1000000'
                ]
            ]
        );

        $product = DB::transaction(function () use ($data) {

            $product = new Product([
                'tenant_id' => Auth::user()->tenant_id,
                'nama_product' => $data['nama_product'],
                'harga' => $data['harga']
            ]);

            $product->category_id = $this->kategoriId(
                $data['kategori'] ?? null
            );

            $product->stok = 0;
            $product->is_active = true;
            $product->save();

            if ($data['stok'] > 0) {
                $this->stok->ubah(
                    $product,
                    'awal',
                    $data['stok'],
                    'Stok awal'
                );
            }

            return $product;
        });

        AuditLog::catat(
            'produk.tambah',
            'products',
            $product->id,
            [
                'nama' => $product->nama_product,
                'harga' => $product->harga
            ]
        );

        return redirect()
            ->route('tenant.produk')
            ->with('ok', 'Produk ditambahkan.');
    }

    // Form edit produk
    public function edit(Product $product)
    {
        $this->milikSaya($product);

        $logs = \App\Models\StockLog::query()
            ->where('product_id', $product->id)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('tenant.produk.form', [
            'product' => $product->load('category'),
            'kategori' => $this->kategori(),
            'logs' => $logs
        ]);
    }

    // Memperbarui produk
    public function update(Request $request, Product $product)
    {
        $this->milikSaya($product);

        $data = $request->validate($this->rules());

        $lama = $product->only([
            'nama_product',
            'harga'
        ]);

        $product->fill([
            'nama_product' => $data['nama_product'],
            'harga' => $data['harga']
        ]);

        $product->category_id = $this->kategoriId(
            $data['kategori'] ?? null
        );

        $product->save();

        AuditLog::catat(
            'produk.ubah',
            'products',
            $product->id,
            [
                'sebelum' => $lama,
                'sesudah' => $product->only([
                    'nama_product',
                    'harga'
                ])
            ]
        );

        return redirect()
            ->route('tenant.produk')
            ->with('ok', 'Produk diperbarui.');
    }

    // Menambah stok atau melakukan koreksi stok
    public function stok(Request $request, Product $product)
    {
        $this->milikSaya($product);

        $data = $request->validate([
            'jenis' => [
                'required',
                Rule::in(['restock', 'koreksi'])
            ],

            'jumlah' => [
                'required',
                'integer',
                'min:0',
                'max:1000000'
            ],

            'keterangan' => [
                Rule::requiredIf(
                    $request->input('jenis') === 'koreksi'
                ),
                'nullable',
                'string',
                'max:200'
            ],
        ]);

        if (
            $data['jenis'] === 'restock'
            && $data['jumlah'] < 1
        ) {
            return back()
                ->withErrors([
                    'jumlah' => 'Jumlah restock minimal 1.'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($product, $data) {

            $locked = Product::query()
                ->whereKey($product->id)
                ->where('tenant_id', Auth::user()->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $delta = $data['jenis'] === 'restock'
                ? $data['jumlah']
                : $data['jumlah'] - $locked->stok;

            if ($delta !== 0) {
                $this->stok->ubah(
                    $locked,
                    $data['jenis'],
                    $delta,
                    $data['keterangan'] ?? null
                );
            }

            AuditLog::catat(
                'stok.' . $data['jenis'],
                'products',
                $locked->id,
                [
                    'delta' => $delta,
                    'stok' => $locked->stok
                ]
            );
        });

        return redirect()
            ->route('tenant.produk.edit', $product)
            ->with('ok', 'Stok diperbarui.');
    }

    // Mengaktifkan atau menonaktifkan produk
    public function toggle(Product $product)
    {
        $this->milikSaya($product);

        $product->is_active = !$product->is_active;
        $product->save();

        AuditLog::catat(
            'produk.status',
            'products',
            $product->id,
            ['aktif' => $product->is_active]
        );

        return back()->with(
            'ok',
            $product->is_active
                ? 'Produk diaktifkan.'
                : 'Produk dinonaktifkan.'
        );
    }

    // Hapus produk. Produk yang sudah pernah terjual tidak dihapus (riwayat laporan harus utuh): otomatis dinonaktifkan.
    public function destroy(Product $product)
    {
        $this->milikSaya($product);

        if (TransaksiDetail::query()->where('product_id', $product->id)->exists()) {
            $product->is_active = false;
            $product->save();
            AuditLog::catat('produk.status', 'products', $product->id, ['aktif' => false, 'alasan' => 'hapus-ditolak-sudah-terjual']);

            return back()->with('ok', 'Produk sudah pernah terjual sehingga tidak bisa dihapus. Produk dinonaktifkan sebagai gantinya.');
        }

        $nama = $product->nama_product;
        DB::transaction(function () use ($product) {
            StockLog::query()->where('product_id', $product->id)->delete();
            $product->delete();
        });
        AuditLog::catat('produk.hapus', 'products', $product->id, ['nama' => $nama]);

        return redirect()->route('tenant.produk')->with('ok', "Produk {$nama} dihapus.");
    }

    // Memastikan produk milik tenant yang sedang login
    private function milikSaya(Product $product): void
    {
        $tenantId = Auth::user()->tenant_id;

        abort_unless(
            (int) $product->tenant_id === (int) $tenantId,
            404
        );
    }

    // Validasi produk
    private function rules(): array
    {
        return [
            'nama_product' => [
                'required',
                'string',
                'max:100'
            ],

            'harga' => [
                'required',
                'integer',
                'min:1',
                'max:100000000'
            ],

            'kategori' => [
                'nullable',
                'string',
                'max:60'
            ],
        ];
    }

    private function kategori()
    {
        return Category::query()
            ->orderBy('nama_kategori')
            ->pluck('nama_kategori');
    }

    private function kategoriId(?string $nama): ?int
    {
        $nama = trim((string) $nama);

        return $nama === ''
            ? null
            : Category::query()
                ->firstOrCreate([
                    'nama_kategori' => $nama
                ])->id;
    }
}
