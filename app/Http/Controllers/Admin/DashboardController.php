<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as RoutingController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DashboardController extends RoutingController
{
    private const CO2_KG_PER_PORSI = 2.5;
    private const CO2_KG_PER_POHON = 21;

    private const STATUS_UI = [
        'pending'   => 'menunggu',
        'approved'  => 'aktif',
        'suspended' => 'ditangguhkan',
        'rejected'  => 'ditolak',
    ];

    private const TRANSISI = [
        'pending'   => ['approved', 'rejected'],
        'approved'  => ['suspended'],
        'suspended' => ['approved'],
        'rejected'  => ['approved'],
    ];

    private const PESAN = [
        'tangguhkan-user'  => 'Akun :ref ditangguhkan.',
        'aktifkan-user'    => 'Akun :ref diaktifkan kembali.',
        'simpan-komisi'    => 'Komisi platform diatur menjadi :ref.',
        'setujui-withdraw' => 'Pencairan dana :ref disetujui dan masuk antrean transfer.',
        'tolak-withdraw'   => 'Pencairan dana :ref ditolak.',
        'simpan-statistik' => 'Statistik dampak sosial beranda berhasil disimpan.',
        'simpan-banner'    => 'Banner ":ref" berhasil disimpan.',
        'buat-voucher'     => 'Voucher :ref berhasil dibuat.',
        'hapus-voucher'    => 'Voucher :ref dihapus.',
    ];

    private const RULES = [
        'simpan-komisi'    => ['komisi' => ['required', 'numeric', 'between:1,30']],
        'simpan-statistik' => [
            'porsi'    => ['required', 'integer', 'min:0'],
            'co2'      => ['required', 'numeric', 'min:0'],
            'mitra'    => ['required', 'integer', 'min:0'],
            'pengguna' => ['required', 'integer', 'min:0'],
        ],
        'simpan-banner'    => ['judul' => ['required', 'string', 'max:80'], 'subjudul' => ['nullable', 'string', 'max:160']],
        'buat-voucher'     => ['kode' => ['required', 'alpha_dash', 'max:20'], 'potongan' => ['required', 'integer', 'between:1,100']],
    ];

    private const REF_FIELD = [
        'simpan-komisi' => 'komisi',
        'simpan-banner' => 'judul',
        'buat-voucher'  => 'kode',
    ];

    public function __construct()
    {
        Carbon::setLocale('id');

        View::share('antreanMitra', Store::where('verification_status', 'pending')->count());
        View::share('rp', fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'));
        View::share('angka', fn ($n) => number_format((float) $n, 0, ',', '.'));
    }

    /* ======================================================================
     |  DASHBOARD UTAMA SUPER ADMIN
     * ====================================================================*/

    public function index(): ViewContract
    {
        $porsi         = (int) Product::listed()->sum('stock');
        $gmv           = $this->hitungGmvDibayar();
        $orderDibayar  = $this->hitungOrderDibayar();

        $mitraAktif    = Store::where('verification_status', 'approved')->count();
        $mitraMenunggu = Store::where('verification_status', 'pending')->count();

        $totalUser     = User::count();
        $totalCustomer = User::where('role', 'customer')->count();

        $kpi = collect([
            [
                'label'   => 'Produk Surplus Tayang',
                'nilai'   => number_format(Product::listed()->count(), 0, ',', '.'),
                'satuan'  => 'paket',
                'catatan' => number_format($porsi, 0, ',', '.').' porsi tersedia hari ini',
                'tone'    => 'emerald',
            ],
            [
                'label'   => 'Total Transaksi (GMV)',
                'nilai'   => 'Rp '.number_format($gmv, 0, ',', '.'),
                'satuan'  => '',
                'catatan' => $orderDibayar.' pesanan berstatus dibayar',
                'tone'    => 'orange',
            ],
            [
                'label'   => 'Mitra Aktif',
                'nilai'   => (string) $mitraAktif,
                'satuan'  => 'toko',
                'catatan' => $mitraMenunggu.' menunggu verifikasi',
                'tone'    => 'orange',
            ],
            [
                'label'   => 'Total Pengguna',
                'nilai'   => number_format($totalUser, 0, ',', '.'),
                'satuan'  => 'akun',
                'catatan' => number_format($totalCustomer, 0, ',', '.').' pembeli terdaftar',
                'tone'    => 'emerald',
            ],
        ])->map(fn ($k) => (object) $k);

        $antrean = Store::with(['user:id,name,email,phone', 'products:id,store_id,category'])
            ->where('verification_status', 'pending')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Store $s) => $this->tampilToko($s));

        $orderTotalCol = $this->kolomTotalOrder();
        $orderStatusCol = $this->kolomStatusPembayaranOrder();
        $orderFulfillmentCol = $this->kolomFulfillmentOrder();

        $transaksiLive = Schema::hasTable('orders')
            ? Order::with(['customer:id,name', 'store:id,name'])
                ->latest()
                ->take(6)
                ->get()
                ->map(fn (Order $o) => (object) [
                    'id'                 => $o->id,
                    'kode'               => $o->order_code ?? ('BGK-'.$o->id),
                    'pembeli'            => $o->customer?->name ?? ($o->customer_name ?? 'Pembeli'),
                    'toko'               => $o->store?->name ?? 'Toko Mitra',
                    'total'              => $orderTotalCol ? (int) ($o->{$orderTotalCol} ?? 0) : 0,
                    'payment_status'     => $orderStatusCol ? (string) ($o->{$orderStatusCol} ?? 'pending') : 'pending',
                    'fulfillment_status' => $orderFulfillmentCol ? (string) ($o->{$orderFulfillmentCol} ?? 'pending') : 'pending',
                    'waktu'              => $o->created_at,
                ])
            : collect();

        $payoutAmountCol = $this->kolomJumlahPayout();
        $payoutCommissionCol = Schema::hasTable('payouts') && Schema::hasColumn('payouts', 'commission_deducted')
            ? 'commission_deducted'
            : null;

        $antreanPayout = Schema::hasTable('payouts') && Schema::hasColumn('payouts', 'status')
            ? Payout::with('store:id,name')
                ->where('status', 'pending')
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (Payout $p) => (object) [
                    'id'       => $p->id,
                    'toko'     => $p->store?->name ?? 'Toko Mitra',
                    'jumlah'   => $payoutAmountCol ? (int) ($p->{$payoutAmountCol} ?? 0) : 0,
                    'komisi'   => $payoutCommissionCol ? (int) ($p->{$payoutCommissionCol} ?? 0) : 0,
                    'diajukan' => $p->created_at,
                ])
            : collect();

        $komisiPersen = Schema::hasTable('settings')
            ? (float) (DB::table('settings')->where('key', 'komisi_platform')->value('value') ?? 10)
            : 10;

        $promos = Schema::hasTable('promos')
            ? Promo::orderByDesc('is_active')->latest()->get()
            : collect();

        return view('admin.dashboard', [
            'kpi'            => $kpi,
            'antrean'        => $antrean,
            'transaksiLive'  => $transaksiLive,
            'antreanPayout'  => $antreanPayout,
            'komisiPersen'   => $komisiPersen,
            'promos'         => $promos,
            'produkNonaktif' => Product::where('is_active', false)->count(),
        ]);
    }

    /* ======================================================================
     |  PENGATURAN KOMISI & CRUD PROMO BERANDA
     * ====================================================================*/

    public function simpanKomisi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'komisi' => ['required', 'numeric', 'between:1,30'],
        ]);

        if (Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'komisi_platform'],
                ['value' => (string) $data['komisi'], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return back()->with('success', "Komisi platform diperbarui menjadi {$data['komisi']}%.");
    }

    public function storePromo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code'             => ['required', 'alpha_dash', 'max:30', 'unique:promos,code'],
            'title'            => ['required', 'string', 'max:100'],
            'discount_percent' => ['required', 'integer', 'between:1,100'],
        ]);

        Promo::create([
            'code'             => Str::upper($data['code']),
            'title'            => $data['title'],
            'discount_percent' => $data['discount_percent'],
            'is_active'        => true,
        ]);

        return back()->with('success', 'Promo '.Str::upper($data['code']).' berhasil ditambahkan dan tayang di halaman utama.');
    }

    public function updatePromo(Request $request, Promo $promo): RedirectResponse
    {
        $data = $request->validate([
            'code'             => ['required', 'alpha_dash', 'max:30', Rule::unique('promos', 'code')->ignore($promo->id)],
            'title'            => ['required', 'string', 'max:100'],
            'discount_percent' => ['required', 'integer', 'between:1,100'],
        ]);

        $promo->update([
            'code'             => Str::upper($data['code']),
            'title'            => $data['title'],
            'discount_percent' => $data['discount_percent'],
        ]);

        return back()->with('success', "Promo {$promo->code} berhasil diperbarui.");
    }

    public function togglePromo(Promo $promo): RedirectResponse
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', $promo->is_active
            ? "Promo {$promo->code} diaktifkan kembali pada halaman utama."
            : "Promo {$promo->code} dinonaktifkan sementara.");
    }

    public function destroyPromo(Promo $promo): RedirectResponse
    {
        $kode = $promo->code;
        $promo->delete();

        return back()->with('success', "Promo {$kode} telah dihapus.");
    }

    /* ======================================================================
     |  MANAJEMEN MITRA & KATALOG
     * ====================================================================*/

    public function mitra(Request $request): ViewContract
    {
        $tab  = in_array($request->query('tab'), array_values(self::STATUS_UI), true) ? $request->query('tab') : 'menunggu';
        $cari = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($cari, '%_\\').'%';

        $statusDb = array_search($tab, self::STATUS_UI, true);

        $daftar = Store::with(['user:id,name,email,phone', 'products:id,store_id,category'])
            ->withCount(['products as produk_aktif' => fn ($q) => $q->where('is_active', true)])
            ->where('verification_status', $statusDb)
            ->when($cari !== '', fn ($q) => $q->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                  ->orWhere('address', 'like', $like)
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));
            }))
            ->latest()->get()
            ->map(fn (Store $s) => $this->tampilToko($s));

        $perStatus = Store::selectRaw('verification_status, COUNT(*) as total')->groupBy('verification_status')->pluck('total', 'verification_status');

        $hitung = [];
        foreach (self::STATUS_UI as $db => $ui) {
            $hitung[$ui] = (int) ($perStatus[$db] ?? 0);
        }

        return view('admin.mitra', compact('daftar', 'tab', 'cari', 'hitung'));
    }

    public function katalog(Request $request): ViewContract
    {
        $kategoriDipilih = trim((string) $request->query('kategori', ''));
        if (! array_key_exists($kategoriDipilih, Product::CATEGORIES)) {
            $kategoriDipilih = '';
        }

        $perKategori = Product::selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category');

        $kategori = collect(Product::CATEGORIES)->map(fn ($nama, $slug) => (object) [
            'slug'          => $slug,
            'nama'          => $nama,
            'ikon'          => Product::CATEGORY_ICONS[$slug] ?? '🍽️',
            'jumlah_produk' => (int) ($perKategori[$slug] ?? 0),
        ])->values();

        $produk = Product::with('store')
            ->when($kategoriDipilih !== '', fn ($q) => $q->where('category', $kategoriDipilih))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Product $p) => (object) [
                'id'            => $p->id,
                'nama'          => $p->name,
                'mitra'         => $p->store?->name ?? '—',
                'kategori'      => $p->category_name,
                'harga_normal'  => $p->original_price,
                'persen_diskon' => $p->discount_percentage,
                'harga_diskon'  => $p->surplus_price,
                'stok'          => $p->stock,
                'kedaluwarsa'   => $p->pickup_deadline,
                'moderasi'      => $p->is_active ? 'disetujui' : 'dinonaktifkan',
            ]);

        return view('admin.katalog', [
            'kategori'        => $kategori,
            'kategoriDipilih' => $kategoriDipilih,
            'produk'          => $produk,
            'perluTinjau'     => Product::where('is_active', false)->count(),
        ]);
    }

    /* ======================================================================
     |  AKSI NYATA (UPDATE DATABASE)
     * ====================================================================*/

    public function ubahStatusMitra(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'suspended'])]]);

        if (! in_array($data['status'], self::TRANSISI[$store->verification_status] ?? [], true)) {
            return back()->with('error', "Status toko \"{$store->name}\" tidak dapat diubah ke \"{$data['status']}\" dari kondisi saat ini.");
        }

        $store->update(['verification_status' => $data['status']]);

        return back()->with('success', match ($data['status']) {
            'approved'  => "Toko \"{$store->name}\" disetujui. Produk yang aktif kini dapat tampil di katalog.",
            'rejected'  => "Pengajuan toko \"{$store->name}\" ditolak.",
            'suspended' => "Toko \"{$store->name}\" ditangguhkan. Seluruh produknya disembunyikan dari katalog.",
        });
    }

    public function moderasiProduk(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $product->update(['is_active' => (bool) $data['is_active']]);

        return back()->with('success', $product->is_active
            ? "Produk \"{$product->name}\" diaktifkan kembali."
            : "Produk \"{$product->name}\" dinonaktifkan dan disembunyikan dari katalog.");
    }

    public function ubahStatusPayout(Request $request, Payout $payout): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);

        if ($payout->status !== 'pending') {
            return back()->with('error', 'Pengajuan pencairan dana ini sudah diproses sebelumnya.');
        }

        $payout->update(['status' => $data['status']]);
        $namaToko = $payout->store?->name ?? 'Mitra';
        $jumlah = (int) ($payout->amount ?? $payout->total_amount ?? 0);

        return back()->with('success', $data['status'] === 'approved'
            ? "Pencairan dana sebesar Rp ".number_format((float) $jumlah, 0, ',', '.')." untuk {$namaToko} telah disetujui."
            : "Pengajuan pencairan dana dari {$namaToko} ditolak.");
    }

    /* ======================================================================
     |  MANAJEMEN PENGGUNA, TRANSAKSI & KEUANGAN
     * ====================================================================*/

    public function users(Request $request): ViewContract
    {
        $customerCol = Schema::hasTable('orders') && Schema::hasColumn('orders', 'customer_id')
            ? 'customer_id'
            : (Schema::hasTable('orders') && Schema::hasColumn('orders', 'user_id') ? 'user_id' : null);

        $semua = User::with('store')->latest()->get()->map(function (User $u) use ($customerCol) {
            $peranUi = match (strtolower((string) $u->role)) {
                'admin', 'super_admin', 'superadmin' => 'admin',
                'merchant', 'mitra'                  => 'mitra',
                default                              => 'buyer',
            };

            $statusUi = 'aktif';
            $info     = 'Pembeli';

            if ($peranUi === 'admin') {
                $info = 'Super Admin';
            } elseif ($peranUi === 'mitra') {
                $info = $u->store?->name ?? 'Belum ada toko';
                if ($u->store && $u->store->verification_status === 'suspended') {
                    $statusUi = 'ditangguhkan';
                } elseif ($u->store && $u->store->verification_status === 'pending') {
                    $statusUi = 'menunggu';
                }
            } else {
                $jumlahOrder = (Schema::hasTable('orders') && $customerCol)
                    ? DB::table('orders')->where($customerCol, $u->id)->count()
                    : 0;
                $info = $jumlahOrder.' pesanan';
            }

            return (object) [
                'id'        => $u->id,
                'nama'      => $u->name,
                'email'     => $u->email,
                'peran'     => $peranUi,
                'status'    => $statusUi,
                'bergabung' => $u->created_at,
                'info'      => $info,
            ];
        });

        $peran = in_array($request->query('peran'), ['buyer', 'mitra', 'admin'], true) ? $request->query('peran') : '';
        $cari  = trim((string) $request->query('q', ''));

        $daftar = $semua
            ->when($peran !== '', fn (Collection $c) => $c->where('peran', $peran))
            ->when($cari !== '', fn (Collection $c) => $c->filter(
                fn ($u) => Str::contains(Str::lower("{$u->nama} {$u->email}"), Str::lower($cari))
            ))
            ->values();

        $hitung = [
            ''      => $semua->count(),
            'buyer' => $semua->where('peran', 'buyer')->count(),
            'mitra' => $semua->where('peran', 'mitra')->count(),
            'admin' => $semua->where('peran', 'admin')->count(),
        ];

        return view('admin.users', compact('daftar', 'peran', 'cari', 'hitung'));
    }

    public function transaksi(Request $request): ViewContract
    {
        $semua = collect();

        if (Schema::hasTable('orders')) {
            $totalCol = $this->kolomTotalOrder();
            $payCol = $this->kolomStatusPembayaranOrder();
            $fulfillCol = $this->kolomFulfillmentOrder();

            $semua = Order::with(['customer:id,name', 'store:id,name'])
                ->latest()
                ->get()
                ->map(function (Order $o) use ($totalCol, $payCol, $fulfillCol) {
                    $rawBayar = strtolower((string) ($payCol ? ($o->{$payCol} ?? 'pending') : 'pending'));
                    $statusBayar = match ($rawBayar) {
                        'paid', 'settlement', 'success', 'completed' => 'settlement',
                        'expired', 'expire'                          => 'expire',
                        'failed', 'deny', 'cancel', 'cancelled'      => 'deny',
                        default                                      => 'pending',
                    };

                    $rawPesanan = strtolower((string) ($fulfillCol ? ($o->{$fulfillCol} ?? 'menunggu_pembayaran') : 'menunggu_pembayaran'));
                    $statusPesanan = match ($rawPesanan) {
                        'pending', 'unpaid', 'menunggu_pembayaran' => 'menunggu_pembayaran',
                        'ready', 'ready_for_pickup', 'siap_diambil', 'paid' => 'siap_diambil',
                        'completed', 'picked_up', 'done', 'selesai' => 'selesai',
                        'cancelled', 'canceled', 'dibatalkan' => 'dibatalkan',
                        'expired', 'kedaluwarsa' => 'kedaluwarsa',
                        default => 'menunggu_pembayaran',
                    };

                    return (object) [
                        'id'             => $o->order_code ?? ('BGK-'.$o->id),
                        'midtrans_id'    => $o->midtrans_transaction_id ?: '-',
                        'pembeli'        => $o->customer_name ?: ($o->customer?->name ?? 'Pembeli'),
                        'toko'           => $o->store?->name ?? 'Toko Mitra',
                        'total'          => $totalCol ? (int) ($o->{$totalCol} ?? 0) : 0,
                        'metode'         => $o->payment_method ?: 'Midtrans',
                        'status_bayar'   => $statusBayar,
                        'tiket'          => $o->order_code ?? null,
                        'batas_ambil'    => ($o->created_at ?? now())->copy()->addHours(2),
                        'status_pesanan' => $statusPesanan,
                        'dibuat'         => $o->created_at ?? now(),
                    ];
                });
        }

        $status = in_array($request->query('status'), ['settlement', 'pending', 'expire', 'deny'], true) ? $request->query('status') : '';

        return view('admin.transaksi', [
            'daftar'  => $semua->when($status !== '', fn (Collection $c) => $c->where('status_bayar', $status))->values(),
            'status'  => $status,
            'ringkas' => (object) [
                'settlement' => $semua->where('status_bayar', 'settlement')->count(),
                'pending'    => $semua->where('status_bayar', 'pending')->count(),
                'gagal'      => $semua->whereIn('status_bayar', ['expire', 'deny'])->count(),
                'nilai'      => $semua->where('status_bayar', 'settlement')->sum('total'),
            ],
        ]);
    }

    public function keuangan(): ViewContract
    {
        $komisiPersen = Schema::hasTable('settings')
            ? (float) (DB::table('settings')->where('key', 'komisi_platform')->value('value') ?? 10)
            : 10;

        $totalGmv    = $this->hitungGmvDibayar();
        $gmvBulanIni = $this->hitungGmvDibayar(true);

        $withdraw = collect();
        $totalDicairkan = 0;

        if (Schema::hasTable('payouts')) {
            $amountCol = $this->kolomJumlahPayout();
            $hasStatus = Schema::hasColumn('payouts', 'status');

            $withdraw = Payout::with('store:id,name')
                ->latest()
                ->get()
                ->map(function (Payout $p) use ($amountCol, $hasStatus) {
                    $statusUi = match (strtolower((string) ($hasStatus ? ($p->status ?? 'pending') : 'pending'))) {
                        'approved', 'paid', 'completed' => 'disetujui',
                        'rejected'                      => 'ditolak',
                        default                         => 'menunggu',
                    };

                    return (object) [
                        'id'       => $p->id,
                        'mitra'    => $p->store?->name ?? 'Mitra',
                        'bank'     => 'Transfer Bank',
                        'rekening' => '-',
                        'jumlah'   => $amountCol ? (int) ($p->{$amountCol} ?? 0) : 0,
                        'diajukan' => $p->created_at,
                        'status'   => $statusUi,
                    ];
                });

            $totalDicairkan = $withdraw->where('status', 'disetujui')->sum('jumlah');
        }

        return view('admin.keuangan', [
            'komisiPersen' => $komisiPersen,
            'saldo'        => (object) [
                'komisi_tersedia'   => (int) round($totalGmv * ($komisiPersen / 100)),
                'komisi_bulan_ini'  => (int) round($gmvBulanIni * ($komisiPersen / 100)),
                'withdraw_menunggu' => $withdraw->where('status', 'menunggu')->sum('jumlah'),
                'total_dicairkan'   => $totalDicairkan,
            ],
            'withdraw'     => $withdraw,
        ]);
    }

    public function konten(): ViewContract
    {
        return view('admin.konten', [
            'statistik' => (object) [
                'porsi'    => (int) Product::listed()->sum('stock'),
                'co2'      => round((Product::listed()->sum('stock') * self::CO2_KG_PER_PORSI) / 1000, 1),
                'mitra'    => Store::where('verification_status', 'approved')->count(),
                'pengguna' => User::count(),
            ],
            'banner'    => $this->dataBanner(),
            'voucher'   => $this->dataVoucher(),
        ]);
    }

    public function aksi(Request $request, string $aksi): RedirectResponse
    {
        abort_unless(array_key_exists($aksi, self::PESAN), 404);

        if (isset(self::RULES[$aksi])) {
            $request->validate(self::RULES[$aksi]);
        }

        $ref = Str::limit(strip_tags((string) $request->input(self::REF_FIELD[$aksi] ?? 'ref', '')), 80);

        if ($aksi === 'simpan-komisi') {
            if (Schema::hasTable('settings')) {
                DB::table('settings')->updateOrInsert(
                    ['key' => 'komisi_platform'],
                    ['value' => (string) $request->input('komisi'), 'updated_at' => now(), 'created_at' => now()]
                );
            }
            $ref .= '%';
        } elseif ($aksi === 'buat-voucher') {
            $ref = Str::upper($ref);
        }

        return back()->with('success', strtr(self::PESAN[$aksi], [':ref' => $ref]));
    }

    /* ======================================================================
     |  PEMBANTU
     * ====================================================================*/

    private function kolomTotalOrder(): ?string
    {
        if (! Schema::hasTable('orders')) {
            return null;
        }

        foreach (['total_amount', 'grand_total', 'total', 'amount'] as $col) {
            if (Schema::hasColumn('orders', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function kolomStatusPembayaranOrder(): ?string
    {
        if (! Schema::hasTable('orders')) {
            return null;
        }

        foreach (['payment_status', 'status'] as $col) {
            if (Schema::hasColumn('orders', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function kolomFulfillmentOrder(): ?string
    {
        if (! Schema::hasTable('orders')) {
            return null;
        }

        foreach (['fulfillment_status', 'order_status', 'status'] as $col) {
            if (Schema::hasColumn('orders', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function kolomJumlahPayout(): ?string
    {
        if (! Schema::hasTable('payouts')) {
            return null;
        }

        foreach (['amount', 'total_amount', 'nominal'] as $col) {
            if (Schema::hasColumn('payouts', $col)) {
                return $col;
            }
        }

        return null;
    }

    private function queryOrderDibayar()
    {
        $query = Order::query();
        $statusCol = $this->kolomStatusPembayaranOrder();

        if ($statusCol) {
            $query->whereIn($statusCol, ['paid', 'settlement', 'success', 'completed']);
        }

        return $query;
    }

    private function hitungGmvDibayar(bool $bulanIniSaja = false): int
    {
        if (! Schema::hasTable('orders')) {
            return 0;
        }

        $totalCol = $this->kolomTotalOrder();
        if (! $totalCol) {
            return 0;
        }

        $query = $this->queryOrderDibayar();

        if ($bulanIniSaja && Schema::hasColumn('orders', 'created_at')) {
            $query->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year);
        }

        return (int) $query->sum($totalCol);
    }

    private function hitungOrderDibayar(): int
    {
        if (! Schema::hasTable('orders')) {
            return 0;
        }

        return (int) $this->queryOrderDibayar()->count();
    }

    private function tampilToko(Store $s): object
    {
        $kategori = $s->relationLoaded('products')
            ? $s->products->pluck('category')->countBy()->sortDesc()->keys()->first()
            : null;

        return (object) [
            'id'           => $s->id,
            'nama_toko'    => $s->name,
            'pemilik'      => $s->user?->name ?? '—',
            'email'        => $s->user?->email ?? '—',
            'telepon'      => $s->phone ?: ($s->user?->phone ?: '—'),
            'kota'         => Str::of($s->address)->afterLast(',')->trim()->toString(),
            'jenis'        => $kategori ? (Product::CATEGORIES[$kategori] ?? $kategori) : '—',
            'status'       => self::STATUS_UI[$s->verification_status] ?? 'menunggu',
            'bergabung'    => $s->created_at,
            'produk_aktif' => (int) ($s->produk_aktif ?? 0),
            'rating'       => null,
        ];
    }

    private function koleksi(array $baris): Collection
    {
        return collect($baris)->map(fn ($b) => (object) $b);
    }

    private function dataBanner(): Collection
    {
        return $this->koleksi([
            ['id' => 1, 'judul' => 'Selamatkan makanan lezat, hemat hingga 70%', 'subjudul' => 'Makanan surplus dari toko di sekitarmu, siap diambil hari ini.', 'aktif' => true, 'tayang' => 'Hero beranda'],
            ['id' => 2, 'judul' => 'Jadi Mitra BungkusIn', 'subjudul' => 'Ubah makanan sisa harian menjadi pendapatan tambahan.', 'aktif' => true, 'tayang' => 'Bagian ajakan mitra'],
        ]);
    }

    private function dataVoucher(): Collection
    {
        return $this->koleksi([]);
    }
}
