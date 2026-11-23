<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Halaman publik & customer BungkusIn.
 *
 * SUMBER DATA: tabel `products` dan `stores` (Eloquent) lewat Product::listed().
 * Keranjang, voucher, favorit, profil, dan tiket pick-up dikelola bersama session & DB.
 */
class CustomerController extends Controller
{
    private const VOUCHER = [
        'HEMAT50'   => ['label' => 'Diskon 50% untuk akun baru (maks. Rp15.000)', 'tipe' => 'persen', 'nilai' => 50, 'maks' => 15000, 'min' => 10000],
        'HEMAT10'   => ['label' => 'Diskon 10% (maks. Rp10.000)', 'tipe' => 'persen', 'nilai' => 10, 'maks' => 10000, 'min' => 20000],
        'BUNGKUS5K' => ['label' => 'Potongan Rp5.000', 'tipe' => 'tetap', 'nilai' => 5000, 'maks' => 5000, 'min' => 15000],
    ];

    private const METODE = [
        'qris'       => ['nama' => 'QRIS', 'info' => 'Semua e-wallet & mobile banking', 'ikon' => '📱'],
        'gopay'      => ['nama' => 'GoPay', 'info' => 'Bayar lewat aplikasi Gojek', 'ikon' => '🟢'],
        'dana'       => ['nama' => 'DANA', 'info' => 'Saldo DANA', 'ikon' => '🔵'],
        'va-bca'     => ['nama' => 'Virtual Account BCA', 'info' => 'Transfer via ATM / m-BCA', 'ikon' => '🏦'],
        'va-bri'     => ['nama' => 'Virtual Account BRI', 'info' => 'Transfer via BRImo', 'ikon' => '🏦'],
        'va-mandiri' => ['nama' => 'Virtual Account Mandiri', 'info' => 'Transfer via Livin\'', 'ikon' => '🏦'],
    ];

    private const KATEGORI_DESKRIPSI = [
        'roti-pastry'   => 'Roti segar, croissant, donat, dan aneka pastry.',
        'kafe-minuman'  => 'Kopi, teh, dan minuman kafe sisa harian.',
        'kue-cake'      => 'Potongan cake, brownies, dan kue manis.',
        'makanan-berat' => 'Nasi kotak, bento, dan lauk siap santap.',
        'paket-misteri' => 'Kejutan isi pilihan toko dengan harga paling hemat.',
    ];

    private const LATAR = [
        'roti-pastry'   => 'bg-linear-to-br from-amber-100 to-orange-200',
        'kafe-minuman'  => 'bg-linear-to-br from-stone-200 to-amber-100',
        'kue-cake'      => 'bg-linear-to-br from-rose-100 to-orange-100',
        'makanan-berat' => 'bg-linear-to-br from-orange-100 to-amber-200',
        'paket-misteri' => 'bg-linear-to-br from-emerald-100 to-emerald-200',
    ];

    public function __construct()
    {
        Carbon::setLocale('id');

        View::share('rp', fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'));
        View::share('angka', fn ($n) => number_format((float) $n, 0, ',', '.'));
    }

    /* ======================================================================
     |  HALAMAN
     | ====================================================================*/

    public function home(Request $request): ViewContract
    {
        [$lat, $lng, $radiusKm, $lokasiAktif, $lokasiLabel] = $this->ekstrakLokasi($request);
        $maksRadiusRekomendasi = min(5.0, $radiusKm);

        $unggulanQuery = Product::listed()->with('store');
        if ($lokasiAktif) {
            $unggulan = $unggulanQuery->get()
                ->map(function (Product $p) use ($lat, $lng) {
                    $jarak = $p->store?->distanceTo($lat, $lng);

                    return ['item' => $this->tampil($p, $jarak), 'jarak' => $jarak];
                })
                ->sort(function ($a, $b) {
                    if ($a['jarak'] === null && $b['jarak'] === null) {
                        return 0;
                    }
                    if ($a['jarak'] === null) {
                        return 1;
                    }
                    if ($b['jarak'] === null) {
                        return -1;
                    }

                    return $a['jarak'] <=> $b['jarak'];
                })
                ->take(8)
                ->pluck('item')
                ->values();
        } else {
            $unggulan = $unggulanQuery
                ->orderBy('pickup_deadline')
                ->orderByDesc('id')
                ->take(8)
                ->get()
                ->map(fn (Product $p) => $this->tampil($p));
        }

        $paketGratis = Product::listed()->with('store')
            ->where('discount_percentage', 100)
            ->orderBy('pickup_deadline')
            ->take(4)
            ->get()
            ->map(function (Product $p) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $p->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($p, $jarak);
            });

        $tokoBukaCollection = Store::approved()
            ->where('is_open', true)
            ->withCount(['products as paket_aktif_count' => fn ($q) => $q->listed()])
            ->get()
            ->map(function (Store $s) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $s->distanceTo($lat, $lng) : null;

                return (object) [
                    'id'         => $s->id,
                    'nama'       => $s->name,
                    'alamat'     => $s->address,
                    'foto'       => $s->photo_url,
                    'paket'      => (int) $s->paket_aktif_count,
                    'jarak_km'   => $jarak,
                    'jarak_teks' => $jarak !== null ? number_format($jarak, 1, ',', '.').' km' : null,
                ];
            });

        if ($lokasiAktif) {
            $tokoBuka = $tokoBukaCollection
                ->sort(function ($a, $b) {
                    if ($a->jarak_km === null && $b->jarak_km === null) {
                        return strcmp($a->nama, $b->nama);
                    }
                    if ($a->jarak_km === null) {
                        return 1;
                    }
                    if ($b->jarak_km === null) {
                        return -1;
                    }

                    return $a->jarak_km <=> $b->jarak_km ?: strcmp($a->nama, $b->nama);
                })
                ->take(4)
                ->values();
        } else {
            $tokoBuka = $tokoBukaCollection
                ->sortByDesc('paket')
                ->take(4)
                ->values();
        }

        $rekomendasiTerdekat = $lokasiAktif
            ? $unggulan->filter(fn ($item) => $item->jarak_km !== null && $item->jarak_km <= $maksRadiusRekomendasi)->take(4)->values()
            : collect();

        return view('home', [
            'kategori'            => $this->kategoriDenganJumlah(),
            'unggulan'            => $unggulan,
            'paketGratis'         => $paketGratis,
            'tokoBuka'            => $tokoBuka,
            'rekomendasiTerdekat' => $rekomendasiTerdekat,
            'lokasiAktif'         => $lokasiAktif,
            'lokasiLabel'         => $lokasiLabel,
            'lat'                 => $lat,
            'lng'                 => $lng,
            'radiusKm'            => $maksRadiusRekomendasi,
        ]);
    }

    public function tokoDetail(Request $request, Store $store): ViewContract
    {
        abort_unless($store->verification_status === 'approved', 404);

        [$lat, $lng, , $lokasiAktif, $lokasiLabel] = $this->ekstrakLokasi($request);
        $jarak = $lokasiAktif ? $store->distanceTo($lat, $lng) : null;

        $kategori = array_key_exists((string) $request->query('kategori'), Product::CATEGORIES)
            ? (string) $request->query('kategori')
            : '';

        $menus = Product::listed()
            ->with('store')
            ->where('store_id', $store->id)
            ->when($kategori !== '', fn ($q) => $q->where('category', $kategori))
            ->orderBy('pickup_deadline')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Product $p) => $this->tampil($p, $jarak));

        $ratingInfo = $this->hitungRatingToko($store->id);

        $deskripsiRaw = $store->description
            ?? ($store->deskripsi
            ?? ($store->store_description
            ?? ($store->about ?? '')));

        $deskripsiBersih = trim(strip_tags((string) $deskripsiRaw));
        $keterangan = $deskripsiBersih !== ''
            ? $deskripsiBersih
            : 'Mitra toko resmi BungkusIn yang menghadirkan paket makanan surplus layak konsumsi dengan harga hemat.';

        $telepon = $store->phone
            ?? ($store->whatsapp ?? ($store->user?->phone ?? null));

        $jamOperasionalRaw = trim((string) ($store->jam_operasional ?? ($store->operating_hours ?? '')));
        if ($jamOperasionalRaw !== '') {
            $jamBukaTeks = $jamOperasionalRaw;
        } else {
            $jamBuka = trim((string) ($store->jam_buka ?? ($store->open_time ?? ($store->buka_jam ?? ''))));
            $jamTutup = trim((string) ($store->jam_tutup ?? ($store->close_time ?? ($store->tutup_jam ?? ''))));

            $jamBukaNorm = $jamBuka !== '' ? Str::of($jamBuka)->substr(0, 5)->toString() : '';
            $jamTutupNorm = $jamTutup !== '' ? Str::of($jamTutup)->substr(0, 5)->toString() : '';

            if ($jamBukaNorm !== '' && $jamTutupNorm !== '') {
                $jamBukaTeks = "{$jamBukaNorm} – {$jamTutupNorm} WIB";
            } elseif ($jamBukaNorm !== '') {
                $jamBukaTeks = "Buka mulai {$jamBukaNorm} WIB";
            } else {
                $jamBukaTeks = '08:00 – 21:00 WIB';
            }
        }

        $alamatTeks = $store->address ?: 'Alamat belum dicantumkan';
        $storeLat = is_numeric($store->latitude ?? null) ? (float) $store->latitude : null;
        $storeLng = is_numeric($store->longitude ?? null) ? (float) $store->longitude : null;

        $rawGmapsUrl = trim((string) ($store->google_maps_url ?? ''));
        if ($rawGmapsUrl !== '' && preg_match('/^https?:\/\//i', $rawGmapsUrl)) {
            $googleMapsUrl = $rawGmapsUrl;
        } elseif ($storeLat !== null && $storeLng !== null) {
            $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query='.$storeLat.','.$storeLng;
        } else {
            $queryAlamat = trim(($store->name ?? '').' '.($store->address ?? ''));
            $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($queryAlamat !== '' ? $queryAlamat : 'Lokasi Toko');
        }

        $tokoDetail = (object) [
            'id'              => $store->id,
            'nama'            => $store->name,
            'alamat'          => $alamatTeks,
            'google_maps_url' => $googleMapsUrl,
            'latitude'        => $storeLat,
            'longitude'       => $storeLng,
            'telepon'         => $telepon,
            'jam_buka_teks'   => $jamBukaTeks,
            'deskripsi'       => $deskripsiBersih !== '' ? $deskripsiBersih : null,
            'keterangan'      => $keterangan,
            'foto'            => $store->photo_url,
            'buka'            => (bool) $store->is_open,
            'rating'          => $ratingInfo->rata,
            'jml_ulasan'      => $ratingInfo->jumlah,
            'total_menu'      => $menus->count(),
            'total_stok'      => (int) $menus->sum('stok_efektif'),
            'jarak_km'        => $jarak,
            'jarak_teks'      => $jarak !== null ? number_format($jarak, 1, ',', '.').' km' : null,
        ];

        $kategoriAktifToko = Product::listed()
            ->where('store_id', $store->id)
            ->select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('customer.toko-detail', [
            'toko'            => $tokoDetail,
            'menus'           => $menus,
            'kategoriDipilih' => $kategori,
            'kategoriMenu'    => collect(Product::CATEGORIES)->filter(fn ($nama, $slug) => ($kategoriAktifToko[$slug] ?? 0) > 0),
            'favorit'         => in_array($store->id, session('favorit', []), true),
            'lokasiLabel'     => $lokasiLabel,
        ]);
    }

    public function katalog(Request $request): ViewContract
    {
        [$lat, $lng, $radiusKm, $lokasiAktif, $lokasiLabel] = $this->ekstrakLokasi($request);

        $q        = trim((string) $request->query('q', ''));
        $kategori = array_key_exists((string) $request->query('kategori'), Product::CATEGORIES) ? (string) $request->query('kategori') : '';
        $tokoId   = max(0, (int) $request->query('toko', 0));
        $diskon   = in_array((int) $request->query('diskon'), [50, 60, 70, 100], true) ? (int) $request->query('diskon') : 0;
        $waktu    = in_array($request->query('waktu'), ['sore', 'malam'], true) ? (string) $request->query('waktu') : '';
        $urut     = in_array($request->query('urut'), ['terbaru', 'termurah', 'diskon', 'berakhir', 'terdekat'], true)
            ? (string) $request->query('urut')
            : ($lokasiAktif ? 'terdekat' : 'terbaru');
        $like     = '%'.addcslashes($q, '%_\\').'%';

        $query = Product::listed()->with('store')
            ->when($q !== '', fn ($w) => $w->where(function ($w) use ($like) {
                $w->where('name', 'like', $like)
                  ->orWhereHas('store', fn ($s) => $s->where('name', 'like', $like));
            }))
            ->when($kategori !== '', fn ($w) => $w->where('category', $kategori))
            ->when($tokoId > 0, fn ($w) => $w->where('store_id', $tokoId))
            ->when($diskon > 0, fn ($w) => $w->where('discount_percentage', '>=', $diskon))
            ->when($waktu === 'sore', fn ($w) => $w->whereTime('pickup_deadline', '<', '18:00:00'))
            ->when($waktu === 'malam', fn ($w) => $w->whereTime('pickup_deadline', '>=', '18:00:00'));

        if ($urut === 'terdekat' && $lokasiAktif) {
            $semuaCocok = $query->get()->map(function (Product $p) use ($lat, $lng) {
                $jarak = $p->store?->distanceTo($lat, $lng);

                return ['item' => $this->tampil($p, $jarak), 'jarak' => $jarak];
            });

            $dalamRadius = $semuaCocok->filter(fn ($row) => $row['jarak'] !== null && $row['jarak'] <= $radiusKm);
            $terurut = ($dalamRadius->isNotEmpty() ? $dalamRadius : $semuaCocok)
                ->sort(function ($a, $b) {
                    if ($a['jarak'] === null && $b['jarak'] === null) {
                        return 0;
                    }
                    if ($a['jarak'] === null) {
                        return 1;
                    }
                    if ($b['jarak'] === null) {
                        return -1;
                    }

                    return $a['jarak'] <=> $b['jarak'];
                })
                ->pluck('item')
                ->values();

            $perPage = 12;
            $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
            $produk = new \Illuminate\Pagination\LengthAwarePaginator(
                $terurut->slice(($currentPage - 1) * $perPage, $perPage)->values(),
                $terurut->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            match ($urut) {
                'termurah' => $query->orderBy('surplus_price'),
                'diskon'   => $query->orderByDesc('discount_percentage'),
                'berakhir' => $query->orderBy('pickup_deadline'),
                default    => $query->latest()->orderByDesc('id'),
            };

            $produk = $query->paginate(12)->withQueryString()->through(function (Product $p) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $p->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($p, $jarak);
            });
        }

        $toko = $tokoId > 0 ? Store::approved()->find($tokoId) : null;

        return view('customer.katalog', [
            'produk'      => $produk,
            'kategori'    => $this->kategoriDenganJumlah(),
            'toko'        => $toko ? (object) ['id' => $toko->id, 'nama' => $toko->name, 'foto' => $toko->photo_url, 'alamat' => $toko->address] : null,
            'filter'      => [
                'q'        => $q,
                'kategori' => $kategori,
                'toko'     => $toko ? (string) $toko->id : '',
                'diskon'   => $diskon ?: '',
                'waktu'    => $waktu,
                'urut'     => $urut === 'terbaru' ? '' : $urut,
                'lat'      => $lokasiAktif ? number_format((float) $lat, 7, '.', '') : '',
                'lng'      => $lokasiAktif ? number_format((float) $lng, 7, '.', '') : '',
                'radius'   => $lokasiAktif ? (string) $radiusKm : '',
            ],
            'urut'        => $urut,
            'diskon'      => $diskon,
            'waktu'       => $waktu,
            'q'           => $q,
            'lokasiAktif' => $lokasiAktif,
            'lokasiLabel' => $lokasiLabel,
            'lat'         => $lat,
            'lng'         => $lng,
            'radiusKm'    => $radiusKm,
        ]);
    }

    public function kategori(): ViewContract
    {
        return view('customer.kategori', ['kategori' => $this->kategoriDenganJumlah()]);
    }

    public function produk(Request $request, string $slug): ViewContract
    {
        [$lat, $lng, , $lokasiAktif, $lokasiLabel] = $this->ekstrakLokasi($request);

        $model = Product::with('store')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('store', fn ($s) => $s->where('verification_status', 'approved'))
            ->firstOrFail();

        $jarakUtama = $lokasiAktif ? $model->store?->distanceTo($lat, $lng) : null;
        $p              = $this->tampil($model, $jarakUtama);
        $dalamKeranjang = (int) (session('keranjang', [])[$p->id] ?? 0);

        $lainnya = Product::listed()->with('store')
            ->where('category', $model->category)->where('id', '!=', $model->id)
            ->latest()->take(4)->get()
            ->map(function (Product $l) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $l->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($l, $jarak);
            });

        return view('customer.produk-detail', [
            'p'              => $p,
            'maksQty'        => max(0, min(10, $p->stok_efektif - $dalamKeranjang)),
            'dalamKeranjang' => $dalamKeranjang,
            'lainnya'        => $lainnya,
            'favorit'        => in_array($p->toko_id, session('favorit', []), true),
            'lokasiLabel'    => $lokasiLabel,
        ]);
    }

    public function keranjang(): ViewContract
    {
        $items = $this->itemsKeranjang();

        return view('customer.keranjang', [
            'items'   => $items,
            'ringkas' => $this->ringkasan($items),
            'metode'  => self::METODE,
            'voucher' => self::VOUCHER,
        ]);
    }

    public function tiket(Request $request): ViewContract
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';
        $rawTiket = collect(session('tiket', []));

        $semua = $rawTiket->map(function ($t) {
            $t = (object) $t;
            $t->dibuat      = Carbon::createFromTimestamp((int) ($t->dibuat ?? now()->timestamp));
            $t->batas_ambil = Carbon::createFromTimestamp((int) ($t->batas_ambil ?? now()->addHours(2)->timestamp));
            $t->status      = $t->batas_ambil->isPast() ? 'kedaluwarsa' : ($t->status ?? 'aktif');
            $t->items       = $this->perkayaItemsTiket($t->items ?? [], (int) ($t->toko_id ?? 0));

            return $t;
        });

        $riwayat = $semua->whereIn('status', ['selesai', 'kedaluwarsa'])
            ->sortByDesc(fn ($t) => $t->dibuat->timestamp)->values();

        return view('customer.tiket', [
            'tab'     => $tab,
            'aktif'   => $semua->where('status', 'aktif')->sortBy(fn ($t) => $t->batas_ambil->timestamp)->values(),
            'riwayat' => $riwayat,
        ]);
    }

    public function profil(Request $request): ViewContract
    {
        $user = $request->user();
        $sessionProfil = session('profil_pelanggan', []);

        $nama = $sessionProfil['nama'] ?? ($user->name ?? 'Putri');
        $email = $sessionProfil['email'] ?? ($user->email ?? '');
        $telepon = $sessionProfil['telepon']
            ?? ($user->phone ?? ($user->whatsapp ?? ($user->no_hp ?? '')));
        $alamat = $sessionProfil['alamat']
            ?? ($user->address ?? ($user->alamat ?? ''));

        $fotoRaw = $sessionProfil['foto']
            ?? ($user->avatar_url ?? ($user->foto_profil ?? ($user->photo_url ?? ($user->avatar ?? null))));
        $foto = $this->normalisasiUrlFoto($fotoRaw);

        $semuaTiket = collect(session('tiket', []))->map(function ($t) {
            $t = (object) $t;
            $t->dibuat      = Carbon::createFromTimestamp((int) ($t->dibuat ?? now()->timestamp));
            $t->batas_ambil = Carbon::createFromTimestamp((int) ($t->batas_ambil ?? now()->addHours(2)->timestamp));
            $t->status      = $t->batas_ambil->isPast() ? 'kedaluwarsa' : ($t->status ?? 'aktif');
            $t->total       = (int) ($t->total ?? 0);
            $t->items       = $this->perkayaItemsTiket($t->items ?? [], (int) ($t->toko_id ?? 0));

            return $t;
        })->sortByDesc(fn ($t) => $t->dibuat->timestamp)->values();

        $profilData = (object) [
            'nama'    => $nama,
            'email'   => $email,
            'telepon' => $telepon,
            'alamat'  => $alamat,
            'foto'    => $foto,
            'inisial' => Str::upper(Str::substr(trim((string) $nama), 0, 1) ?: 'P'),
        ];

        $statistik = (object) [
            'total_transaksi' => $semuaTiket->count(),
            'total_belanja'   => (int) $semuaTiket->sum('total'),
            'tiket_aktif'     => (int) $semuaTiket->where('status', 'aktif')->count(),
        ];

        return view('customer.profil', [
            'profil'    => $profilData,
            'riwayat'   => $semuaTiket,
            'statistik' => $statistik,
        ]);
    }

    public function profilUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama'        => ['required', 'string', 'min:2', 'max:100'],
            'email'       => ['nullable', 'email:rfc', 'max:120'],
            'telepon'     => ['nullable', 'string', 'max:30'],
            'alamat'      => ['nullable', 'string', 'max:255'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto'  => ['nullable', 'boolean'],
        ], [
            'nama.required'     => 'Nama lengkap wajib diisi.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max'   => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = $request->user();
        $sessionProfil = session('profil_pelanggan', []);

        $fotoPath = $sessionProfil['foto']
            ?? ($user->avatar_url ?? ($user->foto_profil ?? ($user->photo_url ?? ($user->avatar ?? null))));

        if ($request->boolean('hapus_foto')) {
            $fotoPath = null;
        }

        if ($request->hasFile('foto_profil')) {
            $stored = $request->file('foto_profil')->store('avatars', 'public');
            $fotoPath = Storage::url($stored);
        }

        $namaBersih = trim($data['nama']);
        $emailBersih = trim((string) ($data['email'] ?? ''));
        $teleponBersih = trim((string) ($data['telepon'] ?? ''));
        $alamatBersih = trim((string) ($data['alamat'] ?? ''));

        session([
            'profil_pelanggan' => [
                'nama'    => $namaBersih,
                'email'   => $emailBersih,
                'telepon' => $teleponBersih,
                'alamat'  => $alamatBersih,
                'foto'    => $fotoPath,
            ],
        ]);

        if ($user) {
            $updateDb = [];
            if (Schema::hasColumn('users', 'name')) {
                $updateDb['name'] = $namaBersih;
            }
            if ($emailBersih !== '' && Schema::hasColumn('users', 'email')) {
                $updateDb['email'] = $emailBersih;
            }
            foreach (['phone', 'whatsapp', 'no_hp'] as $kolomTelp) {
                if (Schema::hasColumn('users', $kolomTelp)) {
                    $updateDb[$kolomTelp] = $teleponBersih;
                    break;
                }
            }
            foreach (['address', 'alamat'] as $kolomAlamat) {
                if (Schema::hasColumn('users', $kolomAlamat)) {
                    $updateDb[$kolomAlamat] = $alamatBersih;
                    break;
                }
            }
            foreach (['avatar_url', 'foto_profil', 'photo_url', 'avatar'] as $kolomFoto) {
                if (Schema::hasColumn('users', $kolomFoto)) {
                    $updateDb[$kolomFoto] = $fotoPath;
                    break;
                }
            }

            if (! empty($updateDb)) {
                $user->forceFill($updateDb)->save();
            }
        }

        return redirect()->route('profil.index')->with('success', 'Profil pelanggan berhasil diperbarui.');
    }

    public function favorit(Request $request): ViewContract
    {
        [$lat, $lng, , $lokasiAktif, $lokasiLabel] = $this->ekstrakLokasi($request);

        $ids   = session('favorit', []);
        $paket = Product::listed()->select('store_id', DB::raw('count(*) as total'))->groupBy('store_id')->pluck('total', 'store_id');

        $semua = Store::approved()->orderBy('name')->get()->map(function (Store $s) use ($paket, $lat, $lng, $lokasiAktif) {
            $jarak = $lokasiAktif ? $s->distanceTo($lat, $lng) : null;

            return (object) [
                'id'         => $s->id,
                'nama'       => $s->name,
                'alamat'     => $s->address,
                'foto'       => $s->photo_url,
                'buka'       => $s->is_open,
                'ikon'       => '🏪',
                'paket'      => (int) ($paket[$s->id] ?? 0),
                'jarak_km'   => $jarak,
                'jarak_teks' => $jarak !== null ? number_format($jarak, 1, ',', '.').' km' : null,
            ];
        });

        return view('customer.favorit', [
            'favorit'     => $semua->whereIn('id', $ids)->values(),
            'rekomendasi' => $semua->whereNotIn('id', $ids)->values(),
            'ids'         => $ids,
            'lokasiLabel' => $lokasiLabel,
        ]);
    }

    public function bantuan(): ViewContract
    {
        return view('customer.bantuan');
    }

    /* ======================================================================
     |  AKSI (POST)
     | ====================================================================*/

    public function simpanLokasiOtomatis(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat'   => ['required', 'numeric', 'between:-90,90'],
            'lng'   => ['required', 'numeric', 'between:-180,180'],
            'label' => ['nullable', 'string', 'max:160'],
        ]);

        $lat = round((float) $data['lat'], 7);
        $lng = round((float) $data['lng'], 7);
        $label = trim((string) ($data['label'] ?? ''));

        $existing = session('lokasi_customer', []);
        $finalLabel = $label !== ''
            ? $label
            : ($existing['label'] ?? null);

        session([
            'lokasi_customer' => [
                'lat'   => $lat,
                'lng'   => $lng,
                'label' => $finalLabel,
            ],
        ]);

        return response()->json([
            'ok'    => true,
            'lat'   => $lat,
            'lng'   => $lng,
            'label' => $finalLabel,
        ]);
    }

    public function keranjangTambah(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_id' => ['required', 'integer'],
            'jumlah'    => ['nullable', 'integer', 'between:1,10'],
        ]);

        $jumlah = (int) ($data['jumlah'] ?? 1);
        $p      = Product::listed()->find((int) $data['produk_id']);

        if (! $p) {
            return back()->with('error', 'Paket ini sudah tidak tersedia (habis, toko tutup, atau batas ambil terlewat).');
        }

        $cart = session('keranjang', []);
        $baru = ($cart[$p->id] ?? 0) + $jumlah;

        if ($baru > $p->stock) {
            return back()->with('error', "Stok {$p->name} tinggal {$p->stock} porsi.");
        }

        $cart[$p->id] = $baru;
        session(['keranjang' => $cart]);

        if ($request->boolean('langsung')) {
            return redirect()->route('keranjang.index')->with('success', "{$p->name} siap dibungkus. Pilih metode pembayaran di bawah.");
        }

        return back()->with('success', "{$p->name} ditambahkan ke keranjang.");
    }

    public function keranjangHapus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_id' => ['required', 'integer'],
            'mode'      => ['nullable', Rule::in(['satu', 'semua'])],
        ]);

        $cart = session('keranjang', []);
        $id   = (int) $data['produk_id'];

        if (isset($cart[$id])) {
            if (($data['mode'] ?? 'semua') === 'satu' && $cart[$id] > 1) {
                $cart[$id]--;
            } else {
                unset($cart[$id]);
            }
            session(['keranjang' => $cart]);
        }

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function keranjangHapusTerpilih(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_ids'   => ['required', 'array', 'min:1'],
            'produk_ids.*' => ['integer'],
        ], [
            'produk_ids.required' => 'Centang terlebih dahulu produk yang ingin dihapus.',
            'produk_ids.min'      => 'Centang terlebih dahulu produk yang ingin dihapus.',
        ]);

        $cart = session('keranjang', []);
        $ids  = array_map('intval', $data['produk_ids']);

        foreach ($ids as $id) {
            unset($cart[$id]);
        }

        session(['keranjang' => $cart]);

        return back()->with('success', 'Produk terpilih berhasil dihapus dari keranjang.');
    }

    public function voucherPakai(Request $request): RedirectResponse
    {
        $kode = Str::upper(trim((string) $request->input('kode')));
        $request->merge(['kode' => $kode]);
        $request->validate(['kode' => ['required', 'string', 'max:20']], ['kode.required' => 'Masukkan kode voucher terlebih dahulu.']);

        if (! isset(self::VOUCHER[$kode])) {
            return back()->with('error', "Kode voucher \"{$kode}\" tidak ditemukan atau sudah tidak berlaku.");
        }

        $subtotal = $this->ringkasan($this->itemsKeranjang())->subtotal;
        $min      = self::VOUCHER[$kode]['min'];

        if ($subtotal < $min) {
            return back()->with('error', "Voucher {$kode} berlaku untuk belanja minimal Rp ".number_format($min, 0, ',', '.').'.');
        }

        session(['voucher' => $kode]);

        return back()->with('success', "Voucher {$kode} berhasil dipakai: ".self::VOUCHER[$kode]['label'].'.');
    }

    public function voucherHapus(): RedirectResponse
    {
        session()->forget('voucher');

        return back()->with('success', 'Voucher dilepas dari keranjang.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metode'       => ['required', Rule::in(array_keys(self::METODE))],
            'produk_ids'   => ['nullable', 'array'],
            'produk_ids.*' => ['integer'],
        ], [
            'metode.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        $semuaItems = $this->itemsKeranjang();

        if ($semuaItems->isEmpty()) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang masih kosong.');
        }

        $idsDipilih = collect($data['produk_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $items = $idsDipilih->isNotEmpty()
            ? $semuaItems->filter(fn ($i) => $idsDipilih->contains((int) ($i->produk->id ?? 0)))->values()
            : $semuaItems->values();

        if ($items->isEmpty()) {
            return redirect()->route('keranjang.index')
                ->with('error', 'Centang makanan terlebih dahulu sebelum melakukan pembayaran.');
        }

        if ($items->contains(fn ($i) => ! ($i->tersedia ?? true))) {
            return redirect()->route('keranjang.index')
                ->with('error', 'Ada produk di keranjang yang sudah tidak tersedia. Hapus terlebih dahulu sebelum melanjutkan pembayaran.');
        }

        $ringkas = $this->ringkasan($items);
        $metode  = self::METODE[$data['metode']]['nama'];
        $orderId = 'MT-'.now()->format('ymd').'-'.Str::upper(Str::random(5));

        try {
            $tiketBaru = DB::transaction(function () use ($items, $ringkas, $metode, $orderId) {
                $terkunci = Product::listed()->with('store')
                    ->whereIn('id', $items->pluck('produk.id')->all())
                    ->lockForUpdate()->get()->keyBy('id');

                foreach ($items as $i) {
                    $p = $terkunci->get($i->produk->id);

                    if (! $p || $i->qty > $p->stock) {
                        throw new DomainException("{$i->produk->nama} sudah tidak tersedia dalam jumlah yang Anda pilih. Mohon periksa keranjang.");
                    }
                }

                // Kelompokkan item per toko -> 1 toko = 1 tiket + 1 QR berbeda
                $grup         = $items->groupBy(fn ($i) => (int) $i->produk->toko_id);
                $sisaPotongan = $ringkas->potongan;
                $terakhir     = $grup->keys()->last();
                $tiket        = [];
                $baseNo       = (int) session('tiket_counter', 8841);

                foreach ($grup as $tokoId => $barisToko) {
                    $subtotalToko = (int) $barisToko->sum('subtotal');

                    $potonganToko = $tokoId === $terakhir
                        ? $sisaPotongan
                        : (int) floor($ringkas->potongan * $subtotalToko / max($ringkas->subtotal, 1));
                    $sisaPotongan -= $potonganToko;

                    $produkPertama = $terkunci->get($barisToko->first()->produk->id);
                    $storeModel    = $produkPertama?->store;
                    $tokoNama      = $storeModel?->name ?? ($barisToko->first()->produk->toko->nama ?? 'Mitra Toko');
                    $tokoAlamat    = $storeModel?->address ?: ($barisToko->first()->produk->toko->alamat ?: 'Alamat toko belum dicantumkan');

                    $no = $baseNo++;
                    $kodeTiket = 'BKS-'.$no.'-T'.$tokoId;

                    $deadlineTerawal = $barisToko
                        ->map(function ($i) use ($terkunci) {
                            $m = $terkunci->get($i->produk->id);

                            return $m?->pickup_deadline instanceof Carbon ? $m->pickup_deadline : null;
                        })
                        ->filter()
                        ->sortBy(fn (Carbon $d) => $d->timestamp)
                        ->first();

                    $tutupTokoCarbon = $storeModel instanceof Store
                        ? $this->jamTutupTokoCarbon($storeModel, now())
                        : null;

                    $kandidatBatas = collect([
                        ($deadlineTerawal && $deadlineTerawal->gt(now())) ? $deadlineTerawal : null,
                        $tutupTokoCarbon,
                    ])->filter()->sortBy(fn (Carbon $d) => $d->timestamp)->first();

                    $batasAmbilCarbon = $kandidatBatas ?? now()->addHours(2);

                    $tiketItems = $barisToko->map(function ($i) use ($terkunci) {
                        $model = $terkunci->get($i->produk->id);
                        $fotoAsli = $this->normalisasiUrlFoto(
                            $i->produk->foto ?? ($model ? $this->ekstrakFotoProduk($model) : null)
                        );

                        return [
                            'produk_id' => (int) $i->produk->id,
                            'slug'      => $i->produk->slug ?? $model?->slug,
                            'nama'      => $i->produk->nama,
                            'qty'       => $i->qty,
                            'ikon'      => $i->produk->ikon,
                            'foto'      => $fotoAsli,
                        ];
                    })->all();

                    $tiket[] = [
                        'kode'        => $kodeTiket,
                        'qr_payload'  => json_encode([
                            'kode'     => $kodeTiket,
                            'order_id' => $orderId,
                            'toko_id'  => (int) $tokoId,
                            'toko'     => $tokoNama,
                        ]),
                        'order_id'    => $orderId,
                        'toko_id'     => (int) $tokoId,
                        'toko'        => $tokoNama,
                        'alamat'      => $tokoAlamat,
                        'items'       => $tiketItems,
                        'total'       => max(0, $subtotalToko - $potonganToko),
                        'metode'      => $metode,
                        'status'      => 'aktif',
                        'dibuat'      => now()->timestamp,
                        'batas_ambil' => $batasAmbilCarbon->timestamp,
                    ];
                }

                session(['tiket_counter' => $baseNo]);

                foreach ($items as $i) {
                    $terkunci[$i->produk->id]->decrement('stock', $i->qty);
                }

                return $tiket;
            });
        } catch (DomainException $e) {
            return redirect()->route('keranjang.index')->with('error', $e->getMessage());
        }

        $cartSisa = session('keranjang', []);
        foreach ($items as $i) {
            unset($cartSisa[(int) $i->produk->id]);
        }

        session([
            'tiket'     => array_merge(session('tiket', []), $tiketBaru),
            'keranjang' => $cartSisa,
        ]);

        if (empty($cartSisa)) {
            session()->forget('voucher');
        }

        return redirect()->route('tiket.index')
            ->with('success', "Pembayaran {$metode} berhasil (simulasi Midtrans). ".count($tiketBaru).' tiket QR per toko sudah dibuat — tunjukkan kodenya ke kasir toko.');
    }

    public function favoritToggle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'toko' => ['required', 'integer', Rule::exists('stores', 'id')->where('verification_status', 'approved')],
        ]);

        $id   = (int) $data['toko'];
        $fav  = session('favorit', []);
        $toko = Store::findOrFail($id);

        if (in_array($id, $fav, true)) {
            $fav   = array_values(array_diff($fav, [$id]));
            $pesan = "{$toko->name} dihapus dari Toko Favorit.";
        } else {
            $fav[] = $id;
            $pesan = "{$toko->name} ditambahkan ke Toko Favorit.";
        }

        session(['favorit' => $fav]);

        return back()->with('success', $pesan);
    }

    public function newsletter(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:120']], [
            'email.required' => 'Masukkan alamat email untuk berlangganan newsletter.',
            'email.email'    => 'Format email belum benar.',
        ]);

        session(['newsletter_email' => $data['email']]);

        return back()->with('success', "Terima kasih! {$data['email']} berhasil berlangganan newsletter BungkusIn.");
    }

    /* ======================================================================
     |  PEMBANTU
     | ====================================================================*/

    private function perkayaItemsTiket(iterable $rawItems, int $tokoIdTiket = 0): array
    {
        static $byId = null;
        static $bySlug = null;
        static $byNamaToko = null;
        static $byNama = null;

        if ($byId === null) {
            $produkLookup = Product::with('store')->get();
            $byId = $produkLookup->keyBy('id');
            $bySlug = $produkLookup->whereNotNull('slug')->keyBy('slug');
            $byNamaToko = $produkLookup->groupBy(fn (Product $p) => Str::lower(trim($p->name)).'|'.(int) $p->store_id);
            $byNama = $produkLookup->groupBy(fn (Product $p) => Str::lower(trim($p->name)));
        }

        return collect($rawItems)->map(function ($it) use ($tokoIdTiket, $byId, $bySlug, $byNamaToko, $byNama) {
            $arr = is_array($it) ? $it : (array) $it;
            $namaItem = (string) ($arr['nama'] ?? 'Item');
            $kunciNama = Str::lower(trim($namaItem));

            $model = null;
            if (! empty($arr['produk_id']) && $byId->has((int) $arr['produk_id'])) {
                $model = $byId->get((int) $arr['produk_id']);
            } elseif (! empty($arr['slug']) && $bySlug->has((string) $arr['slug'])) {
                $model = $bySlug->get((string) $arr['slug']);
            } elseif ($tokoIdTiket > 0 && $byNamaToko->has($kunciNama.'|'.$tokoIdTiket)) {
                $model = $byNamaToko->get($kunciNama.'|'.$tokoIdTiket)->first();
            } elseif ($byNama->has($kunciNama)) {
                $model = $byNama->get($kunciNama)->first();
            }

            $fotoKandidat = $arr['foto'] ?? ($model ? $this->ekstrakFotoProduk($model) : null);
            $arr['foto'] = $this->normalisasiUrlFoto($fotoKandidat);
            $arr['ikon'] = $arr['ikon'] ?? ($model?->category_icon ?? '🍽️');

            return $arr;
        })->all();
    }

    private function ekstrakFotoProduk(Product $p): ?string
    {
        $kandidat = [
            $p->photo_url ?? null,
            $p->image_url ?? null,
            $p->foto ?? null,
            $p->photo ?? null,
            $p->image ?? null,
            $p->gambar ?? null,
            $p->thumbnail ?? null,
        ];

        foreach ($kandidat as $nilai) {
            if (is_array($nilai)) {
                $nilai = $nilai[0] ?? null;
            }
            if (is_string($nilai) && trim($nilai) !== '') {
                return trim($nilai);
            }
        }

        $kategori = trim((string) ($p->category ?? ''));
        if ($kategori !== '' && array_key_exists($kategori, self::KATEGORI_DESKRIPSI)) {
            $pathKategori = 'images/kategori/'.$kategori.'.jpg';
            if (is_file(public_path($pathKategori))) {
                return $pathKategori;
            }
        }

        return null;
    }

    private function normalisasiUrlFoto(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $clean = trim($path);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^(https?:\/\/|data:image\/|\/)/i', $clean)) {
            return $clean;
        }

        $stripped = ltrim($clean, '/');
        if (Str::startsWith($stripped, 'storage/')) {
            return asset($stripped);
        }

        if (Storage::disk('public')->exists($stripped)) {
            return asset('storage/'.$stripped);
        }

        return asset($stripped);
    }

    private function jamTutupTokoCarbon(Store $store, ?Carbon $referensi = null): ?Carbon
    {
        $acuan = ($referensi ?? now())->copy();
        $rawTutup = trim((string) ($store->jam_tutup ?? ($store->close_time ?? ($store->tutup_jam ?? ''))));

        if ($rawTutup === '' && ! empty($store->jam_operasional ?? ($store->operating_hours ?? ''))) {
            $op = (string) ($store->jam_operasional ?? $store->operating_hours);
            if (preg_match('/(\d{1,2}[:.]\d{2})\s*(?:-|–|s\/d|to)\s*(\d{1,2}[:.]\d{2})/i', $op, $m)) {
                $rawTutup = $m[2];
            }
        }

        $rawTutup = str_replace('.', ':', $rawTutup);
        if (! preg_match('/^(\d{1,2}):(\d{2})/', $rawTutup, $m)) {
            return null;
        }

        $jam = max(0, min(23, (int) $m[1]));
        $menit = max(0, min(59, (int) $m[2]));

        $tutupCarbon = $acuan->copy()->setTime($jam, $menit, 0);

        if ($tutupCarbon->lte($acuan)) {
            $tutupCarbon->addDay();
        }

        return $tutupCarbon;
    }

    private function ekstrakLokasi(Request $request): array
    {
        $sessionLokasi = session('lokasi_customer', []);

        $rawLat = $request->query('lat', $sessionLokasi['lat'] ?? null);
        $rawLng = $request->query('lng', $sessionLokasi['lng'] ?? null);

        $lat = is_numeric($rawLat) && (float) $rawLat >= -90 && (float) $rawLat <= 90
            ? (float) $rawLat
            : null;
        $lng = is_numeric($rawLng) && (float) $rawLng >= -180 && (float) $rawLng <= 180
            ? (float) $rawLng
            : null;

        $radiusKm = max(1.0, min(5.0, (float) $request->query('radius', 5)));
        $lokasiAktif = $lat !== null && $lng !== null;
        $lokasiLabel = $lokasiAktif ? ($sessionLokasi['label'] ?? null) : null;

        if ($lokasiAktif && $request->has(['lat', 'lng'])) {
            session([
                'lokasi_customer' => [
                    'lat'   => round($lat, 7),
                    'lng'   => round($lng, 7),
                    'label' => $sessionLokasi['label'] ?? null,
                ],
            ]);
        }

        return [$lat, $lng, $radiusKm, $lokasiAktif, $lokasiLabel];
    }

    private function hitungRatingToko(int $storeId): object
    {
        foreach (['reviews', 'store_reviews', 'ratings'] as $tabel) {
            if (Schema::hasTable($tabel)) {
                $kolomStore  = Schema::hasColumn($tabel, 'store_id') ? 'store_id' : null;
                $kolomRating = Schema::hasColumn($tabel, 'rating')
                    ? 'rating'
                    : (Schema::hasColumn($tabel, 'stars') ? 'stars' : null);

                if ($kolomStore && $kolomRating) {
                    $row = DB::table($tabel)
                        ->where($kolomStore, $storeId)
                        ->selectRaw("COUNT(*) as jml, AVG($kolomRating) as rata")
                        ->first();

                    $jml = (int) ($row->jml ?? 0);

                    return (object) [
                        'rata'   => $jml > 0 ? round((float) $row->rata, 1) : null,
                        'jumlah' => $jml,
                    ];
                }
            }
        }

        return (object) ['rata' => null, 'jumlah' => 0];
    }

    private function tampil(Product $p, ?float $jarakKm = null): object
    {
        $toko  = $p->store;
        $menit = $p->pickup_deadline
            ? max(0, intdiv($p->pickup_deadline->timestamp - now()->timestamp, 60))
            : 0;

        return (object) [
            'id'            => $p->id,
            'slug'          => $p->slug,
            'nama'          => $p->name,
            'deskripsi'     => $p->description ?: ($toko ? "Paket makanan surplus dari {$toko->name}." : 'Paket makanan surplus.'),
            'toko_id'       => $toko?->id ?? $p->store_id,
            'toko'          => (object) [
                'id'     => $toko?->id ?? $p->store_id,
                'nama'   => $toko?->name ?? 'Mitra Toko',
                'alamat' => $toko?->address ?? '',
                'foto'   => $toko?->photo_url,
                'buka'   => (bool) (($toko?->is_open ?? false) && ($toko?->verification_status === 'approved')),
                'ikon'   => '🏪',
            ],
            'kategori_slug' => $p->category,
            'kategori'      => (object) ['slug' => $p->category, 'nama' => $p->category_name],
            'latar'         => self::LATAR[$p->category] ?? self::LATAR['roti-pastry'],
            'foto'          => $this->normalisasiUrlFoto($this->ekstrakFotoProduk($p)),
            'ikon'          => $p->category_icon,
            'harga_normal'  => $p->original_price,
            'persen'        => $p->discount_percentage,
            'harga_diskon'  => $p->surplus_price,
            'hemat'         => $p->original_price - $p->surplus_price,
            'stok'          => $p->stock,
            'stok_efektif'  => $menit > 0 ? $p->stock : 0,
            'batas_ambil'   => $p->pickup_deadline,
            'menit'         => $menit,
            'sisa_badge'    => $menit >= 60 ? 'Sisa '.intdiv($menit, 60).' Jam' : "Sisa {$menit} Mnt",
            'jarak_km'      => $jarakKm,
            'jarak_teks'    => $jarakKm !== null ? number_format($jarakKm, 1, ',', '.').' km' : null,
        ];
    }

    private function kategoriDenganJumlah(): Collection
    {
        $jumlah = Product::listed()->select('category', DB::raw('count(*) as total'))->groupBy('category')->pluck('total', 'category');

        return collect(Product::CATEGORIES)->map(fn ($nama, $slug) => (object) [
            'slug'      => $slug,
            'nama'      => $nama,
            'deskripsi' => self::KATEGORI_DESKRIPSI[$slug] ?? '',
            'jumlah'    => (int) ($jumlah[$slug] ?? 0),
        ])->values();
    }

    private function itemsKeranjang(): Collection
    {
        $cart = session('keranjang', []);

        if (empty($cart)) {
            return collect();
        }

        $ids = array_values(array_unique(array_map('intval', array_keys($cart))));
        $produk = Product::with('store')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($cart)->map(function ($qty, $id) use ($produk) {
            $idInt = (int) $id;
            $qtyInt = max(1, (int) $qty);
            $model = $produk->get($idInt);

            if (! $model) {
                return (object) [
                    'produk' => (object) [
                        'id'           => $idInt,
                        'slug'         => null,
                        'nama'         => 'Produk #'.$idInt,
                        'latar'        => self::LATAR['roti-pastry'],
                        'foto'         => null,
                        'ikon'         => '🍽️',
                        'harga_normal' => 0,
                        'harga_diskon' => 0,
                        'hemat'        => 0,
                        'stok'         => 0,
                        'batas_ambil'  => null,
                        'toko'         => (object) ['nama' => 'Mitra Toko', 'buka' => false],
                    ],
                    'qty'                    => $qtyInt,
                    'subtotal'               => 0,
                    'hemat'                  => 0,
                    'tersedia'               => false,
                    'alasan_tidak_tersedia' => 'Produk tidak tersedia',
                ];
            }

            $p = $this->tampil($model);
            $tokoSiap = $model->store
                && $model->store->verification_status === 'approved'
                && (bool) $model->store->is_open;
            $waktuMasihAda = $model->pickup_deadline && $model->pickup_deadline->gt(now());
            $stokCukup = (bool) $model->is_active && (int) $model->stock > 0 && $qtyInt <= (int) $model->stock;

            $tersedia = $tokoSiap && $waktuMasihAda && $stokCukup;

            $alasan = 'Produk tidak tersedia';
            if (! $tersedia) {
                if (! $model->is_active || (int) $model->stock <= 0) {
                    $alasan = 'Produk tidak tersedia (stok habis)';
                } elseif ($qtyInt > (int) $model->stock) {
                    $alasan = 'Produk tidak tersedia (stok tersisa '.(int) $model->stock.' porsi)';
                } elseif (! $waktuMasihAda) {
                    $alasan = 'Produk tidak tersedia (batas ambil terlewat)';
                } elseif (! $tokoSiap) {
                    $alasan = 'Produk tidak tersedia (toko tutup)';
                }
            }

            return (object) [
                'produk'                 => $p,
                'qty'                    => $qtyInt,
                'subtotal'               => $tersedia ? ($p->harga_diskon * $qtyInt) : 0,
                'hemat'                  => $tersedia ? ($p->hemat * $qtyInt) : 0,
                'tersedia'               => $tersedia,
                'alasan_tidak_tersedia' => $alasan,
            ];
        })->values();
    }

    private function ringkasan(Collection $items): object
    {
        $itemsTersedia = $items->filter(fn ($i) => (bool) ($i->tersedia ?? true));
        $subtotal = (int) $itemsTersedia->sum('subtotal');
        $kode     = session('voucher');
        $pesan    = null;
        $potongan = 0;

        if ($kode && isset(self::VOUCHER[$kode])) {
            $v = self::VOUCHER[$kode];

            if ($subtotal < $v['min']) {
                $pesan = "Voucher {$kode} butuh belanja minimal Rp ".number_format($v['min'], 0, ',', '.').'.';
            } else {
                $potongan = $v['tipe'] === 'persen' ? (int) floor($subtotal * $v['nilai'] / 100) : $v['nilai'];
                $potongan = min($potongan, $v['maks'], $subtotal);
            }
        }

        return (object) [
            'subtotal'      => $subtotal,
            'hemat_harga'   => (int) $itemsTersedia->sum('hemat'),
            'voucher_kode'  => $kode,
            'voucher_label' => $kode ? (self::VOUCHER[$kode]['label'] ?? null) : null,
            'voucher_pesan' => $pesan,
            'potongan'      => $potongan,
            'total'         => max(0, $subtotal - $potongan),
            'jumlah_item'   => (int) $itemsTersedia->sum('qty'),
        ];
    }
}