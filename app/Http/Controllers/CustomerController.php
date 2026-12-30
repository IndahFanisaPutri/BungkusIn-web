<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\MidtransService;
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
use Throwable;

/**
 * Halaman publik & customer BungkusIn.
 *
 * SUMBER DATA: tabel `products`, `stores`, `orders`, dan `store_reviews` (Eloquent / Query Builder).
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

        $semuaProdukTerdaftar = $this->produkTersediaSaatIni();

        if ($lokasiAktif) {
            $terurutJarak = $semuaProdukTerdaftar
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
                ->values();

            $unggulan = $terurutJarak->take(8)->pluck('item')->values();

            $rekomendasiTerdekat = $terurutJarak
                ->filter(fn ($row) => $row['jarak'] !== null && $row['jarak'] <= $maksRadiusRekomendasi)
                ->pluck('item')
                ->take(4)
                ->values();
        } else {
            $unggulan = $semuaProdukTerdaftar
                ->sortBy(fn (Product $p) => $p->effectivePickupDeadline()?->timestamp ?? PHP_INT_MAX)
                ->take(8)
                ->map(fn (Product $p) => $this->tampil($p))
                ->values();

            $rekomendasiTerdekat = collect();
        }

        $paketGratis = $semuaProdukTerdaftar
            ->filter(fn (Product $p) => (int) $p->discount_percentage === 100)
            ->sortBy(fn (Product $p) => $p->effectivePickupDeadline()?->timestamp ?? PHP_INT_MAX)
            ->take(4)
            ->map(function (Product $p) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $p->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($p, $jarak);
            })
            ->values();

        $jumlahPaketAktifPerToko = $semuaProdukTerdaftar->groupBy('store_id')->map->count();

        $tokoBukaCollection = Store::approved()
            ->where('is_open', true)
            ->get()
            ->filter(fn (Store $s) => $this->tokoMasihBukaUntukOrder($s))
            ->map(function (Store $s) use ($lat, $lng, $lokasiAktif, $jumlahPaketAktifPerToko) {
                $jarak = $lokasiAktif ? $s->distanceTo($lat, $lng) : null;

                return (object) [
                    'id'         => $s->id,
                    'nama'       => $s->name,
                    'alamat'     => $s->address,
                    'foto'       => $this->ekstrakFotoToko($s),
                    'ikon'       => '🏪',
                    'paket'      => (int) ($jumlahPaketAktifPerToko[$s->id] ?? 0),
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

        $menus = $this->produkTersediaSaatIni()
            ->filter(function (Product $p) use ($store, $kategori) {
                if ((int) $p->store_id !== (int) $store->id) {
                    return false;
                }
                if ($kategori !== '' && $p->category !== $kategori) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn (Product $p) => $p->effectivePickupDeadline()?->timestamp ?? PHP_INT_MAX)
            ->map(fn (Product $p) => $this->tampil($p, $jarak))
            ->values();

        $ratingInfo = $this->hitungRatingToko($store->id);
        $daftarUlasan = $this->ambilUlasanToko($store->id);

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

        $tokoBukaEfektif = (bool) $store->is_open && $this->tokoMasihBukaUntukOrder($store);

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
            'foto'            => $this->ekstrakFotoToko($store),
            'buka'            => $tokoBukaEfektif,
            'rating'          => $ratingInfo->rata,
            'jml_ulasan'      => $ratingInfo->jumlah,
            'total_menu'      => $menus->count(),
            'total_stok'      => (int) $menus->sum('stok_efektif'),
            'jarak_km'        => $jarak,
            'jarak_teks'      => $jarak !== null ? number_format($jarak, 1, ',', '.').' km' : null,
        ];

        $kategoriAktifToko = $this->produkTersediaSaatIni()
            ->filter(fn (Product $p) => (int) $p->store_id === (int) $store->id)
            ->groupBy('category')
            ->map->count();

        return view('customer.toko-detail', [
            'toko'            => $tokoDetail,
            'menus'           => $menus,
            'kategoriDipilih' => $kategori,
            'kategoriMenu'    => collect(Product::CATEGORIES)->filter(fn ($nama, $slug) => ($kategoriAktifToko[$slug] ?? 0) > 0),
            'favorit'         => in_array($store->id, session('favorit', []), true),
            'lokasiLabel'     => $lokasiLabel,
            'ulasanList'      => $daftarUlasan,
        ]);
    }

    public function tokoRatingStore(Request $request, Store $store): RedirectResponse
    {
        abort_unless($store->verification_status === 'approved', 404);

        $this->sinkronkanStatusDariOrder($request);

        $data = $request->validate([
            'ticket_code'              => ['required', 'string', 'max:64'],
            'order_id'                 => ['nullable', 'string', 'max:64'],
            'rating'                   => ['required', 'integer', 'between:1,5'],
            'comment'                  => ['nullable', 'string', 'max:500'],
            'item_ratings'             => ['nullable', 'array'],
            'item_ratings.*.produk_id' => ['nullable', 'integer'],
            'item_ratings.*.nama'      => ['nullable', 'string', 'max:120'],
            'item_ratings.*.rating'    => ['nullable', 'integer', 'between:1,5'],
        ], [
            'ticket_code.required' => 'Kode transaksi/tiket wajib disertakan.',
            'rating.required'      => 'Pilih jumlah bintang (1 sampai 5) terlebih dahulu.',
            'rating.integer'       => 'Nilai rating harus berupa angka.',
            'rating.between'       => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max'          => 'Komentar ulasan maksimal 500 karakter.',
        ]);

        $ticketCode = Str::upper(trim((string) $data['ticket_code']));
        $orderIdInput = trim((string) ($data['order_id'] ?? ''));

        $tiketSelesaiCocok = collect($this->kumpulkanSemuaTiket($request))
            ->map(function ($t) {
                $obj = $this->normalisasiObjekTiket($t);
                $obj->toko_id = $this->selesaikanTokoIdDariNama((int) ($obj->toko_id ?? 0), (string) ($obj->toko ?? ''));

                return $obj;
            })
            ->first(function ($t) use ($store, $ticketCode, $orderIdInput) {
                $cocok = (int) ($t->toko_id ?? 0) === (int) $store->id
                    && Str::upper(trim((string) ($t->kode ?? ''))) === $ticketCode
                    && strtolower(trim((string) ($t->status ?? ''))) === 'selesai';

                if (! $cocok) {
                    return false;
                }

                if ($orderIdInput !== '') {
                    return trim((string) ($t->order_id ?? '')) === $orderIdInput;
                }

                return true;
            });

        if (! $tiketSelesaiCocok) {
            return redirect()
                ->route('profil.index')
                ->with('error', 'Rating hanya dapat diberikan untuk pesanan yang sudah berstatus Selesai.');
        }

        $ratingNilai = (int) $data['rating'];
        $komentarBersih = trim((string) ($data['comment'] ?? ''));
        $user = $request->user();
        $sessionProfil = session('profil_pelanggan', []);
        $namaPengulas = trim((string) ($sessionProfil['nama'] ?? ($user->name ?? 'Pelanggan BungkusIn')));
        if ($namaPengulas === '') {
            $namaPengulas = 'Pelanggan BungkusIn';
        }

        $orderCode = (string) ($tiketSelesaiCocok->order_id ?? '');
        $orderModel = $orderCode !== '' ? Order::where('order_id', $orderCode)->first() : null;

        $inputItemRatings = collect($data['item_ratings'] ?? []);
        $purchasedItems = collect($tiketSelesaiCocok->items ?? [])->map(function ($it) use ($inputItemRatings, $ratingNilai) {
            $arr = is_array($it) ? $it : (array) $it;
            $namaItem = trim((string) ($arr['nama'] ?? 'Paket'));
            $produkIdItem = (int) ($arr['produk_id'] ?? 0);

            $cocokInput = $inputItemRatings->first(function ($ir) use ($produkIdItem, $namaItem) {
                $irArr = is_array($ir) ? $ir : (array) $ir;
                $samaProduk = $produkIdItem > 0 && (int) ($irArr['produk_id'] ?? 0) === $produkIdItem;
                $samaNama = Str::lower(trim((string) ($irArr['nama'] ?? ''))) === Str::lower($namaItem);

                return $samaProduk || $samaNama;
            });

            $ratingItem = $cocokInput !== null
                ? max(1, min(5, (int) (is_array($cocokInput) ? ($cocokInput['rating'] ?? $ratingNilai) : ($cocokInput->rating ?? $ratingNilai))))
                : $ratingNilai;

            return [
                'produk_id' => $produkIdItem,
                'nama'      => $namaItem,
                'qty'       => max(1, (int) ($arr['qty'] ?? 1)),
                'rating'    => $ratingItem,
            ];
        })->values()->all();

        $tabelTarget = $this->tabelRatingTersedia();
        if ($tabelTarget !== null) {
            $kolomRating = Schema::hasColumn($tabelTarget, 'rating') ? 'rating' : 'stars';
            $hasUserId = Schema::hasColumn($tabelTarget, 'user_id');
            $hasTicketCode = Schema::hasColumn($tabelTarget, 'ticket_code');
            $hasOrderId = Schema::hasColumn($tabelTarget, 'order_id');
            $hasOrderCode = Schema::hasColumn($tabelTarget, 'order_code');
            $hasPurchasedItems = Schema::hasColumn($tabelTarget, 'purchased_items');
            $hasItemRatings = Schema::hasColumn($tabelTarget, 'item_ratings');
            $hasComment = Schema::hasColumn($tabelTarget, 'comment');
            $hasReviewerName = Schema::hasColumn($tabelTarget, 'reviewer_name');
            $hasCreatedAt = Schema::hasColumn($tabelTarget, 'created_at');
            $hasUpdatedAt = Schema::hasColumn($tabelTarget, 'updated_at');

            $nilaiBaris = [
                $kolomRating => $ratingNilai,
            ];

            if ($hasTicketCode) {
                $nilaiBaris['ticket_code'] = $ticketCode;
            }
            if ($hasOrderId && $orderModel) {
                $nilaiBaris['order_id'] = (int) $orderModel->id;
            }
            if ($hasOrderCode && $orderCode !== '') {
                $nilaiBaris['order_code'] = $orderCode;
            }
            if ($hasPurchasedItems) {
                $nilaiBaris['purchased_items'] = json_encode($purchasedItems);
            }
            if ($hasItemRatings) {
                $nilaiBaris['item_ratings'] = json_encode($purchasedItems);
            }
            if ($hasComment) {
                $nilaiBaris['comment'] = $komentarBersih !== '' ? $komentarBersih : null;
            }
            if ($hasReviewerName) {
                $nilaiBaris['reviewer_name'] = $namaPengulas;
            }
            if ($hasUpdatedAt) {
                $nilaiBaris['updated_at'] = Product::currentTime();
            }

            $queryCek = DB::table($tabelTarget)->where('store_id', $store->id);
            if ($user && $hasUserId) {
                $queryCek->where('user_id', $user->id);
            }
            if ($hasTicketCode) {
                $queryCek->where('ticket_code', $ticketCode);
            }
            if ($hasOrderCode && $orderCode !== '') {
                $queryCek->where('order_code', $orderCode);
            }

            $existingRow = $queryCek->first();

            if ($existingRow) {
                DB::table($tabelTarget)->where('id', $existingRow->id)->update($nilaiBaris);
            } else {
                if ($hasCreatedAt) {
                    $nilaiBaris['created_at'] = Product::currentTime();
                }
                $nilaiBaris['store_id'] = $store->id;
                if ($user && $hasUserId) {
                    $nilaiBaris['user_id'] = $user->id;
                }
                DB::table($tabelTarget)->insert($nilaiBaris);
            }
        }

        return redirect()
            ->route('profil.index')
            ->with('success', "Terima kasih! Rating {$ratingNilai} bintang untuk {$store->name} dan item makanan (pesanan {$ticketCode}) berhasil disimpan.");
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
        $qLower   = Str::lower($q);

        $tersedia = $this->produkTersediaSaatIni()->filter(function (Product $p) use ($qLower, $kategori, $tokoId, $diskon, $waktu) {
            if ($qLower !== '') {
                $cocokNama = Str::contains(Str::lower((string) $p->name), $qLower);
                $cocokToko = Str::contains(Str::lower((string) ($p->store?->name ?? '')), $qLower);
                if (! $cocokNama && ! $cocokToko) {
                    return false;
                }
            }
            if ($kategori !== '' && $p->category !== $kategori) {
                return false;
            }
            if ($tokoId > 0 && (int) $p->store_id !== $tokoId) {
                return false;
            }
            if ($diskon > 0 && (int) $p->discount_percentage < $diskon) {
                return false;
            }
            if ($waktu !== '') {
                $deadline = $p->effectivePickupDeadline();
                $jam = $deadline ? (int) $deadline->format('H') : 0;
                if ($waktu === 'sore' && $jam >= 18) {
                    return false;
                }
                if ($waktu === 'malam' && $jam < 18) {
                    return false;
                }
            }

            return true;
        })->values();

        if ($urut === 'terdekat' && $lokasiAktif) {
            $semuaCocok = $tersedia->map(function (Product $p) use ($lat, $lng) {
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
        } else {
            $terurut = (match ($urut) {
                'termurah' => $tersedia->sortBy(fn (Product $p) => (int) $p->surplus_price),
                'diskon'   => $tersedia->sortByDesc(fn (Product $p) => (int) $p->discount_percentage),
                'berakhir' => $tersedia->sortBy(fn (Product $p) => $p->effectivePickupDeadline()?->timestamp ?? PHP_INT_MAX),
                default    => $tersedia->sortByDesc(fn (Product $p) => (int) $p->id),
            })->map(function (Product $p) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $p->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($p, $jarak);
            })->values();
        }

        $perPage = 12;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $produk = new \Illuminate\Pagination\LengthAwarePaginator(
            $terurut->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $terurut->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $toko = $tokoId > 0 ? Store::approved()->find($tokoId) : null;

        return view('customer.katalog', [
            'produk'      => $produk,
            'kategori'    => $this->kategoriDenganJumlah(),
            'toko'        => $toko ? (object) ['id' => $toko->id, 'nama' => $toko->name, 'foto' => $this->ekstrakFotoToko($toko), 'alamat' => $toko->address] : null,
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

        abort_unless($model->isAvailableForOrder(), 404);

        $jarakUtama = $lokasiAktif ? $model->store?->distanceTo($lat, $lng) : null;
        $p              = $this->tampil($model, $jarakUtama);
        $dalamKeranjang = (int) (session('keranjang', [])[$p->id] ?? 0);

        $lainnya = $this->produkTersediaSaatIni()
            ->filter(fn (Product $l) => $l->category === $model->category && (int) $l->id !== (int) $model->id)
            ->sortByDesc(fn (Product $l) => (int) $l->id)
            ->take(4)
            ->map(function (Product $l) use ($lat, $lng, $lokasiAktif) {
                $jarak = $lokasiAktif ? $l->store?->distanceTo($lat, $lng) : null;

                return $this->tampil($l, $jarak);
            })
            ->values();

        $ulasanProduk = $this->ambilUlasanProduk($model);

        return view('customer.produk-detail', [
            'p'              => $p,
            'maksQty'        => max(0, min(10, $p->stok_efektif - $dalamKeranjang)),
            'dalamKeranjang' => $dalamKeranjang,
            'lainnya'        => $lainnya,
            'favorit'        => in_array($p->toko_id, session('favorit', []), true),
            'lokasiLabel'    => $lokasiLabel,
            'ulasanProduk'   => $ulasanProduk,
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
        $this->sinkronkanStatusDariOrder($request);

        $now = Product::currentTime();
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';
        $rawTiket = collect($this->kumpulkanSemuaTiket($request));

        $semua = $rawTiket->map(function ($t, $idx) use ($now) {
            $obj = $this->normalisasiObjekTiket($t);
            $obj->toko_id = $this->selesaikanTokoIdDariNama((int) ($obj->toko_id ?? 0), (string) ($obj->toko ?? ''));
            $obj->items = $this->perkayaItemsTiket($obj->items ?? [], (int) ($obj->toko_id ?? 0));
            $obj->_urutan_db = (int) ($obj->order_db_id ?? 0);
            $obj->_urutan_idx = (int) ($obj->_item_idx ?? $idx);

            $statusSekarang = strtolower(trim((string) ($obj->status ?? '')));
            $sudahSelesaiAtauBatal = in_array($statusSekarang, [
                'selesai', 'dibatalkan', 'cancel', 'canceled', 'deny', 'failure',
            ], true);

            if (! $sudahSelesaiAtauBatal && $obj->batas_ambil instanceof Carbon && $obj->batas_ambil->lte($now)) {
                $obj->status = 'kedaluwarsa';
            }

            return $obj;
        });

        $aktif = $semua->filter(function ($t) {
            $status = strtolower(trim((string) ($t->status ?? '')));

            if (in_array($status, [
                'selesai', 'dibatalkan', 'kedaluwarsa', 'kadaluwarsa',
                'expired', 'expire', 'cancel', 'canceled', 'deny', 'failure',
            ], true)) {
                return false;
            }

            return in_array($status, ['aktif', 'lunas', 'paid', 'settlement', 'capture', 'pending', ''], true);
        })
            ->sort(function ($a, $b) {
                $dbCmp = ((int) ($b->_urutan_db ?? 0)) <=> ((int) ($a->_urutan_db ?? 0));
                if ($dbCmp !== 0) {
                    return $dbCmp;
                }

                return ((int) ($a->_urutan_idx ?? 0)) <=> ((int) ($b->_urutan_idx ?? 0));
            })
            ->values();

        $riwayat = $semua->filter(function ($t) use ($aktif) {
            $kunciA = (string) ($t->kode ?? '').'|'.(string) ($t->order_id ?? '').'|'.(int) ($t->_urutan_idx ?? 0);

            return ! $aktif->contains(function ($a) use ($t, $kunciA) {
                $kunciB = (string) ($a->kode ?? '').'|'.(string) ($a->order_id ?? '').'|'.(int) ($a->_urutan_idx ?? 0);

                return $kunciA === $kunciB
                    || ((string) ($a->kode ?? '') !== '' && (string) ($a->kode ?? '') === (string) ($t->kode ?? '') && (string) ($a->order_id ?? '') === (string) ($t->order_id ?? ''));
            });
        })
            ->sort(function ($a, $b) {
                $dbCmp = ((int) ($b->_urutan_db ?? 0)) <=> ((int) ($a->_urutan_db ?? 0));
                if ($dbCmp !== 0) {
                    return $dbCmp;
                }

                return ((int) ($a->_urutan_idx ?? 0)) <=> ((int) ($b->_urutan_idx ?? 0));
            })
            ->values();

        return view('customer.tiket', [
            'tab'     => $tab,
            'aktif'   => $aktif,
            'riwayat' => $riwayat,
        ]);
    }

    public function profil(Request $request): ViewContract
    {
        $this->sinkronkanStatusDariOrder($request);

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

        $ulasanUserByTiket = $this->ambilUlasanPenggunaByTiket($request);

        $semuaTiket = collect($this->kumpulkanSemuaTiket($request))->map(function ($t) use ($ulasanUserByTiket) {
            $obj = $this->normalisasiObjekTiket($t);
            $obj->toko_id = $this->selesaikanTokoIdDariNama((int) ($obj->toko_id ?? 0), (string) ($obj->toko ?? ''));
            $obj->total = (int) ($obj->total ?? 0);
            $obj->items = $this->perkayaItemsTiket($obj->items ?? [], (int) ($obj->toko_id ?? 0));

            $kunciTiket = Str::upper(trim((string) ($obj->kode ?? '')));
            $kunciOrderTiket = trim((string) ($obj->order_id ?? '')).'|'.$kunciTiket;
            $obj->ulasan = $ulasanUserByTiket->get($kunciOrderTiket) ?? $ulasanUserByTiket->get($kunciTiket);

            return $obj;
        })->sortByDesc(fn ($t) => ((int) ($t->order_db_id ?? 0) * 1000000000) + $t->dibuat->timestamp)->values();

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
            'total_belanja'   => (int) $semuaTiket->whereIn('status', ['aktif', 'lunas', 'selesai'])->sum('total'),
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
        $paket = $this->produkTersediaSaatIni()->groupBy('store_id')->map->count();

        $semua = Store::approved()->orderBy('name')->get()->map(function (Store $s) use ($paket, $lat, $lng, $lokasiAktif) {
            $jarak = $lokasiAktif ? $s->distanceTo($lat, $lng) : null;
            $bukaEfektif = (bool) $s->is_open && $this->tokoMasihBukaUntukOrder($s);

            return (object) [
                'id'         => $s->id,
                'nama'       => $s->name,
                'alamat'     => $s->address,
                'foto'       => $this->ekstrakFotoToko($s),
                'buka'       => $bukaEfektif,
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
     |  AKSI (POST) & PEMBAYARAN MIDTRANS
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
        $p      = Product::with('store')->find((int) $data['produk_id']);

        if (! $p || ! $p->isAvailableForOrder()) {
            return back()->with('error', 'Paket ini sudah tidak dapat dipesan karena batas jam operasional toko telah berakhir, tidak aktif, atau stok habis.');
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

    private function generateUniqueOrderId(Carbon $waktuCheckout): string
    {
        $prefix = 'MT-'.$waktuCheckout->format('ymd').'-';

        for ($i = 0; $i < 25; $i++) {
            $candidate = $prefix.Str::upper(Str::random(6));
            $exists = Order::query()
                ->where('order_id', $candidate)
                ->when(Schema::hasColumn('orders', 'order_code'), fn ($q) => $q->orWhere('order_code', $candidate))
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        return $prefix.Str::upper(Str::random(8)).'-'.random_int(10, 99);
    }

    private function generateUniqueTicketCode(Carbon $waktuCheckout, int $tokoId, array &$usedInTransaction): string
    {
        $datePart = $waktuCheckout->format('ymd');
        $storePart = max(0, $tokoId);

        for ($i = 0; $i < 30; $i++) {
            $code = 'BKS-'.$datePart.'-'.$storePart.'-'.Str::upper(Str::random(6));
            if (isset($usedInTransaction[$code])) {
                continue;
            }

            $exists = Order::query()
                ->where('tickets_payload', 'like', '%"kode":"'.$code.'"%')
                ->orWhere('tickets_payload', 'like', '%'.$code.'%')
                ->exists();

            if (! $exists) {
                $usedInTransaction[$code] = true;

                return $code;
            }
        }

        $fallback = 'BKS-'.$datePart.'-'.$storePart.'-'.Str::upper(Str::random(8)).random_int(10, 99);
        $usedInTransaction[$fallback] = true;

        return $fallback;
    }

    public function checkout(Request $request, MidtransService $midtrans): RedirectResponse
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
                ->with('error', 'Ada produk di keranjang yang sudah melewati jam operasional toko atau tidak tersedia. Hapus terlebih dahulu sebelum melanjutkan pembayaran.');
        }

        $ringkas = $this->ringkasan($items);
        $metodeKode = $data['metode'];
        $metodeLabel = self::METODE[$metodeKode]['nama'];
        $waktuCheckout = Product::currentTime();
        $orderId = $this->generateUniqueOrderId($waktuCheckout);

        $order = null;

        try {
            [$order, $tiketBaru, $itemDetails] = DB::transaction(function () use ($request, $items, $ringkas, $metodeKode, $metodeLabel, $orderId, $waktuCheckout) {
                $terkunci = Product::with('store')
                    ->whereIn('id', $items->pluck('produk.id')->all())
                    ->lockForUpdate()->get()->keyBy('id');

                foreach ($items as $i) {
                    $p = $terkunci->get($i->produk->id);

                    if (! $p || ! $p->isAvailableForOrder($waktuCheckout) || $i->qty > $p->stock) {
                        throw new DomainException("{$i->produk->nama} sudah melewati batas waktu jam operasional toko atau stok tidak mencukupi.");
                    }
                }

                $grup         = $items->groupBy(fn ($i) => (int) $i->produk->toko_id);
                $sisaPotongan = $ringkas->potongan;
                $terakhir     = $grup->keys()->last();
                $tiket        = [];
                $usedCodes    = [];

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

                    $kodeTiket = $this->generateUniqueTicketCode($waktuCheckout, (int) $tokoId, $usedCodes);

                    $deadlineEfektifToko = $barisToko
                        ->map(function ($i) use ($terkunci, $waktuCheckout) {
                            $m = $terkunci->get($i->produk->id);

                            return $m?->effectivePickupDeadline($waktuCheckout);
                        })
                        ->filter()
                        ->sortBy(fn (Carbon $d) => $d->timestamp)
                        ->first();

                    if (! $deadlineEfektifToko) {
                        $deadlineEfektifToko = $waktuCheckout->copy()->setTime(21, 0, 0);
                    }

                    $tiketItems = $barisToko->map(function ($i) use ($terkunci) {
                        $model = $terkunci->get($i->produk->id);
                        $fotoAsli = $this->normalisasiUrlFoto(
                            $i->produk->foto ?? ($model ? $this->ekstrakFotoProduk($model) : null)
                        );
                        if (is_string($fotoAsli) && str_starts_with($fotoAsli, 'data:image/')) {
                            $fotoAsli = null;
                        }

                        return [
                            'produk_id' => (int) $i->produk->id,
                            'slug'      => $i->produk->slug ?? $model?->slug,
                            'nama'      => Str::limit((string) $i->produk->nama, 120, ''),
                            'qty'       => (int) $i->qty,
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
                            'toko'     => Str::limit((string) $tokoNama, 100, ''),
                        ]),
                        'order_id'    => $orderId,
                        'toko_id'     => (int) $tokoId,
                        'toko'        => Str::limit((string) $tokoNama, 100, ''),
                        'alamat'      => Str::limit((string) $tokoAlamat, 180, ''),
                        'items'       => $tiketItems,
                        'total'       => max(0, $subtotalToko - $potonganToko),
                        'metode'      => $metodeLabel,
                        'status'      => 'pending',
                        'dibuat'      => $waktuCheckout->timestamp,
                        'batas_ambil' => $deadlineEfektifToko->timestamp,
                    ];
                }

                foreach ($items as $i) {
                    $terkunci[$i->produk->id]->decrement('stock', $i->qty);
                }

                $user = $request->user() ?? auth()->user();
                $sessionProfil = session('profil_pelanggan', []);
                $tokoIdsUnik = $grup->keys()->map(fn ($id) => (int) $id)->values();
                $singleStoreId = $tokoIdsUnik->count() === 1 ? $tokoIdsUnik->first() : null;

                $namaPelanggan = trim((string) ($user->name ?? ($sessionProfil['nama'] ?? 'Pelanggan')));
                if ($namaPelanggan === '') {
                    $namaPelanggan = 'Pelanggan';
                }

                $earliestDeadlineTs = collect($tiket)->pluck('batas_ambil')->filter()->min();
                $batasAmbilOrder = $earliestDeadlineTs
                    ? Carbon::createFromTimestamp((int) $earliestDeadlineTs, $waktuCheckout->getTimezone())->format('Y-m-d H:i:s')
                    : $waktuCheckout->copy()->setTime(21, 0, 0)->format('Y-m-d H:i:s');

                $payloadOrder = [
                    'order_id'        => $orderId,
                    'user_id'         => $user?->id,
                    'customer_name'   => $namaPelanggan,
                    'customer_email'  => $user->email ?? ($sessionProfil['email'] ?? null),
                    'customer_phone'  => $user->phone ?? ($user->whatsapp ?? ($user->no_hp ?? ($sessionProfil['telepon'] ?? null))),
                    'payment_method'  => $metodeLabel,
                    'midtrans_status' => 'pending',
                    'subtotal'        => (int) $ringkas->subtotal,
                    'discount_amount' => (int) $ringkas->potongan,
                    'total_amount'    => (int) $ringkas->total,
                    'status'          => 'pending',
                    'tickets_payload' => $tiket,
                ];

                if (Schema::hasColumn('orders', 'payment_status')) {
                    $payloadOrder['payment_status'] = 'unpaid';
                }
                if (Schema::hasColumn('orders', 'order_code')) {
                    $payloadOrder['order_code'] = $orderId;
                }
                if (Schema::hasColumn('orders', 'customer_id')) {
                    $payloadOrder['customer_id'] = $user?->id;
                }
                if (Schema::hasColumn('orders', 'store_id') && $singleStoreId !== null) {
                    $payloadOrder['store_id'] = $singleStoreId;
                }
                if (Schema::hasColumn('orders', 'batas_ambil')) {
                    $payloadOrder['batas_ambil'] = $batasAmbilOrder;
                }

                $orderModel = Order::create($payloadOrder);

                $details = $items->map(function ($i) {
                    return [
                        'id'       => (string) $i->produk->id,
                        'price'    => (int) ($i->produk->harga_diskon ?? 0),
                        'quantity' => (int) $i->qty,
                        'name'     => Str::limit((string) $i->produk->nama, 50, ''),
                    ];
                })->values()->all();

                if ((int) $ringkas->potongan > 0) {
                    $details[] = [
                        'id'       => 'VOUCHER',
                        'price'    => -1 * (int) $ringkas->potongan,
                        'quantity' => 1,
                        'name'     => 'Potongan Voucher',
                    ];
                }

                return [$orderModel, $tiket, $details];
            });

            try {
                $snapToken = $midtrans->buatSnapToken($order, $itemDetails, $metodeKode);
                $order->update(['snap_token' => $snapToken]);
            } catch (Throwable) {
                // Pesanan tetap tersimpan di database meskipun snap token belum terbit
            }
        } catch (DomainException $e) {
            return redirect()->route('keranjang.index')->with('error', $e->getMessage());
        } catch (Throwable $e) {
            foreach ($items as $i) {
                Product::where('id', $i->produk->id)->increment('stock', $i->qty);
            }

            return redirect()->route('keranjang.index')
                ->with('error', 'Gagal memproses pesanan: '.$e->getMessage());
        }

        $cartSisa = session('keranjang', []);
        foreach ($items as $i) {
            unset($cartSisa[(int) $i->produk->id]);
        }

        $tiketSessionLama = collect(session('tiket', []))->keyBy(fn ($t) => ($t['order_id'] ?? '').'|'.($t['kode'] ?? ''));
        foreach ($tiketBaru as $tb) {
            unset($tb['qr_payload']);
            foreach ($tb['items'] ?? [] as &$it) {
                if (isset($it['foto']) && is_string($it['foto']) && str_starts_with($it['foto'], 'data:image/')) {
                    $it['foto'] = null;
                }
            }
            unset($it);
            $tb['order_db_id'] = (int) $order->id;
            $tiketSessionLama->put(($tb['order_id'] ?? '').'|'.($tb['kode'] ?? ''), $tb);
        }

        $tiketTersimpan = $tiketSessionLama->values()->take(-10)->values()->all();

        $orderIdsSession = collect(session('order_ids', []))
            ->push($order->order_id)
            ->filter()
            ->unique()
            ->take(-20)
            ->values()
            ->all();

        session()->put([
            'tiket'         => $tiketTersimpan,
            'order_ids'     => $orderIdsSession,
            'last_order_id' => $order->order_id,
            'keranjang'     => $cartSisa,
        ]);

        if (empty($cartSisa)) {
            session()->forget('voucher');
        }

        session()->flash('success', 'Pesanan dibuat. Selesaikan pembayaran melalui Midtrans Snap untuk mengaktifkan tiket pick-up.');

        return redirect()->route('pembayaran.show', $order->order_id);
    }

    public function pembayaran(Request $request, string $orderId): ViewContract
    {
        $order = $this->temukanOrderCustomer($request, $orderId);

        $orderIdsSession = collect(session('order_ids', []))
            ->push($order->order_id)
            ->filter()
            ->unique()
            ->take(-20)
            ->values()
            ->all();

        session([
            'order_ids'     => $orderIdsSession,
            'last_order_id' => $order->order_id,
        ]);

        return view('customer.pembayaran', [
            'order' => $order,
        ]);
    }

    public function pembayaranSinkron(Request $request, string $orderId, MidtransService $midtrans): RedirectResponse|JsonResponse
    {
        $order = $this->temukanOrderCustomer($request, $orderId);

        $orderIdsSession = collect(session('order_ids', []))
            ->push($order->order_id)
            ->filter()
            ->unique()
            ->take(-20)
            ->values()
            ->all();

        session([
            'order_ids'     => $orderIdsSession,
            'last_order_id' => $order->order_id,
        ]);

        $statusMidtransInput = trim((string) (
            $request->input('status_midtrans')
            ?? $request->input('transaction_status')
            ?? $request->query('status_midtrans')
            ?? $request->query('transaction_status')
            ?? ''
        ));
        $transactionIdInput = trim((string) (
            $request->input('transaction_id')
            ?? $request->query('transaction_id')
            ?? ''
        ));

        $orderIdMidtransCek = (Schema::hasColumn('orders', 'midtrans_order_id') && ! empty($order->midtrans_order_id))
            ? (string) $order->midtrans_order_id
            : (string) $order->order_id;

        $apiStatus = [];
        try {
            $apiStatus = $midtrans->cekStatusTransaksi($orderIdMidtransCek);
            if (empty($apiStatus) && $orderIdMidtransCek !== (string) $order->order_id) {
                $apiStatus = $midtrans->cekStatusTransaksi((string) $order->order_id);
            }
        } catch (Throwable) {
            $apiStatus = [];
        }

        $txStatus = (string) ($apiStatus['transaction_status'] ?? ($statusMidtransInput !== '' ? $statusMidtransInput : ($order->midtrans_status ?? 'pending')));
        $fraudStatus = $apiStatus['fraud_status'] ?? null;

        if (in_array(strtolower($txStatus), ['', 'pending'], true)
            && in_array(strtolower($statusMidtransInput), ['settlement', 'capture', 'success', 'lunas', 'aktif', 'paid'], true)) {
            $txStatus = $statusMidtransInput;
        }

        $statusBaru = $midtrans->pemetaanStatus($txStatus, $fraudStatus);
        if ($order->status === 'selesai') {
            $statusBaru = 'selesai';
        }

        $txIdFinal = $apiStatus['transaction_id']
            ?? ($transactionIdInput !== '' ? $transactionIdInput : $order->midtrans_transaction_id);

        $this->terapkanStatusOrder($order, $statusBaru, $txStatus, $txIdFinal, $request);

        $orderSegar = $order->fresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'       => true,
                'status'   => $orderSegar->status,
                'redirect' => route('tiket.index'),
            ]);
        }

        return redirect()->route('tiket.index')
            ->with('success', 'Status pesanan diperbarui menjadi: '.strtoupper($orderSegar->status).'.');
    }

    public function pembayaranGantiMetode(Request $request, string $orderId, MidtransService $midtrans): RedirectResponse
    {
        $data = $request->validate([
            'metode' => ['nullable', Rule::in(array_merge(['all'], array_keys(self::METODE)))],
        ]);

        $order = $this->temukanOrderCustomer($request, $orderId);

        if (in_array(strtolower((string) $order->status), ['lunas', 'aktif', 'selesai'], true)) {
            return redirect()->route('pembayaran.show', $order->order_id)
                ->with('info', 'Pesanan ini sudah lunas.');
        }

        $metodeDipilih = $data['metode'] ?? 'all';
        $allowAll = $metodeDipilih === 'all';
        $attemptOrderId = $order->order_id.'-R'.Str::upper(Str::random(4));

        try {
            $snapToken = $midtrans->buatSnapToken(
                $order,
                [],
                $allowAll ? null : $metodeDipilih,
                $attemptOrderId,
                $allowAll
            );

            $label = $allowAll
                ? 'Semua Metode (Snap)'
                : (self::METODE[$metodeDipilih]['nama'] ?? 'Midtrans');

            $update = [
                'snap_token'      => $snapToken,
                'payment_method'  => $label,
                'midtrans_status' => 'pending',
            ];

            if (Schema::hasColumn('orders', 'midtrans_order_id')) {
                $update['midtrans_order_id'] = $attemptOrderId;
            }

            $order->update($update);
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuat sesi pembayaran baru: '.$e->getMessage());
        }

        return redirect()->route('pembayaran.show', $order->order_id)
            ->with('success', 'Sesi pembayaran baru dibuat. Silakan pilih metode pembayaran pada popup Snap.');
    }

    public function tiketSelesai(Request $request, string $kode): RedirectResponse
    {
        $tiketSession = session('tiket', []);
        $orderIdTerkait = trim((string) $request->input('order_id', ''));
        $ditemukan = false;

        foreach ($tiketSession as &$t) {
            $cocokKode = strcasecmp((string) ($t['kode'] ?? ''), $kode) === 0;
            $cocokOrder = $orderIdTerkait === '' || (($t['order_id'] ?? null) === $orderIdTerkait);
            if ($cocokKode && $cocokOrder) {
                $t['status'] = 'selesai';
                if ($orderIdTerkait === '') {
                    $orderIdTerkait = (string) ($t['order_id'] ?? '');
                }
                $ditemukan = true;
            }
        }
        unset($t);

        if ($orderIdTerkait === '') {
            $orderCocok = Order::query()
                ->where('tickets_payload', 'like', '%'.$kode.'%')
                ->orderByDesc('id')
                ->first();
            $orderIdTerkait = (string) ($orderCocok?->order_id ?? '');
        }

        if ($orderIdTerkait !== '') {
            $order = Order::where('order_id', $orderIdTerkait)->first();
            if ($order) {
                $payload = is_array($order->tickets_payload)
                    ? $order->tickets_payload
                    : (json_decode((string) ($order->tickets_payload ?? '[]'), true) ?: []);

                foreach ($payload as &$pt) {
                    if (strcasecmp((string) ($pt['kode'] ?? ''), $kode) === 0) {
                        $pt['status'] = 'selesai';
                        $ditemukan = true;
                    }
                }
                unset($pt);

                $semuaSelesai = ! empty($payload) && collect($payload)->every(fn ($pt) => ($pt['status'] ?? null) === 'selesai');
                $order->update([
                    'tickets_payload' => $payload,
                    'status'          => $semuaSelesai ? 'selesai' : $order->status,
                ]);
            }
        }

        if (! $ditemukan) {
            return back()->with('error', 'Tiket tidak ditemukan.');
        }

        session(['tiket' => $tiketSession]);
        $this->sinkronkanStatusDariOrder($request);

        return back()->with('success', "Tiket {$kode} ditandai selesai diambil.");
    }

    public function midtransNotification(Request $request, MidtransService $midtrans): JsonResponse
    {
        $notif = $request->all();

        if (! $midtrans->validasiSignature($notif)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $notifOrderId = (string) ($notif['order_id'] ?? '');
        $order = Order::where('order_id', $notifOrderId)
            ->when(
                Schema::hasColumn('orders', 'midtrans_order_id'),
                fn ($q) => $q->orWhere('midtrans_order_id', $notifOrderId)
            )
            ->first();

        if (! $order && preg_match('/^(.+)-R[A-Z0-9]{4}$/i', $notifOrderId, $m)) {
            $order = Order::where('order_id', $m[1])->first();
        }

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $txStatus = (string) ($notif['transaction_status'] ?? 'pending');
        $fraudStatus = $notif['fraud_status'] ?? null;
        $statusBaru = $midtrans->pemetaanStatus($txStatus, $fraudStatus);

        if ($order->status === 'selesai') {
            $statusBaru = 'selesai';
        }

        $this->terapkanStatusOrder($order, $statusBaru, $txStatus, $notif['transaction_id'] ?? $order->midtrans_transaction_id, $request);

        return response()->json(['message' => 'OK']);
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

    private function temukanOrderCustomer(Request $request, string $orderId): Order
    {
        $order = Order::where('order_id', $orderId)
            ->when(Schema::hasColumn('orders', 'order_code'), fn ($q) => $q->orWhere('order_code', $orderId))
            ->firstOrFail();

        $user = $request->user();
        $sessionOrderIds = collect(session('order_ids', []))
            ->push(session('last_order_id'))
            ->map(fn ($id) => is_string($id) ? trim($id) : '')
            ->filter()
            ->all();

        $role = strtolower((string) ($user?->role ?? ''));
        $isPrivileged = in_array($role, ['admin', 'super_admin', 'superadmin', 'administrator'], true)
            || (bool) ($user?->is_admin ?? false);

        if ($isPrivileged) {
            return $order;
        }

        $ownerMatch = $user && (
            (int) ($order->user_id ?? 0) === (int) $user->id
            || (Schema::hasColumn('orders', 'customer_id') && (int) ($order->customer_id ?? 0) === (int) $user->id)
            || (! empty($order->customer_email) && strcasecmp((string) $order->customer_email, (string) $user->email) === 0)
        );

        $sessionMatch = in_array((string) $order->order_id, $sessionOrderIds, true)
            || (Schema::hasColumn('orders', 'order_code') && ! empty($order->order_code) && in_array((string) $order->order_code, $sessionOrderIds, true));

        $orderHasOwner = ! empty($order->user_id)
            || (Schema::hasColumn('orders', 'customer_id') && ! empty($order->customer_id))
            || ! empty($order->customer_email);

        if ($orderHasOwner && ! $ownerMatch && ! $sessionMatch) {
            abort(403);
        }

        return $order;
    }

    private function produkTersediaSaatIni(): Collection
    {
        $now = Product::currentTime();

        return Product::with('store')
            ->listed()
            ->get()
            ->filter(fn (Product $p) => (bool) $p->is_active && $p->isAvailableForOrder($now))
            ->values();
    }

    private function tokoMasihBukaUntukOrder(Store $store, ?Carbon $referensi = null): bool
    {
        $now = Product::currentTime($referensi);
        $rawTutup = '';

        foreach (['jam_tutup', 'close_time', 'tutup_jam', 'closing_time', 'jam_selesai', 'end_time'] as $col) {
            $val = $store->{$col} ?? null;
            if ($val instanceof Carbon) {
                $rawTutup = $val->copy()->setTimezone($now->getTimezone())->format('H:i');
                break;
            }
            if (is_string($val) && trim($val) !== '') {
                $rawTutup = trim($val);
                break;
            }
        }

        if ($rawTutup === '') {
            $op = (string) ($store->jam_operasional ?? ($store->operating_hours ?? ($store->jam_buka_tutup ?? '')));
            if ($op !== '' && preg_match('/(\d{1,2}[:.]\d{2})\s*(?:-|–|—|s\/d|sampai|to)\s*(\d{1,2}[:.]\d{2})/i', $op, $m)) {
                $rawTutup = $m[2];
            }
        }

        $rawTutup = str_replace('.', ':', $rawTutup);
        if (! preg_match('/^(\d{1,2}):(\d{2})/', $rawTutup, $m)) {
            return true;
        }

        $jam = max(0, min(23, (int) $m[1]));
        $menit = max(0, min(59, (int) $m[2]));
        $tutupHariIni = $now->copy()->setTime($jam, $menit, 0);

        return $tutupHariIni->gt($now);
    }

    private function selesaikanTokoIdDariNama(int $tokoId, ?string $namaToko): int
    {
        if ($tokoId > 0) {
            return $tokoId;
        }

        $namaBersih = trim((string) $namaToko);
        if ($namaBersih === '') {
            return 0;
        }

        static $cacheToko = null;
        if ($cacheToko === null) {
            $cacheToko = Store::query()
                ->select('id', 'name')
                ->get()
                ->mapWithKeys(fn (Store $s) => [Str::lower(trim((string) $s->name)) => (int) $s->id]);
        }

        $kunci = Str::lower($namaBersih);
        if ($cacheToko->has($kunci)) {
            return (int) $cacheToko->get($kunci);
        }

        foreach ($cacheToko as $namaKey => $idToko) {
            if ($namaKey !== '' && (Str::contains($namaKey, $kunci) || Str::contains($kunci, $namaKey))) {
                return (int) $idToko;
            }
        }

        return 0;
    }

    private function terapkanStatusOrder(Order $order, string $statusBaru, string $midtransStatus, ?string $transactionId = null, ?Request $request = null): void
    {
        $statusSebelumnya = $order->status;

        $updateData = [
            'status'          => $statusBaru,
            'midtrans_status' => $midtransStatus,
        ];

        if (Schema::hasColumn('orders', 'payment_status')) {
            if (in_array($statusBaru, ['lunas', 'aktif', 'selesai'], true)) {
                $updateData['payment_status'] = 'paid';
            } elseif (in_array($statusBaru, ['kedaluwarsa', 'dibatalkan'], true)) {
                $updateData['payment_status'] = $statusBaru;
            }
        }

        if ($transactionId) {
            $updateData['midtrans_transaction_id'] = $transactionId;
        }

        if (in_array($statusBaru, ['lunas', 'aktif'], true) && ! $order->paid_at) {
            $updateData['paid_at'] = Product::currentTime();
        }

        $payload = is_array($order->tickets_payload)
            ? $order->tickets_payload
            : (json_decode((string) ($order->tickets_payload ?? '[]'), true) ?: []);

        foreach ($payload as &$pt) {
            if (($pt['status'] ?? null) !== 'selesai') {
                $pt['status'] = match ($statusBaru) {
                    'lunas', 'aktif' => 'aktif',
                    'selesai'        => 'selesai',
                    'kedaluwarsa'    => 'kedaluwarsa',
                    'dibatalkan'     => 'dibatalkan',
                    default          => 'pending',
                };
            }
        }
        unset($pt);
        $updateData['tickets_payload'] = $payload;

        $order->update($updateData);

        if (in_array($statusBaru, ['kedaluwarsa', 'dibatalkan'], true) && $statusSebelumnya === 'pending') {
            foreach ($payload as $pt) {
                foreach (($pt['items'] ?? []) as $it) {
                    if (! empty($it['produk_id']) && ! empty($it['qty'])) {
                        Product::where('id', (int) $it['produk_id'])->increment('stock', (int) $it['qty']);
                    }
                }
            }
        }

        $this->sinkronkanStatusDariOrder($request);
    }

    private function kumpulkanSemuaTiket(?Request $request = null): array
    {
        $tiketSession = session('tiket', []);
        $byKunci = [];

        $user = $request?->user() ?? auth()->user();
        $userId = $user?->id;
        $sessionProfil = session('profil_pelanggan', []);

        $emails = collect([
            $user?->email ?? null,
            $sessionProfil['email'] ?? null,
        ])->map(fn ($e) => is_string($e) ? Str::lower(trim($e)) : '')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $sessionOrderIds = collect($tiketSession)
            ->pluck('order_id')
            ->merge(session('order_ids', []))
            ->push(session('last_order_id'))
            ->map(fn ($id) => is_string($id) ? trim($id) : '')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $ordersQuery = Order::query();
        $hasFilter = (bool) $userId || ! empty($emails) || ! empty($sessionOrderIds);

        if ($hasFilter) {
            $ordersQuery->where(function ($sub) use ($userId, $emails, $sessionOrderIds) {
                $added = false;

                if ($userId) {
                    $sub->where('user_id', $userId);
                    $added = true;

                    if (Schema::hasColumn('orders', 'customer_id')) {
                        $sub->orWhere('customer_id', $userId);
                    }
                }

                if (! empty($emails)) {
                    $emailClause = function ($eq) use ($emails) {
                        foreach ($emails as $idx => $em) {
                            if ($idx === 0) {
                                $eq->whereRaw('LOWER(TRIM(COALESCE(customer_email, ""))) = ?', [$em]);
                            } else {
                                $eq->orWhereRaw('LOWER(TRIM(COALESCE(customer_email, ""))) = ?', [$em]);
                            }
                        }
                    };
                    if ($added) {
                        $sub->orWhere($emailClause);
                    } else {
                        $sub->where($emailClause);
                        $added = true;
                    }
                }

                if (! empty($sessionOrderIds)) {
                    $idClause = function ($iq) use ($sessionOrderIds) {
                        $iq->whereIn('order_id', $sessionOrderIds);
                        if (Schema::hasColumn('orders', 'order_code')) {
                            $iq->orWhereIn('order_code', $sessionOrderIds);
                        }
                    };
                    if ($added) {
                        $sub->orWhere($idClause);
                    } else {
                        $sub->where($idClause);
                    }
                }
            });
        } else {
            $ordersQuery->whereRaw('1 = 0');
        }

        $orders = $ordersQuery->orderByDesc('id')->get();

        $sessionByOrderAndKode = [];
        foreach ($tiketSession as $t) {
            $arr = is_array($t) ? $t : (array) $t;
            $kd = trim((string) ($arr['kode'] ?? ''));
            $oid = trim((string) ($arr['order_id'] ?? ''));
            if ($kd !== '' && $oid !== '') {
                $sessionByOrderAndKode[$oid.'|'.$kd] = $arr;
            }
        }

        $now = Product::currentTime();
        $nowTs = $now->timestamp;

        foreach ($orders as $order) {
            $rawPayload = $order->tickets_payload;
            if (is_array($rawPayload)) {
                $payload = $rawPayload;
            } elseif (is_string($rawPayload) && trim($rawPayload) !== '') {
                $decoded = json_decode($rawPayload, true);
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }
                $payload = is_array($decoded) ? $decoded : [];
            } else {
                $payload = [];
            }

            if (empty($payload)) {
                $payload = [[
                    'kode'        => 'TKT-'.$order->order_id,
                    'order_id'    => $order->order_id,
                    'toko_id'     => (int) ($order->store_id ?? 0),
                    'toko'        => 'Mitra Toko',
                    'alamat'      => '',
                    'items'       => [],
                    'total'       => (int) ($order->total_amount ?? 0),
                    'metode'      => (string) ($order->payment_method ?? 'Midtrans'),
                    'status'      => (string) ($order->status ?? 'pending'),
                    'dibuat'      => $order->created_at?->timestamp ?? $nowTs,
                    'batas_ambil' => ! empty($order->batas_ambil)
                        ? Carbon::parse($order->batas_ambil)->timestamp
                        : ($order->created_at?->timestamp ?? $nowTs) + 7200,
                ]];
            }

            $statusOrder = strtolower(trim((string) $order->status));
            $statusMidtrans = strtolower(trim((string) $order->midtrans_status));
            $statusPayment = strtolower(trim((string) ($order->payment_status ?? '')));

            $sudahBayar = in_array($statusOrder, ['lunas', 'aktif', 'paid', 'settlement', 'capture'], true)
                || in_array($statusMidtrans, ['settlement', 'capture'], true)
                || in_array($statusPayment, ['paid', 'lunas', 'settlement', 'capture'], true);

            $payloadDiubah = false;
            foreach ($payload as &$ptRef) {
                if (! is_array($ptRef)) {
                    $ptRef = (array) $ptRef;
                }
                $stPt = strtolower(trim((string) ($ptRef['status'] ?? 'pending')));
                if ($sudahBayar && ! in_array($stPt, ['aktif', 'lunas', 'selesai', 'kedaluwarsa', 'dibatalkan'], true)) {
                    $ptRef['status'] = 'aktif';
                    $payloadDiubah = true;
                }
            }
            unset($ptRef);

            if ($sudahBayar) {
                $updateOrder = [];
                if ($statusOrder === 'pending' || $statusOrder === '') {
                    $updateOrder['status'] = 'lunas';
                    $statusOrder = 'lunas';
                }
                if ($statusMidtrans === '' || $statusMidtrans === 'pending') {
                    $updateOrder['midtrans_status'] = 'settlement';
                }
                if (Schema::hasColumn('orders', 'payment_status') && $statusPayment !== 'paid') {
                    $updateOrder['payment_status'] = 'paid';
                }
                if (! $order->paid_at && Schema::hasColumn('orders', 'paid_at')) {
                    $updateOrder['paid_at'] = $now;
                }
                if ($payloadDiubah) {
                    $updateOrder['tickets_payload'] = $payload;
                }
                if (! empty($updateOrder)) {
                    $order->forceFill($updateOrder)->save();
                }
            }

            foreach ($payload as $idx => $pt) {
                $itemTiket = is_array($pt) ? $pt : (array) $pt;
                $kode = trim((string) ($itemTiket['kode'] ?? ($order->order_id.'-T'.($idx + 1))));
                if ($kode === '') {
                    $kode = $order->order_id.'-T'.($idx + 1);
                }

                $statusTiket = strtolower(trim((string) ($itemTiket['status'] ?? 'pending')));

                $dibuatTs = ! empty($itemTiket['dibuat'])
                    ? (int) $itemTiket['dibuat']
                    : ($order->created_at?->timestamp ?? $nowTs);

                $batasTs = ! empty($itemTiket['batas_ambil'])
                    ? (int) $itemTiket['batas_ambil']
                    : (! empty($order->batas_ambil) ? Carbon::parse($order->batas_ambil)->timestamp : ($nowTs + 7200));

                $tokoId = (int) ($itemTiket['toko_id'] ?? ($order->store_id ?? 0));
                $tokoNama = (string) ($itemTiket['toko'] ?? 'Mitra Toko');
                $resolvedTokoId = $this->selesaikanTokoIdDariNama($tokoId, $tokoNama);
                $storeModel = $resolvedTokoId > 0 ? Store::find($resolvedTokoId) : null;

                $sudahSelesaiAtauBatal = $statusOrder === 'selesai'
                    || $statusTiket === 'selesai'
                    || in_array($statusOrder, ['dibatalkan', 'cancel', 'canceled', 'deny', 'failure'], true)
                    || in_array($statusTiket, ['dibatalkan', 'cancel', 'canceled', 'deny', 'failure'], true);

                if ($statusOrder === 'selesai' || $statusTiket === 'selesai') {
                    $statusFinal = 'selesai';
                } elseif (in_array($statusOrder, ['dibatalkan', 'cancel', 'canceled', 'deny', 'failure'], true)
                    || in_array($statusTiket, ['dibatalkan', 'cancel', 'canceled', 'deny', 'failure'], true)) {
                    $statusFinal = 'dibatalkan';
                } elseif (in_array($statusOrder, ['kedaluwarsa', 'kadaluwarsa', 'expire', 'expired'], true)
                    || in_array($statusTiket, ['kedaluwarsa', 'kadaluwarsa', 'expire', 'expired'], true)
                    || (! $sudahSelesaiAtauBatal && $batasTs > 0 && $batasTs <= $nowTs)) {
                    $statusFinal = 'kedaluwarsa';
                } elseif ($sudahBayar) {
                    $statusFinal = 'aktif';
                } else {
                    $statusFinal = $statusTiket !== '' ? $statusTiket : 'pending';
                }

                $existing = $sessionByOrderAndKode[$order->order_id.'|'.$kode] ?? [];
                $itemsDariDb = ! empty($itemTiket['items']) ? $itemTiket['items'] : [];
                $itemsFinal = ! empty($itemsDariDb) ? $itemsDariDb : ($existing['items'] ?? []);

                $kunciUnik = 'ord_'.(int) $order->id.'_'.$idx.'_'.$kode;

                $byKunci[$kunciUnik] = array_merge($existing, [
                    'order_db_id' => (int) $order->id,
                    '_item_idx'   => (int) $idx,
                    'kode'        => $kode,
                    'qr_payload'  => $itemTiket['qr_payload'] ?? ($existing['qr_payload'] ?? null),
                    'order_id'    => $itemTiket['order_id'] ?? $order->order_id,
                    'toko_id'     => $resolvedTokoId ?: ($existing['toko_id'] ?? 0),
                    'toko'        => $itemTiket['toko'] ?? ($existing['toko'] ?? ($storeModel?->name ?? 'Mitra Toko')),
                    'alamat'      => $itemTiket['alamat'] ?? ($existing['alamat'] ?? ($storeModel?->address ?? '')),
                    'items'       => $itemsFinal,
                    'total'       => isset($itemTiket['total']) ? (int) $itemTiket['total'] : (int) ($order->total_amount ?? 0),
                    'metode'      => $itemTiket['metode'] ?? ($order->payment_method ?? ($existing['metode'] ?? 'Midtrans')),
                    'status'      => $statusFinal,
                    'dibuat'      => $dibuatTs,
                    'batas_ambil' => $batasTs,
                ]);
            }
        }

        return array_values($byKunci);
    }

    private function sinkronkanStatusDariOrder(?Request $request = null): void
    {
        $tiketGabungan = $this->kumpulkanSemuaTiket($request);
        if (! empty($tiketGabungan)) {
            $ringkasSession = collect($tiketGabungan)
                ->take(-10)
                ->map(function ($t) {
                    $arr = is_array($t) ? $t : (array) $t;
                    unset($arr['qr_payload']);
                    if (! empty($arr['items']) && is_array($arr['items'])) {
                        foreach ($arr['items'] as &$it) {
                            if (is_array($it) && isset($it['foto']) && is_string($it['foto']) && str_starts_with($it['foto'], 'data:image/')) {
                                $it['foto'] = null;
                            }
                        }
                        unset($it);
                    }

                    return $arr;
                })
                ->values()
                ->all();

            session(['tiket' => $ringkasSession]);
        }
    }

    private function normalisasiObjekTiket(mixed $t): object
    {
        $now = Product::currentTime();
        $nowTs = $now->timestamp;
        $obj = (object) $t;
        $obj->dibuat = Carbon::createFromTimestamp((int) ($obj->dibuat ?? $nowTs), $now->getTimezone());
        $obj->batas_ambil = Carbon::createFromTimestamp((int) ($obj->batas_ambil ?? ($nowTs + 7200)), $now->getTimezone());

        $statusSaatIni = strtolower(trim((string) ($obj->status ?? 'aktif')));
        if (in_array($statusSaatIni, ['lunas', 'paid', 'settlement', 'capture'], true)) {
            $statusSaatIni = 'aktif';
        }
        $obj->status = $statusSaatIni !== '' ? $statusSaatIni : 'aktif';

        return $obj;
    }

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
            $arr['produk_id'] = (int) ($arr['produk_id'] ?? ($model?->id ?? 0));
            $arr['slug'] = $arr['slug'] ?? ($model?->slug ?? null);
            $arr['foto'] = $this->normalisasiUrlFoto($fotoKandidat);
            $arr['ikon'] = $arr['ikon'] ?? ($model?->category_icon ?? '🍽️');

            return $arr;
        })->all();
    }

    private function ekstrakFotoToko(Store $store): ?string
    {
        $kandidat = [
            $store->photo_url ?? null,
            $store->photo ?? null,
            $store->foto ?? null,
            $store->logo ?? null,
            $store->avatar ?? null,
        ];

        foreach ($kandidat as $nilai) {
            if (is_array($nilai)) {
                $nilai = $nilai[0] ?? null;
            }
            if (is_string($nilai) && trim($nilai) !== '') {
                $normalized = $this->normalisasiUrlFoto($nilai);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        return null;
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

        if (preg_match('/^data:image\/[^;]+;base64,/i', $clean)) {
            return preg_replace('/\s+/', '', $clean);
        }

        if (preg_match('/^(https?:\/\/|\/)/i', $clean)) {
            return $clean;
        }

        $stripped = ltrim(str_replace('\\', '/', $clean), '/');
        if (Str::startsWith($stripped, 'storage/')) {
            return '/'.$stripped;
        }

        if (Storage::disk('public')->exists($stripped)) {
            return '/storage/'.$stripped;
        }

        return '/'.$stripped;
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

    private function tabelRatingTersedia(): ?string
    {
        foreach (['store_reviews', 'reviews', 'ratings'] as $tabel) {
            if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, 'store_id')) {
                if (Schema::hasColumn($tabel, 'rating') || Schema::hasColumn($tabel, 'stars')) {
                    return $tabel;
                }
            }
        }

        return null;
    }

    private function ringkasanRatingSemuaProduk(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $tabel = $this->tabelRatingTersedia();
        if ($tabel === null) {
            return $cache = ['by_id' => [], 'by_nama_toko' => [], 'by_nama' => []];
        }

        $kolomRating = Schema::hasColumn($tabel, 'rating') ? 'rating' : 'stars';
        $hasItemRatings = Schema::hasColumn($tabel, 'item_ratings');
        $hasPurchasedItems = Schema::hasColumn($tabel, 'purchased_items');

        if (! $hasItemRatings && ! $hasPurchasedItems) {
            return $cache = ['by_id' => [], 'by_nama_toko' => [], 'by_nama' => []];
        }

        $rows = DB::table($tabel)
            ->select('store_id', $kolomRating.' as store_rating', ...array_filter([
                $hasItemRatings ? 'item_ratings' : null,
                $hasPurchasedItems ? 'purchased_items' : null,
            ]))
            ->get();

        $aggId = [];
        $aggNamaToko = [];
        $aggNama = [];

        foreach ($rows as $r) {
            $storeId = (int) ($r->store_id ?? 0);
            $fallbackRating = max(1, min(5, (int) ($r->store_rating ?? 5)));

            $rawJson = $hasItemRatings && ! empty($r->item_ratings)
                ? $r->item_ratings
                : ($hasPurchasedItems && ! empty($r->purchased_items) ? $r->purchased_items : null);

            if (empty($rawJson)) {
                continue;
            }

            $decoded = is_array($rawJson) ? $rawJson : json_decode((string) $rawJson, true);
            if (! is_array($decoded)) {
                continue;
            }

            foreach ($decoded as $it) {
                $arr = is_array($it) ? $it : (array) $it;
                $produkId = (int) ($arr['produk_id'] ?? 0);
                $nama = trim((string) ($arr['nama'] ?? ''));
                $ratingItem = max(1, min(5, (int) ($arr['rating'] ?? $fallbackRating)));

                if ($produkId > 0) {
                    $aggId[$produkId]['sum'] = ($aggId[$produkId]['sum'] ?? 0) + $ratingItem;
                    $aggId[$produkId]['cnt'] = ($aggId[$produkId]['cnt'] ?? 0) + 1;
                }

                if ($nama !== '') {
                    $kunciNama = Str::lower($nama);
                    $aggNama[$kunciNama]['sum'] = ($aggNama[$kunciNama]['sum'] ?? 0) + $ratingItem;
                    $aggNama[$kunciNama]['cnt'] = ($aggNama[$kunciNama]['cnt'] ?? 0) + 1;

                    if ($storeId > 0) {
                        $kunciToko = $storeId.'|'.$kunciNama;
                        $aggNamaToko[$kunciToko]['sum'] = ($aggNamaToko[$kunciToko]['sum'] ?? 0) + $ratingItem;
                        $aggNamaToko[$kunciToko]['cnt'] = ($aggNamaToko[$kunciToko]['cnt'] ?? 0) + 1;
                    }
                }
            }
        }

        $format = fn (array $map) => collect($map)->mapWithKeys(fn ($v, $k) => [
            $k => (object) [
                'rata'   => ($v['cnt'] ?? 0) > 0 ? round($v['sum'] / $v['cnt'], 1) : null,
                'jumlah' => (int) ($v['cnt'] ?? 0),
            ],
        ])->all();

        return $cache = [
            'by_id'        => $format($aggId),
            'by_nama_toko' => $format($aggNamaToko),
            'by_nama'      => $format($aggNama),
        ];
    }

    private function hitungRatingProduk(Product $p): object
    {
        $ringkas = $this->ringkasanRatingSemuaProduk();
        $pid = (int) $p->id;
        $kunciToko = (int) $p->store_id.'|'.Str::lower(trim((string) $p->name));
        $kunciNama = Str::lower(trim((string) $p->name));

        if ($pid > 0 && isset($ringkas['by_id'][$pid])) {
            return $ringkas['by_id'][$pid];
        }
        if (isset($ringkas['by_nama_toko'][$kunciToko])) {
            return $ringkas['by_nama_toko'][$kunciToko];
        }
        if ($kunciNama !== '' && isset($ringkas['by_nama'][$kunciNama])) {
            return $ringkas['by_nama'][$kunciNama];
        }

        return (object) ['rata' => null, 'jumlah' => 0];
    }

    private function ambilUlasanProduk(Product $p): Collection
    {
        $tabel = $this->tabelRatingTersedia();
        if ($tabel === null) {
            return collect();
        }

        $kolomRating = Schema::hasColumn($tabel, 'rating') ? 'rating' : 'stars';
        $hasComment = Schema::hasColumn($tabel, 'comment');
        $hasReviewerName = Schema::hasColumn($tabel, 'reviewer_name');
        $hasItemRatings = Schema::hasColumn($tabel, 'item_ratings');
        $hasPurchasedItems = Schema::hasColumn($tabel, 'purchased_items');
        $hasUserId = Schema::hasColumn($tabel, 'user_id');
        $hasCreatedAt = Schema::hasColumn($tabel, 'created_at');

        if (! $hasItemRatings && ! $hasPurchasedItems) {
            return collect();
        }

        $query = DB::table($tabel)->where('store_id', $p->store_id);
        if ($hasCreatedAt) {
            $query->orderByDesc('created_at');
        }
        $query->orderByDesc('id');

        $rows = $query->limit(30)->get();

        $userNames = collect();
        if ($hasUserId && Schema::hasTable('users') && Schema::hasColumn('users', 'name')) {
            $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
            if (! empty($userIds)) {
                $userNames = DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id');
            }
        }

        $hasil = collect();
        $namaProdukLower = Str::lower(trim((string) $p->name));

        foreach ($rows as $r) {
            $rawJson = $hasItemRatings && ! empty($r->item_ratings)
                ? $r->item_ratings
                : ($hasPurchasedItems && ! empty($r->purchased_items) ? $r->purchased_items : null);

            if (empty($rawJson)) {
                continue;
            }

            $decoded = is_array($rawJson) ? $rawJson : json_decode((string) $rawJson, true);
            if (! is_array($decoded)) {
                continue;
            }

            $itemCocok = null;
            foreach ($decoded as $it) {
                $arr = is_array($it) ? $it : (array) $it;
                $itId = (int) ($arr['produk_id'] ?? 0);
                $itNama = Str::lower(trim((string) ($arr['nama'] ?? '')));

                if (($itId > 0 && $itId === (int) $p->id) || ($itNama !== '' && $itNama === $namaProdukLower)) {
                    $itemCocok = $arr;
                    break;
                }
            }

            if ($itemCocok === null) {
                continue;
            }

            $nama = 'Pelanggan BungkusIn';
            if ($hasReviewerName && ! empty($r->reviewer_name)) {
                $nama = (string) $r->reviewer_name;
            } elseif ($hasUserId && ! empty($r->user_id) && isset($userNames[$r->user_id])) {
                $nama = (string) $userNames[$r->user_id];
            }

            $tanggalTeks = 'Baru saja';
            if (! empty($r->created_at)) {
                try {
                    $tanggalTeks = Carbon::parse($r->created_at)->translatedFormat('d M Y');
                } catch (Throwable) {
                    $tanggalTeks = 'Baru saja';
                }
            }

            $ratingItem = max(1, min(5, (int) ($itemCocok['rating'] ?? ($r->{$kolomRating} ?? 5))));

            $hasil->push((object) [
                'nama'         => $nama,
                'inisial'      => Str::upper(Str::substr(trim($nama), 0, 1) ?: 'P'),
                'rating'       => $ratingItem,
                'comment'      => $hasComment ? trim((string) ($r->comment ?? '')) : '',
                'qty'          => max(1, (int) ($itemCocok['qty'] ?? 1)),
                'tanggal_teks' => $tanggalTeks,
            ]);
        }

        return $hasil->values();
    }

    private function hitungRatingToko(int $storeId): object
    {
        $tabel = $this->tabelRatingTersedia();
        if ($tabel !== null) {
            $kolomRating = Schema::hasColumn($tabel, 'rating') ? 'rating' : 'stars';
            $row = DB::table($tabel)
                ->where('store_id', $storeId)
                ->selectRaw("COUNT(*) as jml, AVG($kolomRating) as rata")
                ->first();

            $jml = (int) ($row->jml ?? 0);

            if ($jml > 0) {
                return (object) [
                    'rata'   => round((float) $row->rata, 1),
                    'jumlah' => $jml,
                ];
            }
        }

        return (object) ['rata' => null, 'jumlah' => 0];
    }

    private function ambilUlasanPenggunaByTiket(Request $request): Collection
    {
        $user = $request->user();
        $tabel = $this->tabelRatingTersedia();

        if (! $user || $tabel === null || ! Schema::hasColumn($tabel, 'user_id')) {
            return collect();
        }

        $kolomRating = Schema::hasColumn($tabel, 'rating') ? 'rating' : 'stars';
        $hasTicketCode = Schema::hasColumn($tabel, 'ticket_code');
        $hasOrderCode = Schema::hasColumn($tabel, 'order_code');
        $hasComment = Schema::hasColumn($tabel, 'comment');
        $hasCreatedAt = Schema::hasColumn($tabel, 'created_at');
        $hasItemRatings = Schema::hasColumn($tabel, 'item_ratings');
        $hasPurchasedItems = Schema::hasColumn($tabel, 'purchased_items');

        if (! $hasTicketCode) {
            return collect();
        }

        $rows = DB::table($tabel)
            ->where('user_id', $user->id)
            ->whereNotNull('ticket_code')
            ->get();

        $peta = collect();

        foreach ($rows as $r) {
            $kode = Str::upper(trim((string) ($r->ticket_code ?? '')));
            if ($kode === '') {
                continue;
            }

            $tanggal = '';
            if ($hasCreatedAt && ! empty($r->created_at)) {
                try {
                    $tanggal = Carbon::parse($r->created_at)->translatedFormat('d M Y');
                } catch (Throwable) {
                    $tanggal = '';
                }
            }

            $itemRatings = [];
            $sumberItem = $hasItemRatings && ! empty($r->item_ratings)
                ? $r->item_ratings
                : ($hasPurchasedItems && ! empty($r->purchased_items) ? $r->purchased_items : null);

            if (! empty($sumberItem)) {
                $decoded = is_array($sumberItem) ? $sumberItem : json_decode((string) $sumberItem, true);
                if (is_array($decoded)) {
                    $itemRatings = $decoded;
                }
            }

            $ulasanObj = (object) [
                'rating'       => max(1, min(5, (int) ($r->{$kolomRating} ?? 5))),
                'comment'      => $hasComment ? trim((string) ($r->comment ?? '')) : '',
                'tanggal'      => $tanggal,
                'item_ratings' => $itemRatings,
            ];

            $orderCodeRow = ($hasOrderCode && ! empty($r->order_code))
                ? trim((string) $r->order_code)
                : '';

            if ($orderCodeRow !== '') {
                $peta->put($orderCodeRow.'|'.$kode, $ulasanObj);
            }
            $peta->put($kode, $ulasanObj);
        }

        return $peta;
    }

    private function ambilUlasanToko(int $storeId): Collection
    {
        $tabel = $this->tabelRatingTersedia();
        if ($tabel !== null) {
            $kolomRating = Schema::hasColumn($tabel, 'rating') ? 'rating' : 'stars';
            $hasComment = Schema::hasColumn($tabel, 'comment');
            $hasReviewerName = Schema::hasColumn($tabel, 'reviewer_name');
            $hasPurchasedItems = Schema::hasColumn($tabel, 'purchased_items');
            $hasUserId = Schema::hasColumn($tabel, 'user_id');
            $hasCreatedAt = Schema::hasColumn($tabel, 'created_at');

            $query = DB::table($tabel)->where('store_id', $storeId);
            if ($hasCreatedAt) {
                $query->orderByDesc('created_at');
            }
            $query->orderByDesc('id');

            $rows = $query->limit(20)->get();

            $userNames = collect();
            if ($hasUserId && Schema::hasTable('users') && Schema::hasColumn('users', 'name')) {
                $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
                if (! empty($userIds)) {
                    $userNames = DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id');
                }
            }

            if ($rows->isNotEmpty()) {
                return $rows->map(function ($r) use ($kolomRating, $hasComment, $hasReviewerName, $hasPurchasedItems, $hasUserId, $userNames) {
                    $nama = 'Pelanggan BungkusIn';
                    if ($hasReviewerName && ! empty($r->reviewer_name)) {
                        $nama = (string) $r->reviewer_name;
                    } elseif ($hasUserId && ! empty($r->user_id) && isset($userNames[$r->user_id])) {
                        $nama = (string) $userNames[$r->user_id];
                    }

                    $tanggalTeks = 'Baru saja';
                    if (! empty($r->created_at)) {
                        try {
                            $tanggalTeks = Carbon::parse($r->created_at)->translatedFormat('d M Y');
                        } catch (Throwable) {
                            $tanggalTeks = 'Baru saja';
                        }
                    }

                    $itemsDibeli = [];
                    if ($hasPurchasedItems && ! empty($r->purchased_items)) {
                        $decoded = is_array($r->purchased_items)
                            ? $r->purchased_items
                            : json_decode((string) $r->purchased_items, true);

                        if (is_array($decoded)) {
                            $itemsDibeli = collect($decoded)->map(function ($it) {
                                if (is_array($it)) {
                                    $namaPaket = trim((string) ($it['nama'] ?? 'Paket'));
                                    $qty = max(1, (int) ($it['qty'] ?? 1));
                                    $ratingTag = isset($it['rating']) ? ' · '.max(1, min(5, (int) $it['rating'])).'★' : '';

                                    return "{$namaPaket} ×{$qty}{$ratingTag}";
                                }

                                return trim((string) $it);
                            })->filter()->values()->all();
                        }
                    }

                    return (object) [
                        'nama'            => $nama,
                        'inisial'         => Str::upper(Str::substr(trim($nama), 0, 1) ?: 'P'),
                        'rating'          => max(1, min(5, (int) ($r->{$kolomRating} ?? 5))),
                        'comment'         => $hasComment ? trim((string) ($r->comment ?? '')) : '',
                        'purchased_items' => $itemsDibeli,
                        'tanggal_teks'    => $tanggalTeks,
                    ];
                })->values();
            }
        }

        return collect();
    }

    private function tampil(Product $p, ?float $jarakKm = null): object
    {
        $now = Product::currentTime();
        $toko  = $p->store;
        $batasEfektif = $p->effectivePickupDeadline($now);
        $menit = $batasEfektif
            ? max(0, intdiv($batasEfektif->timestamp - $now->timestamp, 60))
            : 0;
        $stokAsli = max(0, (int) ($p->stock ?? $p->stok ?? 0));
        $ratingProduk = $this->hitungRatingProduk($p);
        $bukaEfektif = (bool) (($toko?->is_open ?? false) && ($toko?->verification_status === 'approved') && ($toko ? $this->tokoMasihBukaUntukOrder($toko, $now) : false));
        $fotoToko = $toko ? $this->ekstrakFotoToko($toko) : null;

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
                'foto'   => $fotoToko,
                'buka'   => $bukaEfektif,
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
            'stok'          => $stokAsli,
            'stok_efektif'  => $stokAsli,
            'batas_ambil'   => $batasEfektif,
            'menit'         => $menit,
            'sisa_badge'    => $menit >= 60 ? 'Sisa '.intdiv($menit, 60).' Jam' : "Sisa {$menit} Mnt",
            'jarak_km'      => $jarakKm,
            'jarak_teks'    => $jarakKm !== null ? number_format($jarakKm, 1, ',', '.').' km' : null,
            'rating'        => $ratingProduk->rata,
            'jml_ulasan'    => $ratingProduk->jumlah,
        ];
    }

    private function kategoriDenganJumlah(): Collection
    {
        $jumlah = $this->produkTersediaSaatIni()->groupBy('category')->map->count();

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
        $waktuCek = Product::currentTime();

        return collect($cart)->map(function ($qty, $id) use ($produk, $waktuCek) {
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
                        'rating'       => null,
                        'jml_ulasan'   => 0,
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
            $waktuMasihAda = $this->tokoMasihBukaUntukOrder($model->store, $waktuCek)
                && (($model->effectivePickupDeadline($waktuCek)?->gt($waktuCek)) ?? true);
            $stokCukup = (bool) $model->is_active && (int) $model->stock > 0 && $qtyInt <= (int) $model->stock;

            $tersedia = $tokoSiap && $waktuMasihAda && $stokCukup;

            $alasan = 'Produk tidak tersedia';
            if (! $tersedia) {
                if (! $model->is_active || (int) $model->stock <= 0) {
                    $alasan = 'Produk tidak tersedia (stok habis atau nonaktif)';
                } elseif ($qtyInt > (int) $model->stock) {
                    $alasan = 'Produk tidak tersedia (stok tersisa '.(int) $model->stock.' porsi)';
                } elseif (! $waktuMasihAda) {
                    $alasan = 'Produk tidak tersedia (batas jam operasional toko telah berakhir)';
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