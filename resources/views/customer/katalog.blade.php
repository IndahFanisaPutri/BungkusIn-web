@extends('layouts.app')
@section('title', 'Katalog Sisa')

@section('content')
    @php
        $isTerdekatKategori = ($filter['kategori'] ?? '') === 'terdekat';
        $urlSemua = route('katalog.index', ['urut' => 'semua']);
        $url = fn (array $ubah) => route('katalog.index', array_filter(array_merge($filter, $ubah), fn ($v) => $v !== null && $v !== ''));
        $urlTerdekat = $url(['kategori' => 'terdekat', 'urut' => 'terdekat']);
        $chip = fn (bool $aktif) => 'inline-flex min-h-10 items-center rounded-full border px-4 py-2 text-sm font-medium shadow-sm transition '
            .($aktif ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600');
    @endphp

    <div class="mb-3">
        <a href="{{ route('home') }}"
           onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
           style="background-color: #fff3e6; color: #c2410c; border: 1px solid #fed7aa; font-weight: 900; letter-spacing: -0.01em;"
           class="inline-flex min-h-8 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs shadow-xs transition hover:brightness-95">
            <span aria-hidden="true">←</span>
            <span>Kembali</span>
        </a>
    </div>

    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold text-stone-900">Katalog Sisa Hari Ini</h1>
        <p class="text-stone-500">Paket makanan surplus dari berbagai mitra kuliner di sekitar Anda. Besaran diskon bervariasi sesuai penawaran masing-masing penjual.</p>
    </div>

    {{-- ====== FILTER ====== --}}
    <section class="mt-5 space-y-4 rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('katalog.index') }}" class="flex flex-col gap-3 sm:flex-row">
            @foreach (['kategori', 'toko', 'diskon', 'lat', 'lng', 'radius'] as $k)
                @if (($filter[$k] ?? '') !== '') <input type="hidden" name="{{ $k }}" value="{{ $filter[$k] }}"> @endif
            @endforeach
            @if ($urut !== 'terbaru') <input type="hidden" name="urut" value="{{ $urut }}"> @endif

            <div class="relative flex-1">
                <x-ikon nama="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                <label for="q-katalog" class="sr-only">Cari produk</label>
                <input id="q-katalog" type="search" name="q" value="{{ $q }}" placeholder="Cari nama makanan, toko, atau kategori..."
                       class="w-full rounded-full bg-[#F5F2EB] py-3 pl-11 pr-4 text-sm placeholder:text-stone-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/20">
            </div>
            <button class="rounded-full bg-orange-600 px-7 py-3 text-sm font-medium text-white shadow-sm transition hover:bg-orange-700">Cari</button>
        </form>

        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-wide text-stone-500">Kategori</p>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $url(['kategori' => '', 'urut' => ($filter['kategori'] ?? '') === 'terdekat' ? 'terbaru' : $urut]) }}"
                   class="{{ $chip(($filter['kategori'] ?? '') === '') }}">
                    Semua
                </a>

                <a href="{{ $urlTerdekat }}"
                   id="btn-kategori-terdekat"
                   data-fallback-url="{{ $urlTerdekat }}"
                   data-has-coords="{{ (!empty($filter['lat']) && !empty($filter['lng'])) ? '1' : '0' }}"
                   onclick="return handleKategoriTerdekatClick(event, this)"
                   class="{{ $chip($isTerdekatKategori) }}">
                    Terdekat
                </a>

                @foreach ($kategori as $k)
                    <a href="{{ $url(['kategori' => $k->slug]) }}"
                       class="{{ $chip(($filter['kategori'] ?? '') === $k->slug) }}">{{ $k->nama }}</a>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-stone-500">Diskon minimal</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $url(['diskon' => '']) }}" class="{{ $chip($diskon === 0) }}">Semua</a>
                    @foreach ([50, 60, 70] as $d)
                        <a href="{{ $url(['diskon' => $d]) }}" class="{{ $chip($diskon === $d) }}">{{ $d }}%{{ $d < 70 ? '+' : '' }}</a>
                    @endforeach
                </div>
            </div>

            <form id="form-urut-katalog" method="GET" action="{{ route('katalog.index') }}" class="flex items-center gap-2.5 text-sm">
                @foreach (['q', 'kategori', 'toko', 'diskon', 'lat', 'lng', 'radius'] as $k)
                    @if (($filter[$k] ?? '') !== '')
                        <input type="hidden" name="{{ $k }}" value="{{ $filter[$k] }}" data-reset-on-semua>
                    @endif
                @endforeach
                <label for="urut" class="font-semibold text-stone-600">Urutkan</label>
                <div class="relative">
                    <select id="urut"
                            name="urut"
                            onchange="handleUrutKatalogChange(this)"
                            oninput="handleUrutKatalogChange(this)"
                            class="katalog-select">
                        <option value="semua" onclick="goToKatalogSemua()" @selected($urut === 'semua')>Semua</option>
                        @if (!empty($lokasiAktif))
                            <option value="terdekat" @selected($urut === 'terdekat')>Jarak terdekat</option>
                        @endif
                        <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                        <option value="termurah" @selected($urut === 'termurah')>Harga termurah</option>
                        <option value="diskon" @selected($urut === 'diskon')>Diskon terbesar</option>
                        <option value="berakhir" @selected($urut === 'berakhir')>Segera berakhir</option>
                    </select>
                    <span class="katalog-select-caret" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                            <path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>
            </form>
        </div>

        @if ($toko)
            <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-orange-50 px-4 py-2.5 text-sm text-orange-800">
                <span>
                    Menampilkan paket dari
                    <a href="{{ route('toko.show', $toko->id) }}" class="font-bold underline hover:text-orange-950">{{ $toko->nama }}</a>
                </span>
                <a href="{{ $url(['toko' => '']) }}" class="ml-auto font-medium underline">Hapus filter toko</a>
            </div>
        @endif
    </section>

    <p class="mt-5 text-sm text-stone-500">{{ $produk->total() }} paket ditemukan</p>

    {{-- ====== GRID PRODUK (SAMA DENGAN DASHBOARD / BERANDA) ====== --}}
    @if ($produk->isEmpty())
        <div class="mt-4 rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
            <p class="text-4xl" aria-hidden="true">🔍</p>
            <p class="mt-3 font-bold text-stone-900">Belum ada paket yang cocok</p>
            <p class="text-sm text-stone-500">Coba ubah kata kunci atau reset filter.</p>
            <a href="{{ route('katalog.index') }}" class="mt-5 inline-flex rounded-full bg-orange-600 px-6 py-2.5 font-medium text-white hover:bg-orange-700">Reset filter</a>
        </div>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($produk as $p)
                <div class="produk-nama-tebal relative h-full"
                     @if (!empty($p->jarak_teks)) data-jarak-toko="📍 {{ $p->jarak_teks }}" @endif>
                    <x-produk-card :p="$p" />
                </div>
            @endforeach
        </div>

        <div class="mt-8">{{ $produk->links() }}</div>
    @endif

    <script>
        function goToKatalogSemua() {
            window.location.assign(@json($urlSemua));
        }

        function handleUrutKatalogChange(selectEl) {
            if (!selectEl) return;

            if (selectEl.value === 'semua') {
                goToKatalogSemua();
                return;
            }

            if (selectEl.form) {
                selectEl.form.submit();
            }
        }

        function handleKategoriTerdekatClick(event, el) {
            const fallbackUrl = el.dataset.fallbackUrl || el.href;
            const hasCoords = el.dataset.hasCoords === '1';

            if (hasCoords || !navigator.geolocation) {
                return true;
            }

            event.preventDefault();
            el.style.opacity = '0.7';

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const target = new URL(fallbackUrl, window.location.origin);
                    target.searchParams.set('lat', pos.coords.latitude.toFixed(7));
                    target.searchParams.set('lng', pos.coords.longitude.toFixed(7));
                    target.searchParams.set('radius', '5');
                    target.searchParams.set('kategori', 'terdekat');
                    target.searchParams.set('urut', 'terdekat');
                    window.location.href = target.toString();
                },
                function () {
                    window.location.href = fallbackUrl;
                },
                { enableHighAccuracy: true, timeout: 7000, maximumAge: 60000 }
            );

            return false;
        }
    </script>

    <style>
        .katalog-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            min-width: 195px;
            padding: 10px 42px 10px 18px;
            border-radius: 9999px;
            border: 1px solid #d6d3d1;
            background-color: #ffffff;
            color: #1c1917;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.05);
            cursor: pointer;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .katalog-select:hover {
            border-color: #fdba74;
            background-color: #fffaf5;
        }

        .katalog-select:focus {
            outline: none;
            border-color: #ea580c;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.16);
        }

        .katalog-select option {
            background-color: #ffffff;
            color: #1c1917;
            font-weight: 500;
            padding: 10px 14px;
        }

        .katalog-select option:checked {
            background-color: #ffedd5;
            color: #9a3412;
            font-weight: 700;
        }

        .katalog-select-caret {
            pointer-events: none;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #78716c;
            transition: color 150ms ease, transform 150ms ease;
        }

        .katalog-select:hover + .katalog-select-caret,
        .katalog-select:focus + .katalog-select-caret {
            color: #ea580c;
        }

        .produk-nama-tebal {
            position: relative !important;
        }

        .produk-nama-tebal > article {
            position: relative !important;
            height: 100% !important;
            overflow: visible !important;
        }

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