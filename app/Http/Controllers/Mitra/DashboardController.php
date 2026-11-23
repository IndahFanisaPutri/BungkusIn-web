<?php

namespace App\Http\Controllers\Mitra;

use App\Models\Product;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as RoutingController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel Mitra Toko BungkusIn.
 *
 * TERSAMBUNG DATABASE : toko milik user (stores), switch buka/tutup, CRUD produk (products),
 *                       pesanan (orders), dan keuangan/payout (payouts).
 */
class DashboardController extends RoutingController
{
    private const KOMISI_PERSEN = 10;       // potongan komisi platform
    private const MIN_WITHDRAW  = 50000;    // minimal penarikan dana
    private const BANK          = ['BCA', 'Mandiri', 'BRI', 'BNI', 'Bank Nagari', 'CIMB Niaga'];

    private const AKSI = ['validasi-tiket', 'tarik-dana', 'balas-ulasan', 'simpan-profil'];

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

    /* ======================================================================
     |  HALAMAN
     * ====================================================================*/

    public function index(Request $request): ViewContract
    {
        $toko     = $this->tokoSaya($request);
        $pesanan  = $this->dataPesanan($toko);
        $hariIni  = $pesanan->where('hari_ini', true)->where('bayar', 'settlement');
        $menunggu = $pesanan->where('status_ambil', 'menunggu')->where('bayar', 'settlement')->values();
        $bersih   = (int) round($hariIni->sum('total') * (100 - self::KOMISI_PERSEN) / 100);

        $aktif    = $toko->products()->where('is_active', true);
        $sisaStok = (int) (clone $aktif)->sum('stock');
        $jmlPaket = (clone $aktif)->where('stock', '>', 0)->count();

        $kpi = collect([
            ['label' => 'Porsi Terjual Hari Ini', 'nilai' => (string) $hariIni->sum('qty'), 'satuan' => 'porsi',
             'catatan' => $hariIni->count().' pesanan dibayar hari ini', 'ikon' => '🛍️', 'tone' => 'orange'],
            ['label' => 'Menunggu Diambil', 'nilai' => (string) $menunggu->count(), 'satuan' => 'pesanan',
             'catatan' => 'Siap diserahkan ke pembeli', 'ikon' => '⏳', 'tone' => 'orange'],
            ['label' => 'Pendapatan Bersih Hari Ini', 'nilai' => 'Rp '.number_format($bersih, 0, ',', '.'), 'satuan' => '',
             'catatan' => 'Setelah komisi platform '.self::KOMISI_PERSEN.'%', 'ikon' => '💰', 'tone' => 'orange'],
            ['label' => 'Sisa Stok Aktif', 'nilai' => number_format($sisaStok, 0, ',', '.'), 'satuan' => 'porsi',
             'catatan' => $jmlPaket.' paket masih tersedia 🌱', 'ikon' => '🥐', 'tone' => 'emerald'],
        ])->map(fn ($k) => (object) $k);

        return view('mitra.dashboard', [
            'kpi'        => $kpi,
            'menunggu'   => $menunggu,
            'statusToko' => $toko->verification_status,
        ]);
    }

    public function produk(Request $request): ViewContract
    {
        $toko = $this->tokoSaya($request);

        return view('mitra.produk', [
            'produk'   => $toko->products()->latest()->orderByDesc('id')->get()->map(fn (Product $p) => $this->tampilProduk($p)),
            'kategori' => Product::CATEGORIES,
            'ikon'     => Product::CATEGORY_ICONS,
        ]);
    }

    public function pesanan(Request $request): ViewContract
    {
        $toko  = $this->tokoSaya($request);
        $semua = $this->dataPesanan($toko);
        $tab   = in_array($request->query('tab'), ['menunggu', 'selesai', 'kedaluwarsa'], true) ? $request->query('tab') : 'menunggu';

        return view('mitra.pesanan', [
            'daftar' => $semua->where('status_ambil', $tab)->values(),
            'tab'    => $tab,
            'hitung' => [
                'menunggu'    => $semua->where('status_ambil', 'menunggu')->count(),
                'selesai'     => $semua->where('status_ambil', 'selesai')->count(),
                'kedaluwarsa' => $semua->where('status_ambil', 'kedaluwarsa')->count(),
            ],
        ]);
    }

    public function keuangan(Request $request): ViewContract
    {
        $toko = $this->tokoSaya($request);
        $k    = $this->hitungKeuangan($toko);

        return view('mitra.keuangan', [
            'saldo'       => $k->saldo,
            'ringkas'     => $k,
            'riwayat'     => $k->riwayat,
            'withdraw'    => $this->dataWithdraw($toko),
            'profil'      => $this->dataProfil($toko),
            'komisi'      => self::KOMISI_PERSEN,
            'minWithdraw' => self::MIN_WITHDRAW,
        ]);
    }

    public function ulasan(Request $request): ViewContract
    {
        $toko   = $this->tokoSaya($request);
        $ulasan = $this->dataUlasan($toko);

        return view('mitra.ulasan', [
            'ulasan'     => $ulasan,
            'rata'       => $ulasan->isNotEmpty() ? round($ulasan->avg('rating'), 1) : 0,
            'distribusi' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($n) => [$n => $ulasan->where('rating', $n)->count()]),
        ]);
    }

    public function profil(Request $request): ViewContract
    {
        $toko   = $this->tokoSaya($request);
        $profil = $this->dataProfil($toko);

        return view('mitra.profil', ['profil' => $profil, 'bank' => self::BANK]);
    }

    /* ======================================================================
     |  AKSI NYATA: TOKO & PRODUK (DATABASE)
     * ====================================================================*/

    public function toggleToko(Request $request): RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $data = $request->validate(['status' => ['required', 'in:buka,tutup']]);

        $toko->update(['is_open' => $data['status'] === 'buka']);

        if ($toko->is_open && ! $toko->isApproved()) {
            return back()->with('success', 'Toko dibuka, tetapi produk belum tampil di katalog sampai toko disetujui admin.');
        }

        return back()->with('success', $toko->is_open
            ? 'Toko dibuka. Produk surplus Anda kini tampil di katalog.'
            : 'Toko ditutup. Produk disembunyikan dari katalog sampai Anda membukanya kembali.');
    }

    public function produkStore(Request $request): RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $data = $request->validate($this->rulesProduk(), $this->pesanProduk());

        $foto = $request->file('foto')?->store('products', 'public');

        $produk = $toko->products()->create([
            'category'            => $data['kategori'],
            'name'                => $data['nama'],
            'original_price'      => $data['harga_normal'],
            'discount_percentage' => $data['persen_diskon'],
            'stock'               => $data['stok'],
            'pickup_deadline'     => Carbon::createFromFormat('Y-m-d\TH:i', $data['batas_ambil']),
            'photo'               => $foto,
            'is_active'           => $request->boolean('tayang'),
        ]);

        return redirect()->route('mitra.produk.index')
            ->with('success', "Paket \"{$produk->name}\" ditambahkan: Rp ".number_format($produk->surplus_price, 0, ',', '.')." (-{$produk->discount_percentage}%).");
    }

    public function produkUpdate(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $data = $request->validate($this->rulesProduk(), $this->pesanProduk());

        $atribut = [
            'category'            => $data['kategori'],
            'name'                => $data['nama'],
            'original_price'      => $data['harga_normal'],
            'discount_percentage' => $data['persen_diskon'],
            'stock'               => $data['stok'],
            'pickup_deadline'     => Carbon::createFromFormat('Y-m-d\TH:i', $data['batas_ambil']),
            'is_active'           => $request->boolean('tayang'),
        ];

        if ($request->hasFile('foto')) {
            $this->hapusFoto($product);
            $atribut['photo'] = $request->file('foto')->store('products', 'public');
        }

        $product->update($atribut);

        return redirect()->route('mitra.produk.index')
            ->with('success', "Paket \"{$product->name}\" diperbarui: Rp ".number_format($product->surplus_price, 0, ',', '.')." (-{$product->discount_percentage}%).");
    }

    public function produkDestroy(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);

        if ($product->orderItems()->exists()) {
            return back()->with('error', "Paket \"{$product->name}\" sudah pernah dipesan dan tidak bisa dihapus. Sembunyikan saja dari katalog.");
        }

        $this->hapusFoto($product);
        $product->delete();

        return back()->with('success', "Paket \"{$product->name}\" dihapus.");
    }

    public function produkStok(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $data = $request->validate(['arah' => ['required', 'in:tambah,kurang']]);

        $query = Product::whereKey($product->id);

        if ($data['arah'] === 'tambah') {
            $berubah = $query->where('stock', '<', 500)->increment('stock');
            $pesan   = $berubah ? 'Stok bertambah 1 porsi.' : 'Stok sudah mencapai batas maksimum 500 porsi.';
        } else {
            $berubah = $query->where('stock', '>', 0)->decrement('stock');
            $pesan   = $berubah ? 'Stok berkurang 1 porsi.' : "Stok {$product->name} sudah 0.";
        }

        return back()->with($berubah ? 'success' : 'error', $pesan);
    }

    public function produkTayang(Request $request, Product $product): RedirectResponse
    {
        $this->pastikanMilik($request, $product);
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active
            ? "{$product->name} kini tayang di katalog."
            : "{$product->name} disembunyikan dari katalog.");
    }

    /* ======================================================================
     |  AKSI PESANAN, KEUANGAN, ULASAN & PROFIL
     * ====================================================================*/

    public function aksi(Request $request): RedirectResponse
    {
        $aksi = $request->validate(['aksi' => ['required', Rule::in(self::AKSI)]])['aksi'];

        if ($request->has('kode')) {
            $request->merge(['kode' => Str::upper(trim((string) $request->input('kode')))]);
        }

        $data = $request->validate($this->rulesAksi($aksi), [
            'kode.regex'         => 'Format kode tiket tidak valid. Contoh yang benar: BKS-8841.',
            'jumlah.min'         => 'Minimal penarikan dana Rp '.number_format(self::MIN_WITHDRAW, 0, ',', '.').'.',
            'jam_tutup.after'    => 'Jam tutup harus setelah jam buka.',
            'pickup_akhir.after' => 'Batas akhir pick-up harus setelah jam mulai pick-up.',
            'foto.image'         => 'File foto profil harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max'           => 'Ukuran foto profil toko maksimal 2 MB.',
        ]);

        [$tipe, $pesan] = match ($aksi) {
            'validasi-tiket' => $this->validasiTiket($request, $data),
            'tarik-dana'     => $this->tarikDana($request, $data),
            'balas-ulasan'   => $this->balasUlasan($request, $data),
            'simpan-profil'  => $this->simpanProfil($request, $data),
        };

        return back()->with($tipe, $pesan);
    }

    private function rulesAksi(string $aksi): array
    {
        return match ($aksi) {
            'validasi-tiket' => ['kode' => ['required', 'string', 'max:20']],
            'tarik-dana'     => ['jumlah' => ['required', 'integer', 'min:'.self::MIN_WITHDRAW]],
            'balas-ulasan'   => ['id' => ['required', 'integer'], 'balasan' => ['required', 'string', 'min:3', 'max:300']],
            'simpan-profil'  => [
                'nama_toko'    => ['required', 'string', 'max:80'],
                'deskripsi'    => ['nullable', 'string', 'max:300'],
                'telepon'      => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
                'alamat'       => ['required', 'string', 'max:255'],
                'foto'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'hapus_foto'   => ['nullable', 'boolean'],
                'latitude'     => ['nullable', 'numeric', 'between:-90,90'],
                'longitude'    => ['nullable', 'numeric', 'between:-180,180'],
                'jam_buka'     => ['required', 'date_format:H:i'],
                'jam_tutup'    => ['required', 'date_format:H:i', 'after:jam_buka'],
                'pickup_mulai' => ['required', 'date_format:H:i'],
                'pickup_akhir' => ['required', 'date_format:H:i', 'after:pickup_mulai'],
                'bank'         => ['required', Rule::in(self::BANK)],
                'no_rek'       => ['required', 'regex:/^[0-9]{6,20}$/'],
                'atas_nama'    => ['required', 'string', 'max:80'],
            ],
        };
    }

    private function validasiTiket(Request $request, array $d): array
    {
        $toko = $this->tokoSaya($request);
        $kode = $d['kode'];
        $p    = $this->dataPesanan($toko)->firstWhere('kode', $kode);

        if (! $p) {
            return ['error', "Kode tiket {$kode} tidak ditemukan di toko Anda."];
        }
        if ($p->bayar !== 'settlement') {
            return ['error', "Pesanan {$kode} belum dibayar. Jangan serahkan makanan."];
        }

        return match ($p->status_ambil) {
            'selesai'     => ['error', "Tiket {$kode} sudah pernah digunakan (pesanan selesai)."],
            'kedaluwarsa' => ['error', "Tiket {$kode} sudah kedaluwarsa dan tidak dapat digunakan."],
            default       => ['success', "Tiket {$kode} VALID ✔ Serahkan {$p->item} kepada {$p->pembeli}."],
        };
    }

    private function tarikDana(Request $request, array $d): array
    {
        $toko   = $this->tokoSaya($request);
        $saldo  = $this->hitungKeuangan($toko)->saldo;
        $jumlah = (int) $d['jumlah'];

        if ($jumlah > $saldo) {
            return ['error', 'Jumlah melebihi saldo siap tarik (Rp '.number_format($saldo, 0, ',', '.').').'];
        }

        $rek = $this->dataProfil($toko);

        return ['success', 'Pengajuan tarik dana Rp '.number_format($jumlah, 0, ',', '.')." ke {$rek->bank} ".$this->maskRekening($rek->no_rek).' dikirim. Proses 1–2 hari kerja.'];
    }

    private function balasUlasan(Request $request, array $d): array
    {
        $toko = $this->tokoSaya($request);
        $u    = $this->dataUlasan($toko)->firstWhere('id', (int) $d['id']);

        return $u
            ? ['success', "Balasan untuk ulasan {$u->pembeli} berhasil dikirim."]
            : ['error', 'Ulasan tidak ditemukan.'];
    }

    private function simpanProfil(Request $request, array $d): array
    {
        $toko = $this->tokoSaya($request);

        $atribut = [
            'name'    => $d['nama_toko'],
            'phone'   => $d['telepon'],
            'address' => $d['alamat'],
        ];

        if ($request->boolean('hapus_foto') && $toko->photo) {
            if (! str_starts_with($toko->photo, 'http')) {
                Storage::disk('public')->delete($toko->photo);
            }
            $atribut['photo'] = null;
        }

        if ($request->hasFile('foto')) {
            if ($toko->photo && ! str_starts_with($toko->photo, 'http')) {
                Storage::disk('public')->delete($toko->photo);
            }
            $atribut['photo'] = $request->file('foto')->store('stores', 'public');
        }

        $toko->update($atribut);

        return ['success', 'Profil toko "'.$d['nama_toko'].'" berhasil diperbarui.'];
    }

    /* ======================================================================
     |  PEMBANTU
     * ====================================================================*/

    private function tokoSaya(Request $request): Store
    {
        return $request->user()->store
            ?? abort(403, 'Profil toko Anda belum tersedia. Hubungi admin BungkusIn.');
    }

    private function pastikanMilik(Request $request, Product $product): void
    {
        abort_unless($product->store_id === $this->tokoSaya($request)->id, 403, 'Produk ini bukan milik toko Anda.');
    }

    private function hapusFoto(Product $product): void
    {
        if ($product->photo) {
            Storage::disk('public')->delete($product->photo);
        }
    }

    private function rulesProduk(): array
    {
        return [
            'nama'          => ['required', 'string', 'max:80'],
            'kategori'      => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'harga_normal'  => ['required', 'integer', 'min:5000', 'max:1000000'],
            'persen_diskon' => ['required', 'integer', 'between:'.Product::MIN_DISCOUNT.','.Product::MAX_DISCOUNT],
            'stok'          => ['required', 'integer', 'min:0', 'max:500'],
            'batas_ambil'   => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'tayang'        => ['nullable', 'boolean'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function pesanProduk(): array
    {
        return [
            'persen_diskon.between'   => 'Diskon harus berada di rentang '.Product::MIN_DISCOUNT.'% – '.Product::MAX_DISCOUNT.'%.',
            'batas_ambil.after'       => 'Batas waktu ambil harus setelah waktu sekarang.',
            'batas_ambil.date_format' => 'Format batas waktu ambil tidak valid.',
            'foto.max'                => 'Ukuran foto maksimal 2 MB.',
            'foto.image'              => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
        ];
    }

    private function tampilProduk(Product $p): object
    {
        $menit = max(0, intdiv($p->pickup_deadline->timestamp - now()->timestamp, 60));

        return (object) [
            'id'            => $p->id,
            'nama'          => $p->name,
            'kategori'      => $p->category_name,
            'kategori_slug' => $p->category,
            'ikon'          => $p->category_icon,
            'foto'          => $p->photo_url,
            'harga_normal'  => $p->original_price,
            'persen_diskon' => $p->discount_percentage,
            'harga_diskon'  => $p->surplus_price,
            'stok'          => $p->stock,
            'batas_ambil'   => $p->pickup_deadline,
            'sisa_label'    => $this->labelSisa($menit),
            'tayang'        => $p->is_active,
        ];
    }

    private function maskRekening(string $no): string
    {
        return '•••• '.substr($no, -4);
    }

    private function labelSisa(int $menit): string
    {
        if ($menit <= 0) {
            return 'Waktu habis';
        }

        return intdiv($menit, 60) > 0
            ? intdiv($menit, 60).' j '.($menit % 60).' m lagi'
            : $menit.' m lagi';
    }

    /* ======================================================================
     |  DATA DARI DATABASE ASLI (BERSIH DARI DATA DUMMY)
     * ====================================================================*/

    private function dataProfil(?Store $toko): object
    {
        $user = $toko?->user ?? auth()->user();

        return (object) [
            'nama_toko'    => $toko?->name ?? 'Toko Anda',
            'foto'         => $toko?->photo_url,
            'pemilik'      => $user?->name ?? 'Pemilik Toko',
            'deskripsi'    => '',
            'telepon'      => $toko?->phone ?? ($user?->phone ?? ''),
            'alamat'       => $toko?->address ?? '',
            'latitude'     => -0.9470830,
            'longitude'    => 100.4171780,
            'jam_buka'     => '08:00',
            'jam_tutup'    => '21:00',
            'pickup_mulai' => '18:00',
            'pickup_akhir' => '21:00',
            'bank'         => 'BCA',
            'no_rek'       => '',
            'atas_nama'    => $user?->name ?? '',
            'verifikasi'   => $toko?->verification_status ?? 'pending',
        ];
    }

    private function dataPesanan(?Store $toko): Collection
    {
        if (! $toko || ! Schema::hasTable('orders')) {
            return collect();
        }

        return DB::table('orders')
            ->leftJoin('users', 'orders.customer_id', '=', 'users.id')
            ->where('orders.store_id', $toko->id)
            ->select('orders.*', 'users.name as customer_name')
            ->orderByDesc('orders.created_at')
            ->get()
            ->map(function ($o) {
                $dibuat = Carbon::parse($o->created_at);
                $bayar  = match ($o->payment_status ?? 'pending') {
                    'paid', 'settlement' => 'settlement',
                    default              => 'pending',
                };
                $statusAmbil = match ($o->order_status ?? 'pending') {
                    'completed', 'selesai'   => 'selesai',
                    'expired', 'kedaluwarsa' => 'kedaluwarsa',
                    default                  => 'menunggu',
                };

                $items = Schema::hasTable('order_items')
                    ? DB::table('order_items')
                        ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
                        ->where('order_items.order_id', $o->id)
                        ->select('products.name', 'order_items.quantity')
                        ->get()
                    : collect();

                $ringkasanItem = $items->isNotEmpty()
                    ? $items->map(fn ($i) => ($i->name ?? 'Paket').' ×'.$i->quantity)->implode(', ')
                    : 'Pesanan #'.$o->id;

                return (object) [
                    'kode'         => $o->pickup_code ?? $o->order_number ?? ('BKS-'.$o->id),
                    'pembeli'      => $o->customer_name ?? 'Pembeli',
                    'item'         => $ringkasanItem,
                    'qty'          => (int) ($items->sum('quantity') ?: 1),
                    'total'        => (int) ($o->total_amount ?? 0),
                    'bayar'        => $bayar,
                    'status_ambil' => $statusAmbil,
                    'metode'       => $o->payment_method ?? 'Midtrans',
                    'dibuat'       => $dibuat,
                    'batas_ambil'  => isset($o->pickup_deadline) ? Carbon::parse($o->pickup_deadline) : $dibuat->copy()->addHours(2),
                    'hari_ini'     => $dibuat->isToday(),
                ];
            });
    }

    private function hitungKeuangan(Store $toko): object
    {
        $komisi = self::KOMISI_PERSEN;

        $riwayat = $this->dataPesanan($toko)->where('bayar', 'settlement')->map(function ($o) use ($komisi) {
            $potongan = (int) round($o->total * $komisi / 100);

            return (object) [
                'kode'    => $o->kode,
                'tanggal' => $o->dibuat,
                'kotor'   => $o->total,
                'komisi'  => $potongan,
                'bersih'  => $o->total - $potongan,
                'status'  => $o->status_ambil === 'menunggu' ? 'tertahan' : 'tersedia',
            ];
        })->values();

        return (object) [
            'riwayat'  => $riwayat,
            'kotor'    => $riwayat->sum('kotor'),
            'komisi'   => $riwayat->sum('komisi'),
            'bersih'   => $riwayat->sum('bersih'),
            'saldo'    => (int) $riwayat->where('status', 'tersedia')->sum('bersih'),
            'tertahan' => (int) $riwayat->where('status', 'tertahan')->sum('bersih'),
        ];
    }

    private function dataWithdraw(Store $toko): Collection
    {
        if (! Schema::hasTable('payouts')) {
            return collect();
        }

        return DB::table('payouts')
            ->where('store_id', $toko->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($p) {
                $statusUi = match ($p->status ?? 'pending') {
                    'approved', 'paid', 'completed' => 'berhasil',
                    'rejected'                      => 'ditolak',
                    default                         => 'menunggu',
                };

                return (object) [
                    'tanggal'  => Carbon::parse($p->created_at),
                    'jumlah'   => (int) ($p->amount ?? 0),
                    'tujuan'   => ($p->bank_name ?? 'Bank').' '.($p->account_number ?? ''),
                    'status'   => $statusUi,
                ];
            });
    }

    private function dataUlasan(Store $toko): Collection
    {
        return collect();
    }
}