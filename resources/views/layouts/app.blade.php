<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BungkusIn') — Selamatkan Makanan Surplus</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;500;700;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Roboto Condensed', ui-sans-serif, system-ui, sans-serif;
            margin: 0;
        }

        .bungkusin-footer-inner {
            max-width: 72rem;
            margin: 0 auto;
            padding: 2.75rem 1.5rem;
        }

        .bungkusin-footer-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 2rem;
            align-items: start;
        }

        @media (min-width: 640px) {
            .bungkusin-footer-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .bungkusin-footer-grid {
                grid-template-columns: minmax(0, 1.5fr) minmax(0, 0.85fr) minmax(0, 0.85fr) minmax(0, 1.05fr) minmax(0, 1.45fr);
                gap: 1.75rem;
            }
        }

        .bungkusin-footer-list {
            list-style: none;
            margin: 0.875rem 0 0;
            padding: 0;
        }

        .bungkusin-footer-list li + li {
            margin-top: 0.625rem;
        }

        .bungkusin-footer-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: #57534e;
            text-decoration: none;
            transition: color 150ms ease;
        }

        .bungkusin-footer-link:hover {
            color: #ea580c;
        }

        .bungkusin-footer-bottom {
            border-top: 1px solid rgba(214, 211, 209, 0.75);
            background-color: #FAF8F5;
        }

        .bungkusin-footer-bottom-inner {
            max-width: 72rem;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem 1.5rem;
        }
    </style>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-stone-800 antialiased">

    <x-toast />

    @php
        $menu = [
            ['label' => 'Home',         'route' => 'home',          'match' => ['home'],                  'ikon' => 'home'],
            ['label' => 'Katalog Sisa', 'route' => 'katalog.index', 'match' => ['katalog.*', 'produk.*'], 'ikon' => 'grid'],
            ['label' => 'Kategori',     'route' => 'kategori.index','match' => ['kategori.*'],            'ikon' => 'tag'],
            ['label' => 'Tiket Saya',   'route' => 'tiket.index',   'match' => ['tiket.*'],               'ikon' => 'clipboard'],
            ['label' => 'Toko Favorit', 'route' => 'favorit.index', 'match' => ['favorit.*'],             'ikon' => 'heart'],
            ['label' => 'Bantuan',      'route' => 'bantuan.index', 'match' => ['bantuan.*'],             'ikon' => 'help'],
        ];
        $jumlahKeranjang = (int) collect(session('keranjang', []))->sum();
        $pengguna = auth()->user();
        $sesiProfil = session('profil_pelanggan', []);
        $namaProfilTampil = $sesiProfil['nama'] ?? ($pengguna->name ?? 'Putri');
        $namaPendekProfil = Str::words(trim((string) $namaProfilTampil), 2, '') ?: 'Putri';
        $fotoProfilTampil = $sesiProfil['foto']
            ?? ($pengguna->avatar_url ?? ($pengguna->foto_profil ?? ($pengguna->photo_url ?? ($pengguna->avatar ?? null))));
        $inisialProfilTampil = Str::upper(Str::substr(trim((string) $namaProfilTampil), 0, 1) ?: 'P');

        $panel = null;
        if ($pengguna) {
            if ($pengguna->role === 'admin' && Route::has('admin.dashboard')) {
                $panel = ['label' => 'Panel Admin', 'url' => route('admin.dashboard')];
            } elseif (in_array($pengguna->role, ['mitra', 'merchant'], true) && Route::has('mitra.dashboard')) {
                $panel = ['label' => 'Panel Mitra', 'url' => route('mitra.dashboard')];
            }
        }
        $sesiLokasi = session('lokasi_customer', []);
        $labelNavbarLokasi = $lokasiLabel ?? ($sesiLokasi['label'] ?? 'Mendeteksi lokasi...');
    @endphp

    {{-- Overlay gelap (mobile saat drawer terbuka) --}}
    <div id="drawer-overlay" class="fixed inset-0 z-40 hidden bg-stone-900/50 lg:hidden"></div>

    {{-- ===================== SIDEBAR (desktop tetap, mobile drawer) ===================== --}}
    <aside id="drawer" aria-label="Navigasi utama"
           class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:translate-x-0">

        {{-- Header Logo Sidebar --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-stone-100 px-5">
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 focus:outline-none">
                <span style="background-color: #ea580c; color: #ffffff;"
                      class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl shadow-sm transition group-hover:brightness-105">
                    <x-ikon nama="bag" class="h-5 w-5" />
                </span>
                <span class="whitespace-nowrap text-2xl font-bold leading-none tracking-tight text-stone-900">
                    Bungkus<span class="text-orange-600">In</span>
                </span>
            </a>
            <button type="button" id="drawer-close" aria-label="Tutup menu" class="grid h-9 w-9 shrink-0 place-items-center rounded-2xl text-stone-500 hover:bg-stone-100 lg:hidden">
                <x-ikon nama="x" class="h-5 w-5" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3.5">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs(...$item['match']); @endphp
                <a href="{{ route($item['route']) }}" @if ($aktif) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-2xl px-4 py-3 text-[15px] transition
                          {{ $aktif ? 'bg-[#F3ECE1] font-bold text-amber-900' : 'font-medium text-stone-600 hover:bg-stone-50 hover:text-stone-900' }}">
                    <x-ikon :nama="$item['ikon']" class="h-5 w-5 shrink-0" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Kartu Bawah: Tips Hemat & Akses Cepat Katalog --}}
        <div class="p-3.5">
            <div class="rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                <p class="text-[11px] font-bold tracking-wider text-orange-600 uppercase">Tips Berburu Surplus</p>
                <p class="mt-1.5 text-xs leading-relaxed text-stone-600">
                    Cek katalog menjelang jam tutup toko untuk mendapatkan potongan harga menarik sesuai penawaran penjual sebelum stok habis.
                </p>
                <a href="{{ route('katalog.index') }}"
                   class="mt-3 block w-full rounded-xl border border-stone-200 bg-white py-2 text-center text-xs font-bold text-stone-700 shadow-2xs transition hover:border-orange-300 hover:text-orange-600">
                    Jelajahi Katalog Sisa
                </a>
            </div>
        </div>
    </aside>

    {{-- ===================== KOLOM UTAMA ===================== --}}
    <div class="flex min-h-screen flex-col lg:pl-64">

        {{-- TOPBAR --}}
        <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center gap-2.5 px-4 sm:gap-3.5 sm:px-6">
                <button type="button" id="drawer-open" aria-controls="drawer" aria-expanded="false" aria-label="Buka menu"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-stone-200 text-stone-700 hover:border-orange-300 lg:hidden">
                    <x-ikon nama="menu" class="h-5 w-5" />
                </button>

                {{-- Logo Ringkas Mobile (tampil saat sidebar tersembunyi di bawah 1024px) --}}
                <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-2 lg:hidden" aria-label="Beranda BungkusIn">
                    <span style="background-color: #ea580c; color: #ffffff;"
                          class="grid h-9 w-9 shrink-0 place-items-center rounded-2xl shadow-sm">
                        <x-ikon nama="bag" class="h-4 w-4" />
                    </span>
                    <span class="hidden whitespace-nowrap text-xl font-bold leading-none tracking-tight text-stone-900 sm:inline">
                        Bungkus<span class="text-orange-600">In</span>
                    </span>
                </a>

                <form method="GET" action="{{ route('katalog.index') }}" role="search" class="relative min-w-0 flex-1">
                    <label for="cari-global" class="sr-only">Cari produk atau toko</label>
                    <x-ikon nama="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                    <input id="cari-global" type="search" name="q" value="{{ request('q') }}" placeholder="Cari makanan surplus, kategori, atau toko terdekat..."
                           class="w-full rounded-full bg-[#F5F2EB] py-2.5 pl-11 pr-4 text-sm placeholder:text-stone-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/20">
                </form>

                @auth
                    <div id="navbar-lokasi-badge"
                         class="hidden shrink-0 items-center gap-1.5 rounded-full border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-bold text-orange-800 2xl:inline-flex"
                         title="Lokasi otomatis terdeteksi saat login">
                        <span aria-hidden="true">📍</span>
                        <span id="navbar-lokasi-teks" class="max-w-[180px] truncate">{{ $labelNavbarLokasi }}</span>
                    </div>
                @endauth

                <a href="{{ route('keranjang.index') }}" class="flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full px-2 py-2 text-stone-700 transition hover:text-orange-600 sm:px-3" aria-label="Keranjang belanja">
                    <span class="relative shrink-0">
                        <x-ikon nama="cart" class="h-6 w-6" />
                        @if ($jumlahKeranjang > 0)
                            <span id="badge-keranjang" class="absolute -right-2 -top-2 grid h-5 min-w-5 place-items-center rounded-full bg-orange-600 px-1 text-[11px] font-bold text-white">{{ $jumlahKeranjang }}</span>
                        @endif
                    </span>
                    <span class="hidden whitespace-nowrap text-sm font-medium sm:inline">Keranjang Belanja</span>
                </a>

                @guest
                    <a href="{{ route('login') }}" class="shrink-0 whitespace-nowrap rounded-full bg-orange-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-orange-700 sm:px-5">
                        Masuk<span class="hidden sm:inline"> / Daftar</span>
                    </a>
                @endguest

                @auth
                    <div class="flex shrink-0 items-center gap-2.5 border-l border-stone-200 pl-3 sm:gap-3 sm:pl-4">
                        <a href="{{ route('profil.index') }}"
                           title="Buka Profil {{ $namaProfilTampil }}"
                           class="inline-flex shrink-0 items-center gap-2.5 whitespace-nowrap text-sm font-medium transition {{ request()->routeIs('profil.*') ? 'font-bold text-orange-600' : 'text-stone-700 hover:text-orange-600' }}">
                            @if (!empty($fotoProfilTampil))
                                <img src="{{ $fotoProfilTampil }}"
                                     alt="{{ $namaProfilTampil }}"
                                     class="h-8 w-8 shrink-0 rounded-full object-cover"
                                     onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.classList.add('grid');">
                                <span class="hidden h-8 w-8 shrink-0 place-items-center rounded-full bg-orange-100 font-bold text-orange-700">{{ $inisialProfilTampil }}</span>
                            @else
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-orange-100 font-bold text-orange-700">{{ $inisialProfilTampil }}</span>
                            @endif
                            <span class="max-w-[115px] truncate whitespace-nowrap">{{ $namaPendekProfil }}</span>
                        </a>
                        @if ($panel)
                            <a href="{{ $panel['url'] }}" class="hidden whitespace-nowrap rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300 hover:text-orange-600 xl:inline-flex">{{ $panel['label'] }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="whitespace-nowrap rounded-full bg-stone-900 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-600">Keluar</button>
                        </form>
                    </div>
                @endauth
            </div>
        </header>

        {{-- KONTEN --}}
        <main class="flex-1 px-4 py-6 sm:px-6">
            <div class="mx-auto max-w-6xl">
                @yield('content')
            </div>
        </main>

        {{-- ===================== FOOTER ===================== --}}
        <footer class="mt-10 border-t border-stone-200 bg-white text-stone-700">
            <div class="bungkusin-footer-inner">
                <div class="bungkusin-footer-grid">
                    {{-- Kolom 1: Brand --}}
                    <div>
                        <a href="{{ route('home') }}" style="display: inline-flex; align-items: center; gap: 0.75rem; text-decoration: none;">
                            <span style="background-color: #ea580c; color: #ffffff; width: 40px; height: 40px; border-radius: 1rem; display: grid; place-items: center; flex-shrink: 0;">
                                <x-ikon nama="bag" class="h-5 w-5" />
                            </span>
                            <span style="font-size: 1.5rem; font-weight: 900; line-height: 1; letter-spacing: -0.02em; color: #1c1917; white-space: nowrap;">
                                Bungkus<span style="color: #ea580c;">In</span>
                            </span>
                        </a>
                        <p style="margin-top: 0.875rem; max-width: 22rem; font-size: 0.875rem; line-height: 1.6; color: #57534e;">
                            Platform penyelamat makanan surplus. Kami menghubungkan berbagai mitra kuliner dengan pembeli agar makanan layak tidak terbuang.
                        </p>
                    </div>

                    {{-- Kolom 2: Navigasi --}}
                    <div>
                        <h3 style="margin: 0; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #1c1917;">
                            NAVIGASI
                        </h3>
                        <ul class="bungkusin-footer-list" style="font-size: 0.875rem;">
                            <li><a href="{{ route('bantuan.index') }}#cara-kerja" class="bungkusin-footer-link">Tentang Kami</a></li>
                            <li><a href="mailto:karir@bungkusin.id" class="bungkusin-footer-link">Karir</a></li>
                            <li><a href="{{ route('bantuan.index') }}#kontak" class="bungkusin-footer-link">Hubungi</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 3: Support --}}
                    <div>
                        <h3 style="margin: 0; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #1c1917;">
                            SUPPORT
                        </h3>
                        <ul class="bungkusin-footer-list" style="font-size: 0.875rem;">
                            <li><a href="{{ route('bantuan.index') }}#privasi" class="bungkusin-footer-link">Privacy Policy</a></li>
                            <li><a href="{{ route('bantuan.index') }}#syarat" class="bungkusin-footer-link">Terms</a></li>
                            <li><a href="{{ route('bantuan.index') }}#faq" class="bungkusin-footer-link">FAQs</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 4: Kontak & Instagram (Dummy) --}}
                    <div>
                        <h3 style="margin: 0; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #1c1917;">
                            KONTAK &amp; SOSMED
                        </h3>
                        <ul class="bungkusin-footer-list" style="font-size: 0.875rem;">
                            <li>
                                <a href="https://instagram.com/bungkusin.id" target="_blank" rel="noopener noreferrer" class="bungkusin-footer-link">
                                    <span aria-hidden="true">📷</span>
                                    <span>@bungkusin.id</span>
                                </a>
                            </li>
                            <li>
                                <a href="tel:+6281234567890" class="bungkusin-footer-link">
                                    <span aria-hidden="true">📞</span>
                                    <span>+62 812-3456-7890</span>
                                </a>
                            </li>
                            <li>
                                <a href="mailto:halo@bungkusin.id" class="bungkusin-footer-link">
                                    <span aria-hidden="true">✉️</span>
                                    <span>halo@bungkusin.id</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    {{-- Kolom 5: Newsletter --}}
                    <div>
                        <h3 style="margin: 0; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #1c1917;">
                            NEWSLETTER
                        </h3>
                        <p style="margin: 0.875rem 0 0; font-size: 0.875rem; line-height: 1.5; color: #57534e;">
                            Dapatkan info promo &amp; paket surplus terbaru.
                        </p>
                        <form method="POST" action="{{ route('newsletter.subscribe') }}" style="margin-top: 0.875rem; display: flex; align-items: center; gap: 0.5rem;">
                            @csrf
                            <label for="email-newsletter" class="sr-only">Email</label>
                            <input id="email-newsletter"
                                   name="email"
                                   type="email"
                                   required
                                   placeholder="Email Anda"
                                   style="height: 42px; flex: 1; min-width: 0; border-radius: 9999px; border: 1px solid #d6d3d1; background-color: #F5F2EB; padding: 0 1rem; font-size: 0.875rem; color: #1c1917;"
                                   class="placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                            <button type="submit"
                                    style="height: 42px; padding: 0 1.25rem; border-radius: 9999px; background-color: #ea580c; color: #ffffff; font-size: 0.875rem; font-weight: 700; border: none; cursor: pointer; flex-shrink: 0;">
                                Subscribe
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="bungkusin-footer-bottom">
                <div class="bungkusin-footer-bottom-inner" style="font-size: 0.75rem; color: #78716c;">
                    <p style="margin: 0;">© 2026 BungkusIn Project. Hak cipta dilindungi.</p>
                    <p style="margin: 0; font-weight: 600; color: #57534e;">Bersama kurangi food waste &amp; selamatkan makanan layak konsumsi.</p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        (function () {
            const drawer = document.getElementById('drawer');
            const overlay = document.getElementById('drawer-overlay');
            const openBtn = document.getElementById('drawer-open');
            const closeBtn = document.getElementById('drawer-close');

            function setOpen(open) {
                drawer.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', open);
            }
            openBtn.addEventListener('click', () => setOpen(true));
            closeBtn.addEventListener('click', () => setOpen(false));
            overlay.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
            window.addEventListener('resize', () => { if (window.innerWidth >= 1024) setOpen(false); });

            function formatSisa(ms) {
                const total = Math.floor(ms / 1000);
                if (total <= 0) return 'Waktu habis';
                const j = Math.floor(total / 3600), m = Math.floor((total % 3600) / 60), d = total % 60;
                const dua = (n) => String(n).padStart(2, '0');
                return j > 0 ? j + ' j ' + dua(m) + ' m ' + dua(d) + ' d' : dua(m) + ' m ' + dua(d) + ' d';
            }
            function tick() {
                document.querySelectorAll('[data-countdown]').forEach((el) => {
                    const sisa = parseInt(el.dataset.countdown, 10) - Date.now();
                    el.textContent = formatSisa(sisa);
                    el.classList.toggle('text-red-600', sisa < 15 * 60 * 1000);
                });
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>

    @auth
        <script>
            (function () {
                const teksEl = document.getElementById('navbar-lokasi-teks');
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const simpanUrl = @json(route('lokasi.otomatis'));
                const sudahTersimpan = @json(!empty(session('lokasi_customer.label')));

                function formatKecKelKota(addr) {
                    if (!addr || typeof addr !== 'object') return null;

                    const kecamatan = addr.city_district
                        || addr.district
                        || addr.suburb
                        || addr.municipality
                        || '';
                    const kelurahan = addr.village
                        || addr.quarter
                        || addr.neighbourhood
                        || addr.hamlet
                        || '';
                    const kota = addr.city
                        || addr.town
                        || addr.county
                        || addr.state_district
                        || addr.state
                        || '';

                    const areaBagian = [kecamatan, kelurahan].filter(Boolean).join('/');
                    if (areaBagian && kota) {
                        return `${areaBagian}, ${kota}`;
                    }
                    if (areaBagian || kota) {
                        return areaBagian || kota;
                    }

                    return null;
                }

                async function reverseGeocode(lat, lng) {
                    try {
                        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=16&addressdetails=1`;
                        const res = await fetch(url, { headers: { 'Accept-Language': 'id' } });
                        const json = await res.json();
                        return formatKecKelKota(json?.address);
                    } catch (e) {
                        return null;
                    }
                }

                async function kirimLokasi(lat, lng, label) {
                    try {
                        await fetch(simpanUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ lat, lng, label })
                        });
                    } catch (e) {
                        // Abaikan error jaringan sementara
                    }
                }

                if (!navigator.geolocation) {
                    if (teksEl && !sudahTersimpan) {
                        teksEl.textContent = 'Lokasi tidak didukung';
                    }
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    async function (pos) {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        const label = await reverseGeocode(lat, lng) || (sudahTersimpan ? teksEl?.textContent : 'Lokasi Terdeteksi');

                        if (teksEl && label) {
                            teksEl.textContent = label;
                        }

                        await kirimLokasi(lat, lng, label);
                    },
                    function () {
                        if (teksEl && !sudahTersimpan) {
                            teksEl.textContent = 'Lokasi belum diizinkan';
                        }
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
                );
            })();
        </script>
    @endauth

    <script>
        (function () {
            const SCROLL_KEY = 'bungkusin_keranjang_scroll_y';

            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }

            const savedPos = sessionStorage.getItem(SCROLL_KEY);
            if (savedPos !== null) {
                sessionStorage.removeItem(SCROLL_KEY);
                const targetY = parseInt(savedPos, 10);
                if (!Number.isNaN(targetY) && targetY > 0) {
                    const restoreScroll = () => {
                        window.scrollTo({ top: targetY, left: 0, behavior: 'instant' });
                    };
                    requestAnimationFrame(() => {
                        restoreScroll();
                        setTimeout(restoreScroll, 60);
                        setTimeout(restoreScroll, 200);
                    });
                }
            }

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;

                const action = form.getAttribute('action') || '';
                const isTambahKeranjang = action.includes('/keranjang/tambah') || form.dataset.preserveScroll === 'true';
                const beliLangsung = form.querySelector('input[name="langsung"][value="1"]');

                if (isTambahKeranjang && !beliLangsung) {
                    const currentY = window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0;
                    sessionStorage.setItem(SCROLL_KEY, String(currentY));
                }
            }, true);
        })();
    </script>

    @stack('scripts')
</body>
</html>