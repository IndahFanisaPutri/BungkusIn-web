<?php

namespace App\Http\Controllers\Mitra;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller as RoutingController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;

class DashboardController extends RoutingController
{
    private const KOMISI_PERSEN = 10;
    private const MIN_WITHDRAW  = 50000;
    private const BANK          = ['BCA', 'Mandiri', 'BRI', 'BNI', 'Bank Nagari', 'CIMB Niaga'];
    private const AKSI          = ['validasi-tiket', 'tarik-dana', 'balas-ulasan', 'simpan-profil'];

    public function __construct()
    {
        Carbon::setLocale('id');

        View::share('rp', fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'));
        View::share('angka', fn ($n) => number_format((float) $n, 0, ',', '.'));

        View::composer(['layouts.mitra', 'mitra.*'], function ($view) {
            $toko = auth()->user()?->store;

            $view->with([
                'namaToko'     => $toko?->name ?? 'Toko Anda',
                'fotoToko'     => $toko?->photo_url,
                'tokoBuka'     => (bool) ($toko?->is_open ?? false),
                'perluDiambil' => $this->dataPesanan($toko)->where('status_ambil', 'menunggu')->where('bayar', 'settlement')->count(),
            ]);
        });
    }

    public function index(Request $request): ViewContract|RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $pesanan = $this->dataPesanan($toko);
        $produk = $toko->products()->latest()->get();

        $menunggu = $pesanan
            ->where('status_ambil', 'menunggu')
            ->where('bayar', 'settlement')
            ->map(function ($item) {
                return (object) [
                    'id'           => $item['id'] ?? null,
                    'kode'         => $item['kode'] ?? ('ORD-'.($item['id'] ?? '0')),
                    'pembeli'      => $item['pembeli'] ?? 'Pembeli',
                    'produk'       => $item['produk'] ?? 'Paket Surplus',
                    'jumlah'       => (int) ($item['jumlah'] ?? 1),
                    'total'        => (float) ($item['total'] ?? 0),
                    'batas_ambil'  => $item['batas_ambil'] ?? '-',
                    'status_ambil' => $item['status_ambil'] ?? 'menunggu',
                ];
            })
            ->values();

        $totalProduk = $produk->count();
        $stokTersedia = (int) $produk->sum('stock');
        $pesananHariIni = $pesanan->filter(function ($item) {
            $tgl = $item['tanggal'] ?? null;
            if (! $tgl) {
                return false;
            }

            return Carbon::parse($tgl, config('app.timezone') ?: 'Asia/Jakarta')->isToday();
        })->count();

        $pendapatanKotor = (float) $pesanan
            ->where('bayar', 'settlement')
            ->sum(fn ($item) => (float) ($item['total'] ?? 0));

        $komisi = $pendapatanKotor * (self::KOMISI_PERSEN / 100);
        $pendapatanBersih = max(0, $pendapatanKotor - $komisi);
        $menungguAmbil = $menunggu->count();

        $kpi = collect([
            (object) [
                'key'     => 'produk',
                'label'   => 'Paket Aktif',
                'nilai'   => number_format($totalProduk, 0, ',', '.'),
                'satuan'  => 'paket',
                'catatan' => $totalProduk > 0 ? 'Siap ditawarkan ke pembeli' : 'Belum ada paket aktif',
            ],
            (object) [
                'key'     => 'stok',
                'label'   => 'Total Stok',
                'nilai'   => number_format($stokTersedia, 0, ',', '.'),
                'satuan'  => 'porsi',
                'catatan' => $stokTersedia > 0 ? 'Stok tersinkron dengan katalog' : 'Stok habis, segera tambah',
            ],
            (object) [
                'key'     => 'pesanan',
                'label'   => 'Pesanan Hari Ini',
                'nilai'   => number_format($pesananHariIni, 0, ',', '.'),
                'satuan'  => 'pesanan',
                'catatan' => $menungguAmbil > 0 ? "{$menungguAmbil} menunggu pick-up" : 'Tidak ada antrean pick-up',
            ],
            (object) [
                'key'     => 'pendapatan',
                'label'   => 'Pendapatan Bersih',
                'nilai'   => 'Rp '.number_format($pendapatanBersih, 0, ',', '.'),
                'satuan'  => '',
                'catatan' => 'Setelah komisi '.self::KOMISI_PERSEN.'%',
            ],
        ]);

        return view('mitra.dashboard', [
            'toko'             => $toko,
            'produk'           => $produk,
            'pesanan'          => $pesanan,
            'menunggu'         => $menunggu,
            'kpi'              => $kpi,
            'banks'            => self::BANK,
            'minWithdraw'      => self::MIN_WITHDRAW,
            'komisiPersen'     => self::KOMISI_PERSEN,
            'totalProduk'      => $totalProduk,
            'stokTersedia'     => $stokTersedia,
            'pesananHariIni'   => $pesananHariIni,
            'pendapatanKotor'  => $pendapatanKotor,
            'komisi'           => $komisi,
            'pendapatanBersih' => $pendapatanBersih,
        ]);
    }

    public function produk(Request $request): ViewContract|RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $now = Product::currentTime();

        $produk = $toko->products()->latest()->get()->map(function (Product $p) use ($now) {
            $deadline = $p->effectivePickupDeadline($now);
            $sisaLabel = 'Aktif';

            if ((int) $p->stock <= 0) {
                $sisaLabel = 'Habis';
            } elseif ($deadline && $now->greaterThan($deadline)) {
                $sisaLabel = 'Waktu habis';
            }

            return (object) [
                'id'            => $p->id,
                'nama'          => $p->name,
                'kategori'      => $p->category_name,
                'kategori_slug' => $p->category,
                'harga_normal'  => (int) $p->original_price,
                'persen_diskon' => (int) $p->discount_percentage,
                'harga_diskon'  => (int) $p->surplus_price,
                'stok'          => (int) $p->stock,
                'batas_ambil'   => $deadline,
                'sisa_label'    => $sisaLabel,
                'foto'          => $p->photo_url,
                'tayang'        => (bool) $p->is_active,
            ];
        });

        return view('mitra.produk', [
            'toko'     => $toko,
            'produk'   => $produk,
            'kategori' => Product::CATEGORIES,
        ]);
    }

    public function produkStore(Request $request): RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $data = $this->validasiInputProduk($request);

        $foto       = $request->hasFile('foto') ? $this->uploadFotoProduk($request->file('foto')) : null;
        $batasAmbil = $this->parseBatasAmbil($data['batas_ambil']);

        $product = $toko->products()->create([
            'category'            => $data['kategori'],
            'name'                => $data['nama'],
            'original_price'      => (int) $data['harga_normal'],
            'discount_percentage' => (int) $data['persen_diskon'],
            'stock'               => (int) $data['stok'],
            'pickup_deadline'     => $batasAmbil->toDateTimeString(),
            'photo'               => $foto,
            'is_active'           => $request->boolean('tayang'),
        ]);

        return redirect()->route('mitra.produk.index')
            ->with('success', "Paket \"{$product->name}\" ditambahkan: Rp ".number_format($product->surplus_price, 0, ',', '.')." (-{$product->discount_percentage}%).");
    }

    public function produkUpdate(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $data       = $this->validasiInputProduk($request);
        $batasAmbil = $this->parseBatasAmbil($data['batas_ambil']);

        $atribut = [
            'category'            => $data['kategori'],
            'name'                => $data['nama'],
            'original_price'      => (int) $data['harga_normal'],
            'discount_percentage' => (int) $data['persen_diskon'],
            'stock'               => (int) $data['stok'],
            'pickup_deadline'     => $batasAmbil->toDateTimeString(),
            'is_active'           => $request->boolean('tayang'),
        ];

        if ($request->hasFile('foto')) {
            $this->hapusFoto($product);
            $atribut['photo'] = $this->uploadFotoProduk($request->file('foto'));
        }

        $product->update($atribut);
        $product->refresh();

        return redirect()->route('mitra.produk.index')
            ->with('success', "Paket \"{$product->name}\" diperbarui: Rp ".number_format($product->surplus_price, 0, ',', '.')." (-{$product->discount_percentage}%).");
    }

    public function produkDestroy(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $this->hapusFoto($product);
        $nama = $product->name;
        $product->delete();

        return redirect()->route('mitra.produk.index')
            ->with('success', "Paket \"{$nama}\" dihapus.");
    }

    public function produkStok(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $arah = $request->input('arah');
        $stokBaru = $arah === 'tambah'
            ? min(500, (int) $product->stock + 1)
            : max(0, (int) $product->stock - 1);

        $product->update(['stock' => $stokBaru]);

        return redirect()->route('mitra.produk.index')
            ->with('success', "Stok \"{$product->name}\" diperbarui menjadi {$stokBaru} porsi.");
    }

    public function produkTayang(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $statusBaru = ! (bool) $product->is_active;
        $product->update(['is_active' => $statusBaru]);

        return redirect()->route('mitra.produk.index')
            ->with('success', $statusBaru ? "Paket \"{$product->name}\" ditayangkan." : "Paket \"{$product->name}\" disembunyikan.");
    }

    public function toggleToko(Request $request): RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $toko->update(['is_open' => ! (bool) $toko->is_open]);

        return back()->with('success', $toko->is_open ? 'Status toko dibuka.' : 'Status toko ditutup.');
    }

    public function aksi(Request $request, string $aksi): RedirectResponse
    {
        abort_unless(in_array($aksi, self::AKSI, true), 404);

        return back()->with('success', 'Aksi berhasil diproses.');
    }

    private function uploadFotoProduk(UploadedFile $file): string
    {
        $cloudName = trim((string) env('CLOUDINARY_CLOUD_NAME', ''));
        $apiKey    = trim((string) env('CLOUDINARY_API_KEY', ''));
        $apiSecret = trim((string) env('CLOUDINARY_API_SECRET', ''));

        if ($cloudName !== '' && $apiKey !== '' && $apiSecret !== '') {
            $timestamp = time();
            $folder    = 'bungkusin/products';
            $signature = sha1("folder={$folder}&timestamp={$timestamp}{$apiSecret}");

            $response = Http::attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            )->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                'api_key'   => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'folder'    => $folder,
            ]);

            $secureUrl = $response->json('secure_url');
            if ($response->successful() && is_string($secureUrl) && $secureUrl !== '') {
                return $secureUrl;
            }

            throw new \RuntimeException('Gagal mengunggah foto produk ke Cloudinary: '.$response->body());
        }

        return $file->store('products', 'public');
    }

    private function hapusFoto(Product $product): void
    {
        if (! $product->photo) {
            return;
        }

        if (str_starts_with($product->photo, 'http://') || str_starts_with($product->photo, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($product->photo);
    }

    private function tokoSaya(Request $request): Store
    {
        $user = $request->user() ?? auth()->user();
        $store = $user?->store;

        if ($store) {
            return $store;
        }

        if ($user && Schema::hasTable('stores')) {
            return Store::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'name'    => $user->name ? "Toko {$user->name}" : 'Toko Anda',
                    'is_open' => true,
                ]
            );
        }

        abort(403, 'Akun mitra belum memiliki toko.');
    }

    private function dataPesanan(?Store $toko): Collection
    {
        if (! $toko || ! Schema::hasTable('orders')) {
            return collect();
        }

        try {
            $query = Order::query();

            if (Schema::hasColumn('orders', 'store_id')) {
                $query->where('store_id', $toko->id);
            } elseif (Schema::hasColumn('orders', 'merchant_id')) {
                $query->where('merchant_id', $toko->id);
            } elseif (method_exists(Order::class, 'items') && Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'product_id')) {
                $query->whereHas('items.product', fn ($q) => $q->where('store_id', $toko->id));
            } else {
                return collect();
            }

            if (Schema::hasColumn('orders', 'created_at')) {
                $query->latest('created_at');
            }

            return $query->get()->map(function ($order) {
                $statusBayar = strtolower((string) ($order->payment_status ?? $order->status ?? 'pending'));
                $bayar = in_array($statusBayar, ['settlement', 'capture', 'paid', 'lunas', 'success'], true)
                    ? 'settlement'
                    : $statusBayar;

                $kode = (string) ($order->order_code ?? $order->code ?? $order->invoice_number ?? ('ORD-'.$order->id));
                $pembeli = (string) (
                    $order->customer_name
                    ?? $order->buyer_name
                    ?? optional($order->user)->name
                    ?? 'Pembeli'
                );

                return [
                    'id'           => $order->id,
                    'kode'         => $kode,
                    'pembeli'      => $pembeli,
                    'produk'       => (string) ($order->product_name ?? 'Paket Surplus'),
                    'jumlah'       => (int) ($order->quantity ?? $order->qty ?? 1),
                    'tanggal'      => $order->created_at ?? null,
                    'batas_ambil'  => $order->pickup_deadline ?? $order->created_at ?? '-',
                    'total'        => (float) ($order->total_price ?? $order->total_amount ?? $order->grand_total ?? 0),
                    'bayar'        => $bayar,
                    'status_ambil' => (string) ($order->pickup_status ?? 'menunggu'),
                ];
            });
        } catch (\Throwable) {
            return collect();
        }
    }

    private function validasiInputProduk(Request $request): array
    {
        return $request->validate([
            'kategori'      => ['required', 'string', Rule::in(array_keys(Product::CATEGORIES))],
            'nama'          => ['required', 'string', 'max:80'],
            'harga_normal'  => ['required', 'integer', 'min:1000'],
            'persen_diskon' => ['required', 'integer', 'min:'.Product::MIN_DISCOUNT, 'max:'.Product::MAX_DISCOUNT],
            'stok'          => ['required', 'integer', 'min:0', 'max:500'],
            'batas_ambil'   => ['required', 'date'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tayang'        => ['nullable'],
        ]);
    }

    private function parseBatasAmbil(string $value): Carbon
    {
        $tz = config('app.timezone') ?: 'Asia/Jakarta';

        return Carbon::parse($value, $tz)->setTimezone($tz);
    }

    private function pastikanMilik(Request $request, Product $product): void
    {
        $toko = $this->tokoSaya($request);

        if ((int) $product->store_id !== (int) $toko->id) {
            abort(403, 'Produk ini bukan milik toko Anda.');
        }
    }
}
