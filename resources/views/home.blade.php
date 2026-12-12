@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
<div style="padding-bottom: 2.5rem;">
    {{-- ====== HERO DENGAN FOTO REAL MAKANAN ====== --}}
    <section class="relative overflow-hidden rounded-3xl shadow-sm" style="background-color: #1c1612;">
        <img src="{{ asset('images/hero-food.jpg') }}"
             alt="Aneka hidangan makanan surplus"
             class="absolute inset-0 h-full w-full object-cover object-center">

        <div class="absolute inset-0"
             style="background: linear-gradient(90deg, rgba(24, 18, 14, 0.94) 0%, rgba(24, 18, 14, 0.82) 55%, rgba(24, 18, 14, 0.25) 100%);">
        </div>

        <div class="relative z-10 p-7 sm:p-10 lg:p-12">
            <div class="max-w-xl">
                <p class="inline-flex items-center rounded-full px-3.5 py-1 text-xs font-bold tracking-wide"
                   style="background-color: rgba(234, 88, 12, 0.92); color: #ffffff;">
                    Gerakan Anti Food Waste
                </p>

                <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight sm:text-5xl"
                    style="color: #ffffff;">
                    Selamatkan Makanan Enak, Hemat Hingga 100%.
                </h1>

                <p class="mt-4 max-w-lg text-base leading-relaxed"
                   style="color: #f5f5f4;">
                    Bantu berbagai mitra kuliner mengurangi sampah makanan. Pesan paket surplus lewat aplikasi, lalu ambil sendiri di toko dengan <em class="font-semibold" style="color: #ffffff;">self pick-up</em> — cukup tunjukkan kode tiket.
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('katalog.index') }}"
                       class="inline-flex min-h-12 items-center rounded-full bg-orange-600 px-7 py-3 font-medium shadow-sm transition hover:bg-orange-500"
                       style="color: #ffffff;">
                        Cari Makanan Terdekat
                    </a>
                    <a href="{{ route('bantuan.index') }}#cara-kerja"
                       class="inline-flex min-h-12 items-center rounded-full bg-white px-7 py-3 font-medium shadow-sm transition hover:bg-stone-50"
                       style="color: #1c1917;">
                        Cara Kerja
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== 4 KEUNGGULAN (DI ATAS REKOMENDASI MAKANAN DI SEKITAR ANDA) ====== --}}
    <section style="margin-top: 1.5rem; gap: 1rem;" class="grid sm:grid-cols-2 lg:grid-cols-4" aria-label="Keunggulan BungkusIn">
        @foreach ([
            ['pin', 'Lokasi Terdekat', 'Mitra kuliner sekitar'],
            ['percent', 'Diskon s/d 100%', 'Hemat setiap hari'],
            ['shield', 'Jaminan Layak', 'Kualitas terjaga'],
            ['clipboard', 'Pick-Up Mudah', 'Tunjukkan kode tiket'],
        ] as [$ikon, $judul, $isi])
            <div class="flex h-full items-center gap-4 rounded-3xl bg-white p-4 shadow-sm">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-orange-50 text-orange-600">
                    <x-ikon :nama="$ikon" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-sm font-bold text-stone-900">{{ $judul }}</p>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $isi }}</p>
                </div>
            </div>
        @endforeach
    </section>

    {{-- ====== REKOMENDASI TERDEKAT (MAKSIMAL RADIUS 5 KM SAAT LOKASI AKTIF) ====== --}}
    @php
        $radiusRekomendasi = min(5, max(1, (int) ($radiusKm ?? 5)));
    @endphp
    @if (!empty($lokasiAktif))
        <section style="margin-top: 1.5rem;" class="rounded-3xl border border-orange-200 bg-[#FFFBF5] p-5 shadow-xs sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-orange-100 px-2.5 py-0.5 text-[11px] font-bold text-orange-800">
                        <span aria-hidden="true">📍</span>
                        <span>{{ !empty($lokasiLabel) ? $lokasiLabel : 'Saran Terdekat (Maks. '.$radiusRekomendasi.' km)' }}</span>
                    </span>
                    <h2 class="mt-2 text-2xl font-bold text-stone-900">Rekomendasi Makanan di Sekitar Anda</h2>
                    <p class="mt-0.5 text-sm text-stone-600">
                        Maksimal radius {{ $radiusRekomendasi }} km, diurutkan dari jarak toko terdekat dari lokasi Anda saat ini.
                    </p>
                </div>
                <a href="{{ route('katalog.index', ['lat' => $lat, 'lng' => $lng, 'radius' => $radiusRekomendasi, 'urut' => 'terdekat']) }}"
                   class="text-sm font-bold text-orange-600 hover:text-orange-700">
                    Lihat di katalog →
                </a>
            </div>

            @if (!empty($rekomendasiTerdekat) && $rekomendasiTerdekat->isNotEmpty())
                <div style="margin-top: 1rem; gap: 1rem;" class="grid sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($rekomendasiTerdekat as $p)
                        <div class="produk-nama-tebal relative h-full"
                             @if (!empty($p->jarak_teks)) data-jarak-toko="📍 {{ $p->jarak_teks }}" @endif>
                            <x-produk-card :p="$p" />
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-2xl bg-white p-4 text-sm text-stone-600">
                    Belum ada paket makanan aktif dalam radius maksimal {{ $radiusRekomendasi }} km dari titik koordinat Anda saat ini.
                </p>
            @endif
        </section>
    @endif

    {{-- ====== KATEGORI SISA HARIAN ====== --}}
    @php
        $fotoKategori = [
            'roti-pastry'      => 'images/kategori/roti-pastry.jpg',
            'roti-dan-pastry'  => 'images/kategori/roti-pastry.jpg',
            'kafe-minuman'     => 'images/kategori/kafe-minuman.jpg',
            'kafe-dan-minuman' => 'images/kategori/kafe-minuman.jpg',
            'kue-cake'         => 'images/kategori/kue-cake.jpg',
            'kue-dan-cake'     => 'images/kategori/kue-cake.jpg',
            'makanan-berat'    => 'images/kategori/makanan-berat.jpg',
            'paket-misteri'    => 'images/kategori/paket-misteri.jpg',
        ];
    @endphp
    <section style="margin-top: 2.25rem; padding-top: 1.75rem; border-top: 1px solid rgba(214, 211, 209, 0.5);">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Kategori Sisa Harian</h2>
                <p class="mt-0.5 text-sm text-stone-500">Pilih jenis makanan surplus yang Anda inginkan.</p>
            </div>
            <a href="{{ route('kategori.index') }}" class="shrink-0 text-sm font-medium text-orange-600 hover:text-orange-700">Lihat semua →</a>
        </div>

        <div style="margin-top: 1rem; gap: 1rem;" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($kategori as $k)
                @php
                    $pathDb = $k->foto ?? ($k->gambar ?? null);
                    $pathMapping = $fotoKategori[$k->slug] ?? null;
                    $srcFoto = null;

                    if (!empty($pathDb)) {
                        $srcFoto = \Illuminate\Support\Str::startsWith($pathDb, ['http://', 'https://', '/'])
                            ? $pathDb
                            : asset($pathDb);
                    } elseif (!empty($pathMapping) && file_exists(public_path($pathMapping))) {
                        $srcFoto = asset($pathMapping);
                    }
                @endphp

                <a href="{{ route('katalog.index', ['kategori' => $k->slug]) }}"
                   class="group flex h-full flex-col items-center rounded-3xl bg-white p-5 text-center shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <span class="grid h-20 w-20 overflow-hidden place-items-center rounded-2xl bg-[#FAF3E8] transition group-hover:bg-orange-50">
                        @if ($srcFoto)
                            <img src="{{ $srcFoto }}"
                                 alt="{{ $k->nama }}"
                                 class="h-full w-full object-cover object-center transition duration-300 group-hover:scale-105">
                        @else
                            <x-kategori-ikon :slug="$k->slug" class="h-14 w-14" />
                        @endif
                    </span>
                    <span class="mt-3 text-sm font-bold text-stone-900 sm:text-base">{{ $k->nama }}</span>
                    <span class="mt-0.5 text-xs text-stone-500">{{ $k->jumlah }} paket tersedia</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ====== FILTER CEPAT PENGAMBILAN ====== --}}
    <section style="margin-top: 2.25rem; padding-top: 1.75rem; border-top: 1px solid rgba(214, 211, 209, 0.5);">
        <div>
            <h2 class="text-2xl font-bold text-stone-900">Filter Cepat Pengambilan</h2>
            <p class="mt-0.5 text-sm text-stone-500">Pilih jadwal pick-up atau temukan paket berbagi gratis hari ini.</p>
        </div>

        <div style="margin-top: 1rem; gap: 1rem;" class="grid sm:grid-cols-3">
            <a href="{{ route('katalog.index', ['waktu' => 'sore', 'urut' => 'berakhir']) }}"
               class="group flex h-full items-center justify-between gap-4 rounded-3xl bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    <span class="inline-block rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold text-amber-800">Sesi Sore</span>
                    <p class="mt-2.5 text-base font-bold text-stone-900 group-hover:text-orange-600">Ambil Sebelum 18.00</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-stone-500">Camilan sore &amp; pulang kerja awal</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-stone-100 text-sm font-bold text-stone-500 transition group-hover:bg-orange-600 group-hover:text-white">→</span>
            </a>

            <a href="{{ route('katalog.index', ['waktu' => 'malam', 'urut' => 'berakhir']) }}"
               class="group flex h-full items-center justify-between gap-4 rounded-3xl bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    <span class="inline-block rounded-full bg-stone-100 px-3 py-0.5 text-xs font-bold text-stone-700">Sesi Malam</span>
                    <p class="mt-2.5 text-base font-bold text-stone-900 group-hover:text-orange-600">Ambil 18.00 – Tutup</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-stone-500">Diskon maksimal jelang toko tutup</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-stone-100 text-sm font-bold text-stone-500 transition group-hover:bg-orange-600 group-hover:text-white">→</span>
            </a>

            <a href="{{ route('katalog.index', ['diskon' => 100]) }}"
               class="group flex h-full items-center justify-between gap-4 rounded-3xl bg-[#EEF6F0] p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    <span class="inline-block rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">Diskon 100%</span>
                    <p class="mt-2.5 text-base font-bold text-stone-900 group-hover:text-emerald-800">Paket Gratis (Rp 0)</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-stone-600">
                        {{ (isset($paketGratis) && $paketGratis->isNotEmpty()) ? $paketGratis->count().' paket gratis tersedia' : 'Berbagi makanan layak konsumsi' }}
                    </p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white text-sm font-bold text-emerald-700 transition group-hover:bg-[#1B5E3A] group-hover:text-white">→</span>
            </a>
        </div>
    </section>

    {{-- ====== PAKET GRATIS AKTIF (HANYA TAMPIL JIKA ADA PRODUK DISKON 100%) ====== --}}
    @if (isset($paketGratis) && $paketGratis->isNotEmpty())
        <section style="margin-top: 2.25rem; padding-top: 1.75rem; border-top: 1px solid rgba(214, 211, 209, 0.5);">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-stone-900">Paket Gratis Hari Ini (Rp 0)</h2>
                    <p class="mt-0.5 text-sm text-stone-500">Klaim segera sebelum stok habis.</p>
                </div>
                <a href="{{ route('katalog.index', ['diskon' => 100]) }}" class="shrink-0 text-sm font-medium text-emerald-700 hover:text-emerald-800">Lihat semua →</a>
            </div>

            <div style="margin-top: 1rem; gap: 1rem;" class="grid sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($paketGratis as $p)
                    <div class="produk-nama-tebal relative h-full"
                         @if (!empty($p->jarak_teks)) data-jarak-toko="📍 {{ $p->jarak_teks }}" @endif>
                        <x-produk-card :p="$p" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ====== MAKANAN SIAP DISELAMATKAN ====== --}}
    <section style="margin-top: 2.25rem; padding-top: 1.75rem; border-top: 1px solid rgba(214, 211, 209, 0.5);">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Makanan Siap Diselamatkan</h2>
                <p class="mt-0.5 text-sm text-stone-500">
                    {{ !empty($lokasiAktif) ? 'Diurutkan dari jarak lokasi terdekat ke Anda.' : 'Diurutkan dari batas waktu pengambilan paling dekat.' }}
                </p>
            </div>
            <a href="{{ route('katalog.index', ['urut' => !empty($lokasiAktif) ? 'terdekat' : 'berakhir']) }}" class="shrink-0 text-sm font-medium text-orange-600 hover:text-orange-700">Lihat katalog →</a>
        </div>

        @if ($unggulan->isNotEmpty())
            <div style="margin-top: 1rem; gap: 1rem;" class="grid sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($unggulan as $p)
                    <div class="produk-nama-tebal relative h-full"
                         @if (!empty($p->jarak_teks)) data-jarak-toko="📍 {{ $p->jarak_teks }}" @endif>
                        <x-produk-card :p="$p" />
                    </div>
                @endforeach
            </div>
        @else
            <div style="margin-top: 1rem;" class="rounded-3xl bg-white p-8 text-center shadow-sm">
                <p class="text-base font-bold text-stone-900">Belum ada paket surplus yang sedang tayang</p>
                <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-stone-500">
                    Mitra toko biasanya mulai menambahkan stok makanan sisa harian menjelang sore atau jam tutup toko.
                </p>
                <a href="{{ route('katalog.index') }}"
                   class="mt-5 inline-flex items-center rounded-full bg-orange-50 px-5 py-2.5 text-sm font-bold text-orange-700 transition hover:bg-orange-100">
                    Buka Halaman Katalog →
                </a>
            </div>
        @endif
    </section>

    {{-- ====== TOKO MITRA BUKA SEKARANG ====== --}}
    @if (isset($tokoBuka) && $tokoBuka->isNotEmpty())
        @php
            $daftarFavoritHome = collect($favoritIds ?? session('favorit_toko', []))
                ->map(fn ($id) => (string) $id)
                ->all();
        @endphp
        <section style="margin-top: 2.25rem; padding-top: 1.75rem; border-top: 1px solid rgba(214, 211, 209, 0.5);">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-stone-900">Toko Mitra Buka Sekarang</h2>
                    <p class="mt-0.5 text-sm text-stone-500">Pilih toko untuk melihat detail profil, rating, dan seluruh menu surplus yang tersedia.</p>
                </div>
                <a href="{{ route('favorit.index') }}" class="shrink-0 text-sm font-medium text-orange-600 hover:text-orange-700">Semua toko →</a>
            </div>

            <div style="margin-top: 1rem; gap: 1rem;" class="grid sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tokoBuka as $t)
                    @php
                        $jamBuka = $t->jam_buka ?? ($t->buka_jam ?? '08:00');
                        $jamTutup = $t->jam_tutup ?? ($t->tutup_jam ?? '21:00');
                        $teksJamBuka = !empty($t->jam_operasional) ? $t->jam_operasional : "{$jamBuka} – {$jamTutup} WIB";

                        $ratingToko = data_get($t, 'rating', data_get($t, 'avg_rating', data_get($t, 'rating_rata_rata')));
                        $jumlahUlasanToko = data_get(
                            $t,
                            'jml_ulasan',
                            data_get($t, 'ulasan_count', data_get($t, 'reviews_count', data_get($t, 'total_ulasan', 0)))
                        );

                        if (is_null($ratingToko) && class_exists(\Illuminate\Support\Facades\Schema::class)) {
                            $tabelReview = collect(['reviews', 'ulasan', 'store_reviews', 'ratings'])
                                ->first(fn ($tb) => \Illuminate\Support\Facades\Schema::hasTable($tb));
                            if ($tabelReview) {
                                $kolomToko = collect(['store_id', 'toko_id', 'mitra_id'])
                                    ->first(fn ($col) => \Illuminate\Support\Facades\Schema::hasColumn($tabelReview, $col));
                                $kolomRating = collect(['rating', 'nilai', 'bintang', 'skor'])
                                    ->first(fn ($col) => \Illuminate\Support\Facades\Schema::hasColumn($tabelReview, $col));
                                if ($kolomToko && $kolomRating) {
                                    $stat = \Illuminate\Support\Facades\DB::table($tabelReview)
                                        ->where($kolomToko, $t->id)
                                        ->selectRaw("AVG({$kolomRating}) as avg_r, COUNT(*) as cnt_r")
                                        ->first();
                                    if ($stat && (int) $stat->cnt_r > 0) {
                                        $ratingToko = (float) $stat->avg_r;
                                        $jumlahUlasanToko = (int) $stat->cnt_r;
                                    }
                                }
                            }
                        }

                        $isFavToko = (bool) (
                            data_get($t, 'is_favorit')
                            ?? data_get($t, 'favorit')
                            ?? in_array((string) $t->id, $daftarFavoritHome, true)
                        );
                    @endphp

                    <article class="flex h-full flex-col justify-between rounded-3xl bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-4">
                                <div style="width: 92px; height: 92px;" class="shrink-0 overflow-hidden rounded-full border border-stone-200 bg-orange-50 shadow-sm">
                                    @if (!empty($t->foto))
                                        <img src="{{ $t->foto }}"
                                             alt="{{ $t->nama }}"
                                             class="h-full w-full rounded-full object-cover">
                                    @else
                                        <span class="grid h-full w-full place-items-center text-lg font-black text-orange-700">
                                            {{ Str::upper(Str::substr($t->nama, 0, 2)) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span style="display: inline-flex; align-items: center;" class="rounded-full border border-emerald-200 bg-emerald-100 px-3 py-0.5 text-xs font-extrabold tracking-wider text-emerald-800">
                                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background-color: #059669; margin-right: 6px; flex-shrink: 0;" aria-hidden="true"></span>
                                            <span>BUKA</span>
                                        </span>

                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-950">
                                            <span class="text-amber-600" aria-hidden="true">★</span>
                                            @if (!is_null($ratingToko) && is_numeric($ratingToko) && (float) $ratingToko > 0)
                                                <span>{{ number_format((float) $ratingToko, 1) }}</span>
                                                <span class="font-semibold text-amber-900">({{ (int) $jumlahUlasanToko }})</span>
                                            @else
                                                <span class="font-semibold text-amber-900">Belum ada rating</span>
                                            @endif
                                        </span>
                                    </div>

                                    <h3 class="mt-1.5 truncate text-lg font-black tracking-tight text-stone-900 sm:text-xl">
                                        <a href="{{ route('toko.show', $t->id) }}" class="transition hover:text-orange-600 hover:underline">
                                            {{ $t->nama }}
                                        </a>
                                    </h3>

                                    <p class="mt-1 flex items-start gap-1.5 text-xs leading-relaxed text-stone-600">
                                        <span class="shrink-0 leading-relaxed" aria-hidden="true">📍</span>
                                        <span class="line-clamp-2">{{ $t->alamat ?: 'Mitra toko terverifikasi' }}</span>
                                    </p>

                                    <p class="mt-1 flex items-center gap-1.5 text-xs font-medium text-stone-700">
                                        <span class="shrink-0" aria-hidden="true">🕒</span>
                                        <span>Jam buka: <strong class="font-bold text-stone-900">{{ $teksJamBuka }}</strong></span>
                                    </p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('favorit.toggle') }}" class="shrink-0" onsubmit="return toggleFavoritTokoCard(this, event);">
                                @csrf
                                <input type="hidden" name="toko" value="{{ $t->id }}">
                                <button type="submit"
                                        data-fav-aktif="{{ $isFavToko ? '1' : '0' }}"
                                        aria-label="{{ $isFavToko ? 'Hapus '.$t->nama.' dari favorit' : 'Tambah '.$t->nama.' ke favorit' }}"
                                        aria-pressed="{{ $isFavToko ? 'true' : 'false' }}"
                                        title="{{ $isFavToko ? 'Tersimpan di Toko Favorit' : 'Tambahkan ke Toko Favorit' }}"
                                        style="background-color: #fef2f2; border: 1px solid #fecaca; color: #ef4444;"
                                        class="btn-favorit-toko grid h-10 w-10 shrink-0 cursor-pointer place-items-center rounded-full shadow-2xs transition hover:scale-105 hover:brightness-95 active:scale-95">
                                    <svg viewBox="0 0 24 24"
                                         class="h-5 w-5 transition-transform duration-150"
                                         fill="{{ $isFavToko ? '#ef4444' : 'none' }}"
                                         stroke="#ef4444"
                                         stroke-width="2"
                                         aria-hidden="true">
                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                    </svg>
                                </button>
                            </form>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3 text-xs">
                            <span class="font-bold text-stone-700">{{ $t->paket }} paket tersedia</span>
                            @if (!empty($t->jarak_teks))
                                <span class="font-bold text-orange-700">📍 {{ $t->jarak_teks }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>

@push('scripts')
<script>
    function setTampilanHatiToko(btn, aktif) {
        if (!btn) return;
        const isAktif = Boolean(aktif);
        btn.dataset.favAktif = isAktif ? '1' : '0';
        btn.setAttribute('aria-pressed', isAktif ? 'true' : 'false');
        btn.style.backgroundColor = '#fef2f2';
        btn.style.border = '1px solid #fecaca';
        btn.style.color = '#ef4444';

        const svg = btn.querySelector('svg');
        if (svg) {
            svg.setAttribute('fill', isAktif ? '#ef4444' : 'none');
            svg.setAttribute('stroke', '#ef4444');
        }
    }

    async function toggleFavoritTokoCard(form, event) {
        if (!form) return true;
        const btn = form.querySelector('.btn-favorit-toko');
        if (!btn || btn.dataset.proses === '1') {
            if (event) event.preventDefault();
            return false;
        }

        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        const statusSemula = btn.dataset.favAktif === '1';
        const targetAktif = !statusSemula;
        btn.dataset.proses = '1';
        setTampilanHatiToko(btn, targetAktif);

        const formData = new FormData(form);
        const csrfToken = form.querySelector('input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
                credentials: 'same-origin',
            });

            if (res.status === 401 || res.redirected) {
                window.location.href = res.url || '/login';
                return false;
            }

            if (!res.ok) {
                throw new Error('Respon server tidak valid');
            }

            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                const data = await res.json();
                if (typeof data.favorit === 'boolean') {
                    setTampilanHatiToko(btn, data.favorit);
                } else if (typeof data.is_favorit === 'boolean') {
                    setTampilanHatiToko(btn, data.is_favorit);
                } else if (typeof data.aktif === 'boolean') {
                    setTampilanHatiToko(btn, data.aktif);
                }
            }
        } catch (err) {
            setTampilanHatiToko(btn, statusSemula);
        } finally {
            btn.dataset.proses = '0';
        }

        return false;
    }
</script>
@endpush

<style>
    .produk-nama-tebal {
        position: relative !important;
    }

    .produk-nama-tebal > article {
        position: relative !important;
        height: 100% !important;
        overflow: visible !important;
    }

    /* Diturunkan ke bawah agar pas sejajar baris nama toko di sisi kanan card */
    .produk-nama-tebal[data-jarak-toko]::after {
        content: attr(data-jarak-toko);
        position: absolute;
        top: 224px;
        right: 12px;
        z-index: 30;
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 9999px;
        background-color: #ffedd5;
        color: #9a3412;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        pointer-events: none;
    }

    .produk-nama-tebal h3,
    .produk-nama-tebal h3 a,
    .produk-nama-tebal h2,
    .produk-nama-tebal h2 a,
    .produk-nama-tebal p.font-bold,
    .produk-nama-tebal a.font-bold,
    .produk-nama-tebal [data-produk-nama] {
        font-weight: 900 !important;
        font-size: 21px !important;
        line-height: 1.25 !important;
        letter-spacing: -0.025em !important;
        color: #0c0a09 !important;
        transition: color 150ms ease !important;
    }

    .produk-nama-tebal article:hover h3,
    .produk-nama-tebal article:hover h3 a,
    .produk-nama-tebal article:hover h2,
    .produk-nama-tebal article:hover h2 a,
    .produk-nama-tebal article:hover p.font-bold,
    .produk-nama-tebal article:hover a.font-bold,
    .produk-nama-tebal article:hover [data-produk-nama] {
        color: #ea580c !important;
    }
</style>
@endsection