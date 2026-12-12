<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — BungkusIn Admin</title>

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
        $menu = [
            ['label' => 'Dashboard Utama',      'route' => 'admin.dashboard',       'match' => 'admin.dashboard',   'ikon' => 'home'],
            ['label' => 'Manajemen Mitra',      'route' => 'admin.mitra.index',     'match' => 'admin.mitra.*',     'ikon' => 'store', 'badge' => $antreanMitra ?? 0],
            ['label' => 'Katalog & Kategori',   'route' => 'admin.katalog.index',   'match' => 'admin.katalog.*',   'ikon' => 'tag'],
            ['label' => 'Manajemen Pengguna',   'route' => 'admin.users.index',     'match' => 'admin.users.*',     'ikon' => 'users'],
            ['label' => 'Monitoring Transaksi', 'route' => 'admin.transaksi.index', 'match' => 'admin.transaksi.*', 'ikon' => 'clipboard'],
            ['label' => 'Keuangan & Payout',    'route' => 'admin.keuangan.index',  'match' => 'admin.keuangan.*',  'ikon' => 'wallet'],
            ['label' => 'Konten & Promo',       'route' => 'admin.konten.index',    'match' => 'admin.konten.*',    'ikon' => 'megaphone'],
        ];
        $admin = auth()->user();
    @endphp

    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-stone-900/50 lg:hidden"></div>

    <aside id="sidebar" aria-label="Navigasi admin"
           class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:translate-x-0">

        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-2xl bg-orange-600 text-white shadow-sm">
                    <x-ikon nama="bag" class="h-5 w-5" />
                </span>
                <span class="text-2xl font-bold tracking-tight text-stone-900">Bungkus<span class="text-orange-600">In</span></span>
            </a>
            <button type="button" id="sidebar-close" aria-label="Tutup menu" class="grid h-9 w-9 place-items-center rounded-2xl text-stone-500 hover:bg-stone-100 lg:hidden">
                <x-ikon nama="x" class="h-5 w-5" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($aktif) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-2xl px-4 py-3 text-[15px] transition
                          {{ $aktif
                             ? 'bg-orange-600 font-bold text-white shadow-sm'
                             : 'font-medium text-stone-600 hover:bg-stone-50 hover:text-stone-900' }}">

                    @if (in_array($item['ikon'], ['home', 'tag', 'clipboard'], true))
                        <x-ikon :nama="$item['ikon']" class="h-5 w-5 shrink-0" />
                    @elseif ($item['ikon'] === 'store')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M3 9h18M9 20v-6h6v6" />
                        </svg>
                    @elseif ($item['ikon'] === 'users')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    @elseif ($item['ikon'] === 'wallet')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    @elseif ($item['ikon'] === 'megaphone')
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                    @endif

                    <span class="flex-1 truncate">{{ $item['label'] }}</span>

                    @if (($item['badge'] ?? 0) > 0)
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $aktif ? 'bg-white text-orange-600' : 'bg-orange-100 text-orange-700' }}">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="p-4">
            <div class="overflow-hidden rounded-3xl bg-[#F8EFE2] p-4">
                <svg viewBox="0 0 120 70" class="mx-auto h-16 w-28" aria-hidden="true">
                    <ellipse cx="60" cy="62" rx="44" ry="6" fill="#000" opacity=".06"/>
                    <path d="M16 34h88a44 30 0 0 1-88 0z" fill="#EA580C"/>
                    <path d="M26 34a34 24 0 0 1 68 0z" fill="#FFF7ED" stroke="#E7D8C3" stroke-width="2"/>
                    <circle cx="48" cy="22" r="5" fill="#16A34A"/><circle cx="66" cy="18" r="5" fill="#DC2626"/><circle cx="78" cy="26" r="4" fill="#F59E0B"/>
                </svg>
                <p class="mt-2 text-center text-sm font-bold leading-snug text-stone-900">Misi BungkusIn!</p>
                <p class="mt-0.5 text-center text-xs text-stone-600">Kurangi sampah makanan setiap hari</p>
                <p class="mt-2 text-center"><span class="rounded-full border border-dashed border-orange-400 bg-white px-3 py-1 font-mono text-xs font-bold tracking-wider text-orange-700">SUPER ADMIN</span></p>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button id="sidebar-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-stone-200 text-stone-700 hover:border-orange-300 lg:hidden">
                <x-ikon nama="menu" class="h-5 w-5" />
            </button>

            <h1 class="min-w-0 flex-1 truncate text-xl font-bold text-stone-900">@yield('page_title', 'Dashboard')</h1>

            <a href="{{ route('home') }}"
               class="hidden items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300 hover:text-orange-600 sm:inline-flex">
                Lihat Beranda Publik
            </a>

            <div class="flex items-center gap-3 border-l border-stone-200 pl-3 sm:pl-4">
                <div class="hidden text-right leading-tight md:block">
                    <p class="text-sm font-bold text-stone-900">{{ $admin?->name }}</p>
                    <p class="text-xs text-stone-500">Super Admin</p>
                </div>
                <span class="grid h-9 w-9 place-items-center rounded-full bg-orange-100 text-sm font-bold text-orange-700" aria-hidden="true">
                    {{ Str::upper(Str::substr($admin?->name ?? 'A', 0, 1)) }}
                </span>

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
            © {{ date('Y') }} BungkusIn — Selamatkan makanan, kurangi sampah.
        </footer>
    </div>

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