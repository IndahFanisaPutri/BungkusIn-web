<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mitra') — BungkusIn Mitra</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Roboto Condensed', ui-sans-serif, system-ui, sans-serif; }
    </style>

    @stack('head')
</head>
<body class="min-h-screen bg-[#FAF8F5] text-stone-800 antialiased">

    <x-toast />

    @php
        $namaTokoResolved = $namaToko
            ?? data_get($toko ?? null, 'name')
            ?? data_get($toko ?? null, 'nama_toko')
            ?? optional(auth()->user())->name
            ?? 'Toko Anda';

        $menu = [
            ['label' => 'Dashboard Toko',        'route' => 'mitra.dashboard',      'match' => 'mitra.dashboard',   'ikon' => 'home'],
            ['label' => 'Produk & Stok Surplus', 'route' => 'mitra.produk.index',   'match' => 'mitra.produk.*',    'ikon' => 'grid'],
            ['label' => 'Pesanan & Pick-Up',     'route' => 'mitra.pesanan.index',  'match' => 'mitra.pesanan.*',   'ikon' => 'clipboard', 'badge' => $perluDiambil ?? 0],
            ['label' => 'Keuangan & Tarik Dana', 'route' => 'mitra.keuangan.index', 'match' => 'mitra.keuangan.*',  'ikon' => 'wallet'],
            ['label' => 'Ulasan Pembeli',        'route' => 'mitra.ulasan.index',   'match' => 'mitra.ulasan.*',    'ikon' => 'star'],
            ['label' => 'Profil & Jam Toko',     'route' => 'mitra.profil.index',   'match' => 'mitra.profil.*',    'ikon' => 'store'],
        ];
        $buka = $tokoBuka ?? true;

        $kataToko = preg_split('/\s+/', trim($namaTokoResolved), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $inisialToko = Str::upper(
            Str::substr($kataToko[0] ?? 'T', 0, 1) . Str::substr($kataToko[1] ?? ($kataToko[0] ?? 'K'), 0, 1)
        );
    @endphp

    {{-- Overlay gelap (mobile saat sidebar terbuka) --}}
    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-stone-900/50 lg:hidden"></div>

    {{-- ===================== SIDEBAR ===================== --}}
    <aside id="sidebar" aria-label="Navigasi mitra"
           class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:translate-x-0">

        {{-- Logo BungkusIn Mitra --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-stone-100 px-5">
            <a href="{{ route('mitra.dashboard') }}" class="group inline-flex items-center gap-3 focus:outline-none">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-orange-600 text-white shadow-sm transition group-hover:bg-orange-500">
                    <x-ikon nama="bag" class="h-5 w-5" />
                </span>
                <div class="flex items-baseline gap-1.5 whitespace-nowrap">
                    <span class="text-2xl font-bold leading-none tracking-tight text-stone-900">
                        Bungkus<span class="text-orange-600">In</span>
                    </span>
                    <span class="rounded-md bg-orange-50 px-1.5 py-0.5 text-[10px] font-bold tracking-wider text-orange-700 uppercase">
                        Mitra
                    </span>
                </div>
            </a>
            <button type="button" id="sidebar-close" aria-label="Tutup menu" class="grid h-9 w-9 shrink-0 place-items-center rounded-2xl text-stone-500 hover:bg-stone-100 lg:hidden">
                <x-ikon nama="x" class="h-5 w-5" />
            </button>
        </div>

        {{-- Kartu Profil & Status Buka/Tutup Toko --}}
        <div class="px-3 pt-3 pb-2">
            <div class="flex items-center gap-2.5 rounded-2xl bg-[#F8EFE2] p-3">
                @if (!empty($fotoToko))
                    <img src="{{ $fotoToko }}"
                         alt="{{ $namaTokoResolved }}"
                         class="h-10 w-10 shrink-0 rounded-xl object-cover shadow-2xs">
                @else
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-600/15 text-xs font-bold text-orange-800">
                        {{ $inisialToko }}
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-stone-900">{{ $namaTokoResolved }}</p>
                    <span class="mt-0.5 inline-flex items-center gap-1.5 text-[11px] font-bold {{ $buka ? 'text-emerald-700' : 'text-red-700' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $buka ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                        {{ $buka ? 'Toko Buka' : 'Toko Tutup' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Navigasi Menu --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($aktif) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-2xl px-4 py-3 text-[15px] transition
                          {{ $aktif
                             ? 'bg-orange-600 font-bold text-white shadow-sm'
                             : 'font-medium text-stone-600 hover:bg-stone-50 hover:text-stone-900' }}">

                    @if (in_array($item['ikon'], ['home', 'grid', 'clipboard'], true))
                        <x-ikon :nama="$item['ikon']" class="h-5 w-5 shrink-0" />
                    @elseif ($item['ikon'] === 'wallet')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    @elseif ($item['ikon'] === 'star')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                    @elseif ($item['ikon'] === 'store')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M3 9h18M9 20v-6h6v6" />
                        </svg>
                    @endif

                    <span class="flex-1 truncate">{{ $item['label'] }}</span>

                    @if ($item['route'] === 'mitra.pesanan.index')
                        <span data-badge-perlu-diambil
                              class="{{ ($item['badge'] ?? 0) > 0 ? '' : 'hidden' }} rounded-full px-2 py-0.5 text-xs font-bold {{ $aktif ? 'bg-white text-orange-600' : 'bg-orange-100 text-orange-700' }}">
                            {{ $item['badge'] ?? 0 }}
                        </span>
                    @elseif (($item['badge'] ?? 0) > 0)
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $aktif ? 'bg-white text-orange-600' : 'bg-orange-100 text-orange-700' }}">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Kartu Bawah: Tips Operasional & Akses Cepat Jam Toko --}}
        <div class="p-3.5">
            <div class="rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                <p class="text-[11px] font-bold tracking-wider text-orange-600 uppercase">Tips Penjualan Surplus</p>
                <p class="mt-1.5 text-xs leading-relaxed text-stone-600">
                    Sesuaikan diskon hingga <span class="font-bold text-stone-800">70%–100%</span> menjelang jam tutup agar stok makanan habis terjual.
                </p>
                <a href="{{ route('mitra.profil.index') }}"
                   class="mt-3 block w-full rounded-xl border border-stone-200 bg-white py-2 text-center text-xs font-bold text-stone-700 shadow-2xs transition hover:border-orange-300 hover:text-orange-600">
                    Atur Jam Operasional
                </a>
            </div>
        </div>
    </aside>

    {{-- ===================== KONTEN UTAMA ===================== --}}
    <div class="lg:pl-64">

        {{-- TOPBAR --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button id="sidebar-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-stone-200 text-stone-700 hover:border-orange-300 lg:hidden">
                <x-ikon nama="menu" class="h-5 w-5" />
            </button>

            <h1 class="min-w-0 flex-1 truncate text-lg font-bold text-stone-900 sm:text-xl">@yield('page_title', 'Dashboard Toko')</h1>

            <a href="{{ route('home') }}"
               class="hidden items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300 hover:text-orange-600 md:inline-flex">
                Lihat Beranda Publik
            </a>

            <div class="flex items-center gap-3 border-l border-stone-200 pl-3 sm:pl-4">
                <div class="hidden text-right leading-tight lg:block">
                    <p class="text-sm font-bold text-stone-900">{{ $namaTokoResolved }}</p>
                    <p class="text-xs {{ $buka ? 'text-emerald-600' : 'text-red-500' }}">{{ $buka ? 'Sedang buka' : 'Sedang tutup' }}</p>
                </div>

                <a href="{{ route('mitra.profil.index') }}" title="Pengaturan Profil Toko" class="shrink-0">
                    @if (!empty($fotoToko))
                        <img src="{{ $fotoToko }}"
                             alt="{{ $namaTokoResolved }}"
                             class="h-9 w-9 rounded-full object-cover ring-2 ring-orange-100">
                    @else
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-orange-100 text-sm font-bold text-orange-700" aria-hidden="true">
                            {{ $inisialToko }}
                        </span>
                    @endif
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-full bg-stone-900 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-600">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
            @yield('content')
        </main>

        <footer class="px-6 pb-8 text-center text-xs text-stone-400">
            © {{ date('Y') }} BungkusIn Mitra — Selamatkan makanan, kurangi sampah.
        </footer>
    </div>

    {{-- Sidebar mobile: Vanilla JS ringan --}}
    <script>
        (function () {
            const sidebar  = document.getElementById('sidebar');
            const overlay  = document.getElementById('sidebar-overlay');
            const toggle   = document.getElementById('sidebar-toggle');
            const closeBtn = document.getElementById('sidebar-close');

            function setOpen(open) {
                sidebar.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', open);
            }

            toggle.addEventListener('click', () => setOpen(sidebar.classList.contains('-translate-x-full')));
            closeBtn.addEventListener('click', () => setOpen(false));
            overlay.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
            window.addEventListener('resize', () => { if (window.innerWidth >= 1024) setOpen(false); });
        })();
    </script>

    @stack('scripts')
</body>
</html>