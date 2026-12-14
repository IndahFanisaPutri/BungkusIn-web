<?php

namespace App\Http\Controllers\Mitra;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreReview;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as RoutingController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel Mitra Toko BungkusIn.
 *
 * TERSAMBUNG DATABASE : toko milik user (stores), switch buka/tutup, CRUD produk (products),
 *                       pesanan (orders & tickets_payload), ulasan (store_reviews),
 *                       dan keuangan/payout (payouts).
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
     |  HALAMAN & REAL-TIME SYNC
     | ====================================================================*/

    private function susunPayloadDashboard(Store $toko): array
    {
        $now      = Product::currentTime();
        $pesanan  = $this->dataPesanan($toko);
        $hariIni  = $pesanan->where('hari_ini', true)->where('bayar', 'settlement');
        $menunggu = $pesanan->where('status_ambil', 'menunggu')->where('bayar', 'settlement')->values();
        $bersih   = (int) round($hariIni->sum('total') * (100 - self::KOMISI_PERSEN) / 100);

        $aktif    = $toko->products()->where('is_active', true);
        $sisaStok = (int) (clone $aktif)->sum('stock');
        $jmlPaket = (clone $aktif)->where('stock', '>', 0)->count();

        $kpi = collect([
            ['key' => 'terjual', 'label' => 'Porsi Terjual Hari Ini', 'nilai' => (string) $hariIni->sum('qty'), 'satuan' => 'porsi',
             'catatan' => $hariIni->count().' pesanan dibayar hari ini', 'ikon' => '🛍️', 'tone' => 'orange'],
            ['key' => 'menunggu', 'label' => 'Menunggu Diambil', 'nilai' => (string) $menunggu->count(), 'satuan' => 'pesanan',
             'catatan' => 'Siap diserahkan ke pembeli', 'ikon' => '⏳', 'tone' => 'orange'],
            ['key' => 'pendapatan', 'label' => 'Pendapatan Bersih Hari Ini', 'nilai' => 'Rp '.number_format($bersih, 0, ',', '.'), 'satuan' => '',
             'catatan' => 'Setelah komisi platform '.self::KOMISI_PERSEN.'%', 'ikon' => '💰', 'tone' => 'orange'],
            ['key' => 'stok', 'label' => 'Sisa Stok Aktif', 'nilai' => number_format($sisaStok, 0, ',', '.'), 'satuan' => 'porsi',
             'catatan' => $jmlPaket.' paket masih tersedia 🌱', 'ikon' => '🥐', 'tone' => 'emerald'],
        ])->map(fn ($k) => (object) $k);

        $daftarMenunggu = $menunggu->map(fn ($row) => [
            'kode'        => (string) $row->kode,
            'pembeli'     => (string) $row->pembeli,
            'item'        => (string) $row->item,
            'batas_ambil' => $row->batas_ambil instanceof Carbon
                ? $row->batas_ambil->copy()->setTimezone($now->getTimezone())->format('H:i')
                : (string) $row->batas_ambil,
            'metode'      => (string) $row->metode,
        ])->values();

        return [
            'kpi'          => $kpi,
            'menunggu'     => $menunggu,
            'statusToko'   => $toko->verification_status,
            'perluDiambil' => $menunggu->count(),
            'sync'         => [
                'perlu_diambil'   => $menunggu->count(),
                'diperbarui_pada' => $now->format('H:i:s'),
                'kpi'             => $kpi->map(fn ($k) => [
                    'key'     => $k->key,
                    'label'   => $k->label,
                    'nilai'   => $k->nilai,
                    'satuan'  => $k->satuan,
                    'catatan' => $k->catatan,
                ])->values(),
                'menunggu'        => $daftarMenunggu,
            ],
        ];
    }

    public function index(Request $request): ViewContract
    {
        $toko    = $this->tokoSaya($request);
        $payload = $this->susunPayloadDashboard($toko);

        return view('mitra.dashboard', [
            'kpi'        => $payload['kpi'],
            'menunggu'   => $payload['menunggu'],
            'statusToko' => $payload['statusToko'],
            'syncAwal'   => $payload['sync'],
        ]);
    }

    public function syncDashboard(Request $request): JsonResponse
    {
        $toko    = $this->tokoSaya($request);
        $payload = $this->susunPayloadDashboard($toko);

        return response()->json($payload['sync']);
    }

    public function produk(Request $request): ViewContract
    {
        $toko = $this->tokoSaya($request);
        $now  = Product::currentTime();

        return view('mitra.produk', [
            'produk'   => $toko->products()->with('store')->latest()->orderByDesc('id')->get()->map(fn (Product $p) => $this->tampilProduk($p, $now)),
            'kategori' => Product::CATEGORIES,
            'ikon'     => Product::CATEGORY_ICONS,
            'nowMs'    => $now->timestamp * 1000,
        ]);
    }

    public function pesanan(Request $request): ViewContract
    {
        $toko  = $this->tokoSaya($request);
        $now   = Product::currentTime();
        $semua = $this->dataPesanan($toko);
        $tab   = in_array($request->query('tab'), ['menunggu', 'selesai', 'kedaluwarsa'], true) ? $request->query('tab') : 'menunggu';

        $periode = in_array($request->query('periode'), ['semua', 'hari_ini', 'kemarin', '7_hari'], true)
            ? $request->query('periode')
            : 'semua';

        $tanggalFilter = trim((string) $request->query('tanggal', ''));
        $bulanFilter   = trim((string) $request->query('bulan', ''));

        $daftarTab = $semua->where('status_ambil', $tab)->values();

        if ($tab === 'selesai') {
            $daftarTab = $daftarTab->filter(function ($o) use ($periode, $tanggalFilter, $bulanFilter, $now) {
                $acuan = $o->diambil_pada ?? $o->dibuat;
                if (! $acuan) {
                    return true;
                }

                $acuanTz = $acuan->copy()->setTimezone($now->getTimezone());

                $cocokPeriode = match ($periode) {
                    'hari_ini' => $acuanTz->isSameDay($now),
                    'kemarin'  => $acuanTz->isSameDay($now->copy()->subDay()),
                    '7_hari'   => $acuanTz->gte($now->copy()->subDays(7)->startOfDay()),
                    default    => true,
                };

                if (! $cocokPeriode) {
                    return false;
                }

                if ($tanggalFilter !== '' && $acuanTz->format('Y-m-d') !== $tanggalFilter) {
                    return false;
                }

                if ($bulanFilter !== '' && $acuanTz->format('Y-m') !== $bulanFilter) {
                    return false;
                }

                return true;
            })->values();
        }

        return view('mitra.pesanan', [
            'daftar'        => $daftarTab,
            'tab'           => $tab,
            'periode'       => $periode,
            'tanggalFilter' => $tanggalFilter,
            'bulanFilter'   => $bulanFilter,
            'hitung'        => [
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
     | ====================================================================*/

    public function toggleToko(Request $request): RedirectResponse|JsonResponse
    {
        $toko = $this->tokoSaya($request);
        $data = $request->validate(['status' => ['required', 'in:buka,tutup']]);

        $toko->update(['is_open' => $data['status'] === 'buka']);

        if ($toko->is_open && ! $toko->isApproved()) {
            $pesan = 'Toko dibuka, tetapi produk belum tampil di katalog sampai toko disetujui admin.';
        } else {
            $pesan = $toko->is_open
                ? 'Toko dibuka. Produk surplus Anda kini tampil di katalog.'
                : 'Toko ditutup. Produk disembunyikan sementara dari katalog hingga Anda membukanya kembali.';
        }

        if ($request->expectsJson() || $request->ajax()) {
            $payload = $this->susunPayloadDashboard($toko);

            return response()->json([
                'ok'        => true,
                'tipe'      => 'success',
                'message'   => $pesan,
                'toko_buka' => (bool) $toko->is_open,
                'sync'      => $payload['sync'],
            ]);
        }

        return back()->with('success', $pesan);
    }

    public function produkStore(Request $request): RedirectResponse
    {
        $toko = $this->tokoSaya($request);
        $data = $this->validasiInputProduk($request);

        $foto       = $request->file('foto')?->store('products', 'public');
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
            $atribut['photo'] = $request->file('foto')->store('products', 'public');
        }

        $product->update($atribut);
        $product->refresh();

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
     | ====================================================================*/

    public function aksi(Request $request): RedirectResponse|JsonResponse
    {
        $aksi = $request->validate(['aksi' => ['required', Rule::in(self::AKSI)]])['aksi'];

        if ($request->has('kode')) {
            $request->merge(['kode' => $this->ekstrakKodeTiket((string) $request->input('kode'))]);
        }

        $data = $request->validate($this->rulesAksi($aksi), [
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

        if ($request->expectsJson() || $request->ajax()) {
            $toko = $this->tokoSaya($request);
            $sync = $this->susunPayloadDashboard($toko)['sync'];

            return response()->json([
                'ok'      => $tipe === 'success',
                'tipe'    => $tipe,
                'message' => $pesan,
                'sync'    => $sync,
            ], $tipe === 'success' ? 200 : 422);
        }

        return back()->with($tipe, $pesan);
    }

    private function rulesAksi(string $aksi): array
    {
        return match ($aksi) {
            'validasi-tiket' => ['kode' => ['required', 'string', 'max:120']],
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

    private function ekstrakKodeTiket(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded) && ! empty($decoded['kode'])) {
                return Str::upper(trim((string) $decoded['kode']));
            }
        }

        if (preg_match('/BKS-[A-Z0-9-]+/i', $trimmed, $m)) {
            return Str::upper($m[0]);
        }

        return Str::upper($trimmed);
    }

    private function cocokkanKodeTiket(string $kodeTersimpan, string $kodeInput): bool
    {
        $a = Str::upper(trim($kodeTersimpan));
        $b = Str::upper(trim($kodeInput));

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        if (str_starts_with($a, $b.'-T') || str_starts_with($a, $b.'-O')) {
            return true;
        }

        return false;
    }

    private function validasiTiket(Request $request, array $d): array
    {
        $toko = $this->tokoSaya($request);
        $kode = $this->ekstrakKodeTiket((string) $d['kode']);

        $p = $this->dataPesanan($toko)->first(
            fn ($row) => $this->cocokkanKodeTiket((string) ($row->kode ?? ''), $kode)
        );

        if (! $p) {
            return ['error', "Kode tiket {$kode} tidak ditemukan di toko Anda."];
        }
        if ($p->bayar !== 'settlement') {
            return ['error', "Pesanan {$p->kode} belum dibayar. Jangan serahkan makanan."];
        }

        return match ($p->status_ambil) {
            'selesai'     => ['error', "Tiket {$p->kode} sudah pernah digunakan (pesanan selesai)."],
            'kedaluwarsa' => ['error', "Tiket {$p->kode} sudah kedaluwarsa dan tidak dapat digunakan."],
            default       => $this->tandaiTiketSelesai($toko, $p),
        };
    }

    private function tandaiTiketSelesai(Store $toko, object $tiketRow): array
    {
        $waktuValidasi = Product::currentTime();
        $kodeTampil = (string) ($tiketRow->kode ?? '');
        $kodeAsli   = (string) ($tiketRow->kode_asli ?? $kodeTampil);
        $orderDbId  = (int) ($tiketRow->order_db_id ?? 0);
        $itemText   = (string) ($tiketRow->item ?? 'Pesanan');
        $pembeli    = (string) ($tiketRow->pembeli ?? 'Pembeli');

        $query = Order::orderByDesc('id');
        if ($orderDbId > 0) {
            $query->where('id', $orderDbId);
        } elseif (Schema::hasColumn('orders', 'store_id')) {
            $query->where('store_id', $toko->id);
        }

        $orders = $query->get();
        foreach ($orders as $ord) {
            $payload = $ord->tickets_payload ?? [];
            $diubah = false;

            foreach ($payload as &$pt) {
                $kodePt = (string) ($pt['kode'] ?? '');
                $cocokKode = ($kodePt === $kodeAsli || $kodePt === $kodeTampil || $this->cocokkanKodeTiket($kodePt, $kodeTampil));
                if ($cocokKode && (int) ($pt['toko_id'] ?? 0) === (int) $toko->id && ($pt['status'] ?? 'pending') !== 'selesai') {
                    $pt['status'] = 'selesai';
                    $pt['diambil_pada'] = $waktuValidasi->toDateTimeString();
                    $pt['jam_ambil'] = $waktuValidasi->format('H:i');
                    $diubah = true;
                    break;
                }
            }
            unset($pt);

            if ($diubah) {
                $semuaSelesai = ! empty($payload) && collect($payload)->every(fn ($pt) => ($pt['status'] ?? null) === 'selesai');
                $ord->update([
                    'tickets_payload' => $payload,
                    'status'          => $semuaSelesai ? 'selesai' : $ord->status,
                ]);

                return ['success', "Tiket {$kodeTampil} VALID ✔ Serahkan {$itemText} kepada {$pembeli} (Diambil pukul {$waktuValidasi->format('H:i')})."];
            }
        }

        return ['success', "Tiket {$kodeTampil} VALID ✔ Serahkan {$itemText} kepada {$pembeli} (Diambil pukul {$waktuValidasi->format('H:i')})."];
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

        if (Schema::hasTable('payouts')) {
            $now = Product::currentTime()->toDateTimeString();
            $insertData = [
                'store_id'   => $toko->id,
                'amount'     => $jumlah,
                'status'     => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (Schema::hasColumn('payouts', 'bank_name')) {
                $insertData['bank_name'] = $rek->bank;
            }
            if (Schema::hasColumn('payouts', 'account_number')) {
                $insertData['account_number'] = $rek->no_rek;
            }
            if (Schema::hasColumn('payouts', 'account_holder')) {
                $insertData['account_holder'] = $rek->atas_nama;
            }

            DB::table('payouts')->insert($insertData);
        }

        return ['success', 'Pengajuan tarik dana Rp '.number_format($jumlah, 0, ',', '.')." ke {$rek->bank} ".$this->maskRekening($rek->no_rek).' dikirim. Proses 1–2 hari kerja.'];
    }

    private function balasUlasan(Request $request, array $d): array
    {
        $toko = $this->tokoSaya($request);

        if (! Schema::hasTable('store_reviews')) {
            return ['error', 'Tabel ulasan belum tersedia. Jalankan migrasi terlebih dahulu.'];
        }

        if (! Schema::hasColumn('store_reviews', 'reply')) {
            return ['error', 'Kolom balasan (reply) belum ada di tabel store_reviews.'];
        }

        $review = StoreReview::with('user')
            ->where('store_id', $toko->id)
            ->whereKey((int) $d['id'])
            ->first();

        if (! $review) {
            return ['error', 'Ulasan tidak ditemukan.'];
        }

        $updateData = [
            'reply' => trim((string) $d['balasan']),
        ];

        if (Schema::hasColumn('store_reviews', 'replied_at')) {
            $updateData['replied_at'] = Product::currentTime()->toDateTimeString();
        }

        $review->update($updateData);

        $namaPembeli = $review->reviewer_name
            ?: ($review->customer_name ?: ($review->user?->name ?? 'Pembeli'));

        return ['success', "Balasan untuk ulasan {$namaPembeli} berhasil dikirim."];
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
     | ====================================================================*/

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

    private function parseBatasAmbil(string $raw): Carbon
    {
        $tz = Product::currentTime()->getTimezone();

        return Carbon::createFromFormat('Y-m-d\TH:i', trim($raw), $tz);
    }

    private function validasiInputProduk(Request $request): array
    {
        $validator = Validator::make($request->all(), $this->rulesProduk(), $this->pesanProduk());

        $validator->after(function ($v) use ($request) {
            $rawBatas = trim((string) $request->input('batas_ambil', ''));
            if ($rawBatas === '') {
                return;
            }

            try {
                $batas    = $this->parseBatasAmbil($rawBatas);
                $sekarang = Product::currentTime();

                if ($batas->lte($sekarang)) {
                    $v->errors()->add('batas_ambil', 'Batas waktu ambil harus setelah waktu sekarang.');
                }
            } catch (\Throwable) {
                $v->errors()->add('batas_ambil', 'Format batas waktu ambil tidak valid.');
            }
        });

        return $validator->validate();
    }

    private function minDiscount(): int
    {
        return min(1, (int) Product::MIN_DISCOUNT);
    }

    private function maxDiscount(): int
    {
        return max($this->minDiscount(), (int) Product::MAX_DISCOUNT);
    }

    private function rulesProduk(): array
    {
        return [
            'nama'          => ['required', 'string', 'max:80'],
            'kategori'      => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'harga_normal'  => ['required', 'integer', 'min:5000', 'max:1000000'],
            'persen_diskon' => ['required', 'integer', 'between:'.$this->minDiscount().','.$this->maxDiscount()],
            'stok'          => ['required', 'integer', 'min:0', 'max:500'],
            'batas_ambil'   => ['required', 'date_format:Y-m-d\TH:i'],
            'tayang'        => ['nullable', 'boolean'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function pesanProduk(): array
    {
        return [
            'persen_diskon.between'   => 'Diskon harus berada di rentang '.$this->minDiscount().'% – '.$this->maxDiscount().'%.',
            'batas_ambil.after'       => 'Batas waktu ambil harus setelah waktu sekarang.',
            'batas_ambil.date_format' => 'Format batas waktu ambil tidak valid.',
            'foto.max'                => 'Ukuran foto maksimal 2 MB.',
            'foto.image'              => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
        ];
    }

    private function tampilProduk(Product $p, ?Carbon $referensi = null): object
    {
        $now          = Product::currentTime($referensi);
        $batasAsli    = $p->normalizedPickupDeadline($now);
        $batasEfektif = $p->effectivePickupDeadline($now) ?? $batasAsli;

        $sisaDetik = $batasEfektif
            ? max(0, $batasEfektif->timestamp - $now->timestamp)
            : 0;
        $menit = intdiv($sisaDetik, 60);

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
            'batas_ambil'   => $batasAsli ?? $now->copy(),
            'batas_efektif' => $batasEfektif,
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
     | ====================================================================*/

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

        $now = Product::currentTime();
        $tz  = $now->getTimezone();

        $orders = Order::with('user')
            ->orderByDesc('created_at')
            ->get();

        $rows = collect();
        $kodeTerpakai = [];

        foreach ($orders as $o) {
            $dibuat = $o->created_at
                ? Carbon::parse($o->created_at)->setTimezone($tz)
                : $now->copy();
            $statusOrder = (string) ($o->status ?? 'pending');
            $midtransTx = (string) ($o->midtrans_status ?? '');

            $bayar = match (true) {
                in_array($statusOrder, ['lunas', 'paid', 'settlement', 'selesai'], true) => 'settlement',
                in_array($midtransTx, ['settlement', 'capture'], true) => 'settlement',
                in_array($statusOrder, ['kedaluwarsa', 'expire', 'dibatalkan', 'cancel', 'deny'], true) => 'expire',
                default => 'pending',
            };

            $payloadToko = collect($o->tickets_payload ?? [])
                ->filter(fn ($pt) => (int) ($pt['toko_id'] ?? 0) === (int) $toko->id)
                ->values();

            $pembeliNama = $o->customer_name
                ?: ($o->user?->name ?? 'Pembeli');

            if ($payloadToko->isNotEmpty()) {
                foreach ($payloadToko as $idx => $pt) {
                    $items = collect($pt['items'] ?? []);
                    $ringkasanItem = $items->isNotEmpty()
                        ? $items->map(fn ($i) => ($i['nama'] ?? 'Paket').' ×'.($i['qty'] ?? 1))->implode(', ')
                        : 'Pesanan '.$o->order_id;

                    $batasTs = (int) ($pt['batas_ambil'] ?? $dibuat->copy()->addHours(2)->timestamp);
                    $batasAmbil = Carbon::createFromTimestamp($batasTs, $tz);

                    $statusPt = (string) ($pt['status'] ?? 'pending');
                    $statusAmbil = match (true) {
                        $statusPt === 'selesai' || $statusOrder === 'selesai' => 'selesai',
                        $statusPt === 'kedaluwarsa' || in_array($statusOrder, ['kedaluwarsa', 'dibatalkan'], true) || ($bayar === 'settlement' && $batasAmbil->lte($now)) => 'kedaluwarsa',
                        default => 'menunggu',
                    };

                    $diambilPada = ! empty($pt['diambil_pada'])
                        ? Carbon::parse($pt['diambil_pada'])->setTimezone($tz)
                        : ($statusAmbil === 'selesai' && ! empty($o->updated_at) ? Carbon::parse($o->updated_at)->setTimezone($tz) : null);

                    $kodeAsli = Str::upper(trim((string) ($pt['kode'] ?? ('BKS-'.$o->id.'-T'.$toko->id))));
                    $kodeUnik = $kodeAsli;
                    if (in_array($kodeUnik, $kodeTerpakai, true)) {
                        $kodeUnik = $kodeAsli.'-O'.$o->id.($idx > 0 ? '-'.($idx + 1) : '');
                    }
                    $kodeTerpakai[] = $kodeUnik;

                    $rows->push((object) [
                        'order_db_id'         => (int) $o->id,
                        'kode'                => $kodeUnik,
                        'kode_asli'           => $kodeAsli,
                        'order_id'            => (string) ($o->order_id ?? $o->id),
                        'pembeli'             => $pembeliNama,
                        'item'                => $ringkasanItem,
                        'qty'                 => (int) ($items->sum(fn ($i) => (int) ($i['qty'] ?? 1)) ?: 1),
                        'total'               => (int) ($pt['total'] ?? $o->total_amount ?? 0),
                        'bayar'               => $bayar,
                        'status_ambil'        => $statusAmbil,
                        'metode'              => (string) ($pt['metode'] ?? $o->payment_method ?? 'Midtrans'),
                        'dibuat'              => $dibuat,
                        'batas_ambil'         => $batasAmbil,
                        'diambil_pada'        => $diambilPada,
                        'jam_ambil'           => $diambilPada?->format('H:i') ?? ($pt['jam_ambil'] ?? null),
                        'tanggal_ambil_label' => $diambilPada?->translatedFormat('l, d M Y') ?? null,
                        'hari_ini'            => $dibuat->isSameDay($now),
                    ]);
                }

                continue;
            }

            if ((int) ($o->store_id ?? 0) === (int) $toko->id) {
                $batasAmbil = isset($o->pickup_deadline)
                    ? Carbon::parse($o->pickup_deadline)->setTimezone($tz)
                    : $dibuat->copy()->addHours(2);

                $statusAmbil = match (true) {
                    $statusOrder === 'selesai' => 'selesai',
                    in_array($statusOrder, ['kedaluwarsa', 'dibatalkan'], true) || ($bayar === 'settlement' && $batasAmbil->lte($now)) => 'kedaluwarsa',
                    default => 'menunggu',
                };

                $diambilPada = $statusAmbil === 'selesai' && ! empty($o->updated_at)
                    ? Carbon::parse($o->updated_at)->setTimezone($tz)
                    : null;

                $kodeAsli = Str::upper(trim((string) ($o->order_code ?? $o->order_id ?? ('BKS-'.$o->id))));
                $kodeUnik = $kodeAsli;
                if (in_array($kodeUnik, $kodeTerpakai, true)) {
                    $kodeUnik = $kodeAsli.'-O'.$o->id;
                }
                $kodeTerpakai[] = $kodeUnik;

                $rows->push((object) [
                    'order_db_id'         => (int) $o->id,
                    'kode'                => $kodeUnik,
                    'kode_asli'           => $kodeAsli,
                    'order_id'            => (string) ($o->order_id ?? $o->id),
                    'pembeli'             => $pembeliNama,
                    'item'                => 'Pesanan '.($o->order_id ?? ('#'.$o->id)),
                    'qty'                 => 1,
                    'total'               => (int) ($o->total_amount ?? 0),
                    'bayar'               => $bayar,
                    'status_ambil'        => $statusAmbil,
                    'metode'              => (string) ($o->payment_method ?? 'Midtrans'),
                    'dibuat'              => $dibuat,
                    'batas_ambil'         => $batasAmbil,
                    'diambil_pada'        => $diambilPada,
                    'jam_ambil'           => $diambilPada?->format('H:i'),
                    'tanggal_ambil_label' => $diambilPada?->translatedFormat('l, d M Y'),
                    'hari_ini'            => $dibuat->isSameDay($now),
                ]);
            }
        }

        return $rows->values();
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
                'status'  => $o->status_ambil === 'selesai' ? 'tersedia' : 'tertahan',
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
                    'approved', 'paid', 'completed', 'processed' => 'berhasil',
                    'rejected'                                   => 'ditolak',
                    default                                      => 'menunggu',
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
        if (! Schema::hasTable('store_reviews')) {
            return collect();
        }

        $tz = Product::currentTime()->getTimezone();
        $hasReply = Schema::hasColumn('store_reviews', 'reply');

        return StoreReview::with('user')
            ->where('store_id', $toko->id)
            ->latest('created_at')
            ->get()
            ->map(function (StoreReview $r) use ($tz, $hasReply) {
                $pembeli = $r->reviewer_name
                    ?: ($r->customer_name ?: ($r->user?->name ?? 'Pembeli'));

                $produk = $r->product_name;
                if (! $produk && is_array($r->purchased_items) && ! empty($r->purchased_items)) {
                    $produk = collect($r->purchased_items)
                        ->map(fn ($i) => is_array($i)
                            ? (($i['nama'] ?? $i['name'] ?? 'Paket').(isset($i['qty']) ? ' ×'.$i['qty'] : ''))
                            : (string) $i)
                        ->filter()
                        ->implode(', ');
                }

                return (object) [
                    'id'       => $r->id,
                    'pembeli'  => $pembeli,
                    'produk'   => $produk ?: ($r->order_code ? 'Pesanan '.$r->order_code : 'Paket Surplus'),
                    'rating'   => max(1, min(5, (int) $r->rating)),
                    'komentar' => (string) ($r->comment ?? ''),
                    'balasan'  => $hasReply ? $r->reply : null,
                    'tanggal'  => ($r->created_at ?? now())->copy()->setTimezone($tz),
                ];
            })
            ->values();
    }
}
