@extends('layouts.app')
@section('title', $toko->nama)

@section('content')
@php
    $inisial = Str::upper(Str::substr($toko->nama, 0, 2));

    $ulasanTersaring = collect($ulasanList ?? [])
        ->unique(function ($u) {
            $kodeTrx = trim((string) (
                data_get($u, 'ticket_code')
                ?? data_get($u, 'order_id')
                ?? data_get($u, 'kode_transaksi')
                ?? ''
            ));
            if ($kodeTrx !== '') {
                return 'trx:' . strtolower($kodeTrx);
            }

            $userId = (string) (
                data_get($u, 'user_id')
                ?? data_get($u, 'customer_id')
                ?? strtolower(trim((string) data_get($u, 'nama', '')))
            );
            $rating = (string) data_get($u, 'rating', '');
            $komentar = preg_replace('/\s+/', ' ', strtolower(trim((string) data_get($u, 'comment', ''))));
            $tgl = trim((string) data_get($u, 'tanggal_teks', data_get($u, 'created_at', '')));

            return 'u:' . $userId . '|r:' . $rating . '|t:' . $tgl . '|c:' . $komentar;
        })
        ->values();

    $hitungRating = collect([5, 4, 3, 2, 1])->mapWithKeys(function ($bintang) use ($ulasanTersaring) {
        return [$bintang => $ulasanTersaring->filter(fn ($item) => (int) data_get($item, 'rating', 0) === $bintang)->count()];
    });
@endphp

<div style="padding-bottom: 2.5rem;">
    {{-- Navigasi Kembali --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-sm">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
           class="inline-flex items-center gap-2 rounded-full bg-orange-100 px-4 py-2 text-sm font-bold text-orange-700 transition hover:bg-orange-200 hover:text-orange-800">
            <span class="text-sm font-bold leading-none">←</span>
            <span>Kembali</span>
        </a>
        <a href="{{ route('katalog.index') }}" class="font-semibold text-orange-600 hover:text-orange-700">
            Lihat semua katalog →
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ====== PROFIL, RATING, JAM BUKA, DESKRIPSI & LOKASI TOKO ====== --}}
    <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-6 md:flex-row md:items-stretch md:justify-between">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                {{-- Logo / Foto Profil Toko --}}
                <div class="h-24 w-24 shrink-0 overflow-hidden rounded-3xl bg-orange-100 shadow-sm ring-1 ring-stone-200/70">
                    @if (!empty($toko->foto))
                        <img src="{{ $toko->foto }}"
                             alt="{{ $toko->nama }}"
                             class="h-full w-full object-cover">
                    @else
                        <div class="grid h-full w-full place-items-center text-2xl font-bold text-orange-700">
                            {{ $inisial }}
                        </div>
                    @endif
                </div>

                {{-- Nama, Status, Rating Tanpa Bingkai, Alamat/Telepon/Jam Buka & Deskripsi --}}
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                            {{ $toko->nama }}
                        </h1>

                        @if ($toko->buka)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                BUKA
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700">
                                <span class="h-2 w-2 rounded-full bg-red-500"></span>
                                TUTUP
                            </span>
                        @endif

                        {{-- Rating Toko Tanpa Bingkai --}}
                        <a href="#ulasan-toko"
                           class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3.5 py-1 text-xs font-extrabold text-amber-950 transition hover:bg-amber-200 sm:text-sm">
                            <span class="text-amber-600">★</span>
                            @if (!is_null($toko->rating))
                                <span>{{ number_format($toko->rating, 1) }}</span>
                                <span class="font-semibold text-amber-900">({{ $ulasanTersaring->count() }} ulasan)</span>
                            @else
                                <span class="font-semibold text-amber-900">Belum ada rating</span>
                            @endif
                        </a>
                    </div>

                    {{-- Alamat, Nomor Telepon & Jam Buka --}}
                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-stone-600 sm:text-sm">
                        <div class="flex items-start gap-2">
                            <span class="mt-0.5 text-orange-600">📍</span>
                            <span>{{ $toko->alamat }}</span>
                        </div>
                        @if (!empty($toko->telepon))
                            <div class="flex items-center gap-2">
                                <span class="text-orange-600">📞</span>
                                <span>{{ $toko->telepon }}</span>
                            </div>
                        @endif
                        <div class="flex items-center gap-2">
                            <span class="text-orange-600">🕒</span>
                            <span>Jam buka: <strong class="font-bold text-stone-900">{{ $toko->jam_buka_teks }}</strong></span>
                        </div>
                    </div>

                    {{-- Deskripsi Toko --}}
                    <div class="mt-4 max-w-2xl rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-orange-700">
                            Deskripsi Toko
                        </p>
                        <p class="mt-1.5 text-sm leading-relaxed text-stone-700">
                            {!! nl2br(e($toko->keterangan)) !!}
                        </p>
                    </div>

                    {{-- Alamat Google Maps --}}
                    <div class="mt-4 flex flex-col gap-3 rounded-2xl border border-orange-200/80 bg-[#FFFBF5] p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1 text-xs">
                            <p class="font-bold uppercase tracking-wider text-orange-800">Alamat Google Maps</p>
                            <p class="mt-0.5 truncate font-medium text-stone-700" title="{{ $toko->google_maps_url }}">
                                {{ $toko->google_maps_url }}
                            </p>
                            @if (!is_null($toko->latitude) && !is_null($toko->longitude))
                                <p class="mt-0.5 font-mono text-[11px] text-stone-500">
                                    Koordinat: {{ number_format($toko->latitude, 7, '.', '') }}, {{ number_format($toko->longitude, 7, '.', '') }}
                                </p>
                            @endif
                        </div>

                        <a href="{{ $toko->google_maps_url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-orange-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-orange-700">
                            <span>🗺️</span>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan --}}
            <div class="flex shrink-0 flex-col justify-between gap-5 border-t border-stone-100 pt-4 md:items-end md:border-t-0 md:pt-0">
                <form method="POST" action="{{ route('favorit.toggle') }}" class="self-start md:self-end">
                    @csrf
                    <input type="hidden" name="toko" value="{{ $toko->id }}">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold shadow-2xs transition sm:text-sm
                                   {{ $favorit
                                      ? 'border-orange-200 bg-orange-50 text-orange-700 hover:bg-orange-100'
                                      : 'border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-600' }}">
                        <span>{{ $favorit ? '♥' : '♡' }}</span>
                        <span>{{ $favorit ? 'Tersimpan di Favorit' : 'Simpan Favorit' }}</span>
                    </button>
                </form>

                <div class="flex flex-wrap items-center justify-end gap-1.5 self-end text-right text-xs font-bold text-stone-800">
                    <span class="whitespace-nowrap"><strong class="font-black text-stone-950">{{ $toko->total_menu }}</strong> menu surplus aktif</span>
                    <span class="font-black text-stone-400" aria-hidden="true">•</span>
                    <span class="whitespace-nowrap"><strong class="font-black text-stone-950">{{ $toko->total_stok }}</strong> porsi siap diambil</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== DAFTAR MENU / PAKET SURPLUS TOKO ====== --}}
    <section style="margin-top: 2rem;">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-stone-900">Menu &amp; Paket di {{ $toko->nama }}</h2>
                <p class="mt-0.5 text-sm text-stone-500">Pilih paket surplus yang tersedia untuk di-pick-up langsung di toko.</p>
            </div>

            @if ($kategoriMenu->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('toko.show', $toko->id) }}"
                       class="rounded-full px-3.5 py-1.5 text-xs font-bold transition
                              {{ $kategoriDipilih === '' ? 'bg-orange-600 text-white' : 'bg-white text-stone-600 hover:bg-stone-100' }}">
                        Semua ({{ $toko->total_menu }})
                    </a>
                    @foreach ($kategoriMenu as $slug => $namaKat)
                        <a href="{{ route('toko.show', ['store' => $toko->id, 'kategori' => $slug]) }}"
                           class="rounded-full px-3.5 py-1.5 text-xs font-bold transition
                                  {{ $kategoriDipilih === $slug ? 'bg-orange-600 text-white' : 'bg-white text-stone-600 hover:bg-stone-100' }}">
                            {{ $namaKat }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($menus->isNotEmpty())
            <div style="margin-top: 1.25rem; gap: 1rem;" class="grid sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($menus as $p)
                    <x-produk-card :p="$p" />
                @endforeach
            </div>
        @else
            <div style="margin-top: 1.25rem;" class="rounded-3xl bg-white p-8 text-center shadow-sm">
                <p class="text-base font-bold text-stone-900">Belum ada menu surplus yang tersedia saat ini</p>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-stone-500">
                    {{ $toko->buka ? 'Toko sedang buka, nantikan pembaruan paket surplus berikutnya.' : 'Toko sedang tutup. Silakan cek kembali saat jam operasional.' }}
                </p>
                <a href="{{ route('katalog.index') }}"
                   class="mt-5 inline-flex items-center rounded-full bg-orange-50 px-5 py-2.5 text-sm font-bold text-orange-700 transition hover:bg-orange-100">
                    Jelajahi Toko Lain →
                </a>
            </div>
        @endif
    </section>

    {{-- ====== RATING & DAFTAR ULASAN PELANGGAN (HANYA TAMPILAN ULASAN TERVERIFIKASI) ====== --}}
    <section id="ulasan-toko" style="margin-top: 2.25rem;" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-stone-900">Rating &amp; Ulasan Pelanggan</h2>
                <p class="mt-0.5 text-sm text-stone-500">
                    Ulasan terverifikasi dari pelanggan yang telah menyelesaikan transaksi di {{ $toko->nama }}.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-4 py-1.5 text-xs font-extrabold text-amber-950 sm:text-sm">
                    <span class="text-amber-600">★</span>
                    <span>{{ !is_null($toko->rating) ? number_format($toko->rating, 1).' / 5.0' : 'Belum ada rating' }}</span>
                    <span class="font-semibold text-amber-900">({{ $ulasanTersaring->count() }} ulasan)</span>
                </div>

                @auth
                    <a href="{{ route('profil.index') }}"
                       class="inline-flex items-center rounded-full bg-[#FAF8F5] px-3.5 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-orange-50 hover:text-orange-600">
                        Beri Ulasan dari Riwayat Transaksi →
                    </a>
                @endauth
            </div>
        </div>

        {{-- Filter Rating Masing-Masing Bintang Tanpa Bingkai --}}
        @if ($ulasanTersaring->isNotEmpty())
            <div class="mt-5 flex flex-wrap items-center gap-2" role="group" aria-label="Filter berdasarkan rating">
                <button type="button"
                        data-rating-filter="all"
                        class="rating-filter-btn inline-flex items-center gap-1.5 rounded-full bg-orange-600 px-3.5 py-1.5 text-xs font-bold text-white transition">
                    <span>Semua</span>
                    <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[11px]">{{ $ulasanTersaring->count() }}</span>
                </button>

                @foreach ([5, 4, 3, 2, 1] as $bintang)
                    <button type="button"
                            data-rating-filter="{{ $bintang }}"
                            class="rating-filter-btn inline-flex items-center gap-1 rounded-full bg-[#FAF8F5] px-3.5 py-1.5 text-xs font-bold text-stone-700 transition hover:bg-amber-100 hover:text-amber-950">
                        <span class="text-amber-500">★</span>
                        <span>{{ $bintang }}</span>
                        <span class="text-stone-400">({{ $hitungRating[$bintang] ?? 0 }})</span>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="mt-6">
            @if ($ulasanTersaring->isNotEmpty())
                <div id="daftar-ulasan-grid" class="grid gap-3 md:grid-cols-2">
                    @foreach ($ulasanTersaring as $ulasan)
                        @php
                            $nilaiRating = (int) data_get($ulasan, 'rating', 0);
                            $itemsDibeli = data_get($ulasan, 'purchased_items', []);
                        @endphp
                        <div data-ulasan-rating="{{ $nilaiRating }}"
                             class="ulasan-card rounded-2xl border border-stone-200/80 bg-[#FAF8F5]/60 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-orange-100 text-xs font-bold text-orange-700">
                                        {{ $ulasan->inisial }}
                                    </span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="text-sm font-bold text-stone-900">{{ $ulasan->nama }}</p>
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                ✓ Transaksi Selesai
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-stone-400">{{ $ulasan->tanggal_teks }}</p>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold text-amber-950">
                                    <span class="text-amber-600">★</span>
                                    <span>{{ $ulasan->rating }}/5</span>
                                </span>
                            </div>

                            @if (!empty($itemsDibeli) && is_iterable($itemsDibeli))
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach ($itemsDibeli as $it)
                                        @php
                                            if (is_array($it) || is_object($it)) {
                                                $namaBrg = data_get($it, 'nama', data_get($it, 'name', 'Item'));
                                                $qtyBrg = data_get($it, 'qty', data_get($it, 'jumlah'));
                                                $labelItem = !is_null($qtyBrg) && $qtyBrg !== '' ? "{$namaBrg} ×{$qtyBrg}" : $namaBrg;
                                            } else {
                                                $labelItem = (string) $it;
                                            }
                                        @endphp
                                        <span class="rounded-full border border-stone-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-stone-700">
                                            Dibeli: {{ $labelItem }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($ulasan->comment !== '')
                                <p class="mt-2.5 text-sm leading-relaxed text-stone-700">
                                    {{ $ulasan->comment }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div id="ulasan-filter-kosong"
                     class="hidden min-h-[130px] flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-[#FAF8F5] p-6 text-center">
                    <p class="text-sm font-bold text-stone-800">Tidak ada ulasan untuk rating ini</p>
                    <p class="mt-1 text-xs text-stone-500">Pilih rating bintang lain atau klik "Semua" untuk melihat seluruh ulasan.</p>
                </div>
            @else
                <div class="flex min-h-[150px] flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-[#FAF8F5] p-6 text-center">
                    <p class="text-sm font-bold text-stone-800">Belum ada ulasan tertulis untuk toko ini</p>
                    <p class="mt-1 text-xs text-stone-500">Pelanggan dengan transaksi berstatus Selesai dapat memberikan ulasan melalui halaman Profil Saya.</p>
                </div>
            @endif
        </div>
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const buttons = document.querySelectorAll('.rating-filter-btn');
        const cards = document.querySelectorAll('.ulasan-card');
        const emptyState = document.getElementById('ulasan-filter-kosong');

        if (!buttons.length || !cards.length) return;

        const aktifClass = ['bg-orange-600', 'text-white'];
        const nonAktifClass = ['bg-[#FAF8F5]', 'text-stone-700'];

        buttons.forEach((btn) => {
            btn.addEventListener('click', function () {
                const target = this.getAttribute('data-rating-filter');

                buttons.forEach((b) => {
                    b.classList.remove(...aktifClass);
                    b.classList.add(...nonAktifClass);
                });

                this.classList.remove(...nonAktifClass);
                this.classList.add(...aktifClass);

                let terlihat = 0;
                cards.forEach((card) => {
                    const ratingCard = card.getAttribute('data-ulasan-rating');
                    const cocok = target === 'all' || ratingCard === target;
                    card.classList.toggle('hidden', !cocok);
                    if (cocok) terlihat++;
                });

                if (emptyState) {
                    emptyState.classList.toggle('hidden', terlihat > 0);
                    emptyState.classList.toggle('flex', terlihat === 0);
                }
            });
        });
    });
</script>
@endsection