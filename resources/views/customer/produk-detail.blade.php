@extends('layouts.app')
@section('title', $p->nama)

@section('content')
    @php
        $bisaBeli = $maksQty > 0 && $p->toko->buka;
        $prevUrl = url()->previous();
        $fallbackUrl = ($prevUrl && $prevUrl !== url()->current()) ? $prevUrl : route('katalog.index');
        $ratingProduk = $p->rating ?? null;
        $jmlUlasanProduk = (int) ($p->jml_ulasan ?? 0);
        $daftarUlasanProduk = $ulasanProduk ?? collect();
        $stokEfektif = (int) ($p->stok_efektif ?? 0);
        $stokMenipis = $stokEfektif > 0 && $stokEfektif <= 3;
    @endphp

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $fallbackUrl }}"
           onclick="if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }"
           class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1.5 text-sm font-semibold text-orange-700 shadow-sm transition hover:border-orange-600 hover:bg-orange-600 hover:text-white">
            <span aria-hidden="true">←</span>
            <span>Kembali</span>
        </a>

        <nav class="text-sm text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('katalog.index') }}" class="hover:text-orange-600">Katalog Sisa</a>
            <span class="mx-1.5">/</span>
            <a href="{{ route('katalog.index', ['kategori' => $p->kategori_slug]) }}" class="hover:text-orange-600">{{ $p->kategori->nama }}</a>
            <span class="mx-1.5">/</span>
            <span class="text-stone-800">{{ $p->nama }}</span>
        </nav>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-5">

        {{-- ====== VISUAL PRODUK ====== --}}
        <div class="lg:col-span-2">
            <div class="relative aspect-square w-full max-w-[400px] overflow-hidden rounded-3xl shadow-sm {{ $p->latar }}">
                @if ($p->foto)
                    <img src="{{ $p->foto }}" alt="{{ $p->nama }}" class="h-full w-full object-cover">
                @else
                    <div class="grid h-full w-full place-items-center text-9xl" aria-hidden="true">{{ $p->ikon }}</div>
                @endif
                <span class="absolute left-4 top-4 rounded-full bg-red-600 px-3.5 py-1 text-xs font-bold text-white shadow-sm sm:text-sm">DISKON {{ $p->persen }}%</span>
                <span class="absolute right-4 top-4 rounded-full bg-stone-900/85 px-3.5 py-1 text-xs font-medium text-white sm:text-sm">{{ $p->sisa_badge }}</span>
            </div>
        </div>

        {{-- ====== INFORMASI PRODUK & TOKO ====== --}}
        <div class="space-y-2.5 lg:col-span-3">
            <section class="w-full rounded-3xl border border-stone-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-badge tone="orange">{{ $p->kategori->nama }}</x-badge>

                        {{-- Badge Rating Makanan --}}
                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-100 px-3 py-0.5 text-xs font-extrabold text-amber-950">
                            <span class="text-amber-600" aria-hidden="true">★</span>
                            @if (!is_null($ratingProduk) && is_numeric($ratingProduk) && (float) $ratingProduk > 0)
                                <span>{{ number_format((float) $ratingProduk, 1, ',', '.') }}/5</span>
                                <span class="font-semibold text-amber-900">({{ $jmlUlasanProduk }} ulasan)</span>
                            @else
                                <span class="font-semibold text-amber-900">Belum ada rating</span>
                            @endif
                        </span>

                        {{-- Badge Sisa Stok di Samping Rating --}}
                        @if ($stokEfektif < 1)
                            <span class="inline-flex items-center gap-1 rounded-full border border-stone-200 bg-stone-100 px-3 py-0.5 text-xs font-extrabold text-stone-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-stone-400" aria-hidden="true"></span>
                                <span>Habis (0 porsi)</span>
                            </span>
                        @elseif ($stokMenipis)
                            <span class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-3 py-0.5 text-xs font-extrabold text-red-700">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-red-600" aria-hidden="true"></span>
                                <span>Sisa {{ $stokEfektif }} porsi lagi!</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-0.5 text-xs font-extrabold text-emerald-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                <span>Stok {{ $stokEfektif }} porsi</span>
                            </span>
                        @endif
                    </div>

                    <a href="{{ route('toko.show', $p->toko_id) }}" style="font-weight: 900; font-size: 12px;" class="text-xs font-black tracking-tight text-stone-900 transition hover:text-orange-600">{{ $p->toko->nama }}</a>
                </div>

                <h1 class="mt-1.5 bg-gradient-to-r from-stone-950 via-stone-800 to-orange-600 bg-clip-text text-3xl font-black leading-none tracking-tight text-transparent sm:text-[34px]">{{ $p->nama }}</h1>
                <p class="mt-1 text-xs leading-snug text-stone-600">{{ $p->deskripsi }}</p>

                <div class="mt-1.5 flex flex-wrap items-baseline gap-2.5">
                    <span class="inline-block text-2xl font-black tracking-tight text-stone-950 sm:text-3xl" id="harga-satuan" data-harga="{{ $p->harga_diskon }}">{{ $rp($p->harga_diskon) }}</span>
                    <span class="inline-block text-xs font-semibold text-red-600 line-through sm:text-sm">{{ $rp($p->harga_normal) }}</span>
                    <span class="inline-flex items-center rounded-full bg-emerald-600 px-3.5 py-1 text-xs font-extrabold tracking-wide text-white shadow-sm sm:text-sm">Hemat {{ $rp($p->hemat) }} / porsi</span>
                </div>

                {{-- Kalkulator jumlah porsi --}}
                <form method="POST" action="{{ route('keranjang.tambah') }}" class="mt-3 border-t border-stone-100 pt-3" id="form-beli">
                    @csrf
                    <input type="hidden" name="produk_id" value="{{ $p->id }}">

                    @if ($bisaBeli)
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-stone-900 sm:text-sm">Jumlah porsi</p>
                                <p class="text-xs text-stone-500">Sisa stok: {{ $stokEfektif }} porsi{{ $dalamKeranjang ? " · {$dalamKeranjang} sudah di keranjang" : '' }}</p>
                            </div>
                            <div class="flex flex-col items-end">
                                <div class="flex items-center gap-1 rounded-full border border-stone-200 bg-[#FAF8F5] p-0.5">
                                    <button type="button" data-step="-1" aria-label="Kurangi porsi" class="grid h-7 w-7 place-items-center rounded-full bg-white text-stone-700 shadow-sm transition hover:text-orange-600"><x-ikon nama="minus" class="h-3.5 w-3.5" /></button>
                                    <input id="jumlah" name="jumlah" type="number" min="1" max="{{ $maksQty }}" value="1" readonly aria-label="Jumlah porsi"
                                           class="w-9 border-0 bg-transparent p-0 text-center text-sm font-bold text-stone-900 focus:outline-none focus:ring-0">
                                    <button type="button" data-step="1" aria-label="Tambah porsi" class="grid h-7 w-7 place-items-center rounded-full bg-orange-600 text-white shadow-sm transition hover:bg-orange-700"><x-ikon nama="plus" class="h-3.5 w-3.5" /></button>
                                </div>
                                <p id="peringatan-stok" class="mt-1 hidden text-xs font-semibold text-red-600">stok tidak cukup</p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <button type="submit" name="langsung" value="1" class="min-h-10 flex-1 rounded-full bg-orange-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">Bungkus Sekarang</button>
                            <button type="submit" class="min-h-10 flex-1 rounded-full border border-orange-600 bg-white px-4 py-2 text-sm font-bold text-orange-700 transition hover:bg-orange-50">Tambah ke Keranjang</button>
                        </div>
                    @else
                        <div class="rounded-2xl bg-stone-100 px-4 py-2.5 text-center text-xs font-semibold text-stone-700 sm:text-sm">
                            @if (! $p->toko->buka)
                                {{ $p->toko->nama }} sedang tutup, paket belum bisa dipesan.
                            @elseif ($stokEfektif < 1)
                                Paket ini sudah habis atau batas ambilnya telah lewat 🎉
                            @else
                                Semua sisa stok ({{ $stokEfektif }} porsi) sudah ada di keranjang Anda.
                            @endif
                        </div>
                    @endif
                </form>
            </section>

            {{-- ====== TOKO & PICK-UP ====== --}}
            <section class="w-full rounded-3xl border border-stone-200 bg-white p-3.5 shadow-sm sm:p-4">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('toko.show', $p->toko_id) }}" class="group flex items-center gap-2.5">
                        @if (!empty($p->toko->foto))
                            <img src="{{ $p->toko->foto }}" alt="{{ $p->toko->nama }}" class="h-10 w-10 shrink-0 rounded-2xl object-cover shadow-sm">
                        @else
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-orange-50 text-lg" aria-hidden="true">{{ $p->toko->ikon }}</span>
                        @endif
                        <div>
                            <h2 class="text-sm font-bold text-stone-900 transition group-hover:text-orange-600 sm:text-base">{{ $p->toko->nama }}</h2>
                            <p class="text-xs text-stone-500">✔ Mitra terverifikasi BungkusIn · <span class="font-medium text-orange-600 group-hover:underline">Lihat profil toko</span></p>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('favorit.toggle') }}">
                        @csrf
                        <input type="hidden" name="toko" value="{{ $p->toko_id }}">
                        <button type="submit" aria-label="{{ $favorit ? 'Hapus dari favorit' : 'Tambah ke favorit' }}" aria-pressed="{{ $favorit ? 'true' : 'false' }}"
                                class="grid h-9 w-9 place-items-center rounded-full border transition {{ $favorit ? 'border-red-200 bg-red-50 text-red-500' : 'border-stone-200 bg-white text-stone-400 hover:text-red-500' }}">
                            <x-ikon nama="heart" class="h-4 w-4 {{ $favorit ? 'fill-current' : '' }}" />
                        </button>
                    </form>
                </div>

                <dl class="mt-2 space-y-1 text-xs">
                    <div class="flex items-center gap-2"><dt class="text-stone-400"><x-ikon nama="pin" class="h-3.5 w-3.5" /></dt><dd><span class="text-stone-500">Alamat pengambilan:</span> <span class="font-medium text-stone-800">{{ $p->toko->alamat }}</span></dd></div>
                    <div class="flex items-center gap-2"><dt class="text-stone-400"><x-ikon nama="clock" class="h-3.5 w-3.5" /></dt><dd><span class="text-stone-500">Batas pengambilan:</span> <span class="font-medium text-stone-800">{{ $p->batas_ambil->format('H:i') }} WIB</span> · <span class="font-bold text-orange-600" data-countdown="{{ $p->batas_ambil->timestamp * 1000 }}">{{ $p->sisa_badge }}</span></dd></div>
                </dl>

                <p class="mt-2 rounded-2xl bg-emerald-50 px-3 py-1.5 text-xs text-emerald-800">🌱 Ambil sendiri di toko dan tunjukkan kode tiket kepada kasir. Tidak ada pengiriman.</p>
            </section>

            {{-- ====== RATING & ULASAN PEMBELI UNTUK MAKANAN INI ====== --}}
            <section class="w-full rounded-3xl border border-stone-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-stone-900 sm:text-base">Rating &amp; Ulasan Makanan Ini</h2>
                        <p class="text-xs text-stone-500">Penilaian pelanggan yang sudah menyelesaikan pesanan {{ $p->nama }}.</p>
                    </div>

                    @if (!is_null($ratingProduk) && is_numeric($ratingProduk) && (float) $ratingProduk > 0)
                        <div class="inline-flex items-center gap-1.5 rounded-2xl border border-amber-200 bg-amber-50 px-3 py-1.5">
                            <span class="text-base text-amber-500" aria-hidden="true">★</span>
                            <span class="text-sm font-black text-stone-900">{{ number_format((float) $ratingProduk, 1, ',', '.') }}</span>
                            <span class="text-xs text-stone-500">/ 5 · {{ $jmlUlasanProduk }} ulasan</span>
                        </div>
                    @endif
                </div>

                @if ($daftarUlasanProduk->isEmpty())
                    <div class="mt-3 rounded-2xl bg-[#FAF8F5] px-4 py-4 text-center text-xs text-stone-500">
                        Belum ada ulasan pembeli untuk makanan ini. Jadilah yang pertama memberi rating setelah pesanan selesai!
                    </div>
                @else
                    <div class="mt-3 space-y-2.5">
                        @foreach ($daftarUlasanProduk as $u)
                            <article class="rounded-2xl border border-stone-100 bg-[#FAF8F5]/80 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-orange-100 text-xs font-extrabold text-orange-700">
                                            {{ $u->inisial }}
                                        </span>
                                        <div>
                                            <p class="text-xs font-bold text-stone-900">{{ $u->nama }}</p>
                                            <p class="text-[11px] text-stone-400">Membeli {{ $u->qty }} porsi · {{ $u->tanggal_teks }}</p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-950">
                                        <span class="text-amber-600" aria-hidden="true">★</span>
                                        <span>{{ $u->rating }}/5</span>
                                    </span>
                                </div>

                                @if (!empty($u->comment))
                                    <p class="mt-2 text-xs leading-relaxed text-stone-700">“{{ $u->comment }}”</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- ====== PAKET LAIN ====== --}}
    @if ($lainnya->isNotEmpty())
        <section class="mt-8">
            <h2 class="text-xl font-bold text-stone-900 sm:text-2xl">Paket {{ $p->kategori->nama }} Lainnya</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($lainnya as $l) <x-produk-card :p="$l" /> @endforeach
            </div>
        </section>
    @endif
@endsection

@push('scripts')
@if ($bisaBeli)
<script>
    (function () {
        const input = document.getElementById('jumlah');
        const peringatan = document.getElementById('peringatan-stok');
        const maks = parseInt(input.max, 10);

        document.querySelectorAll('[data-step]').forEach((btn) => btn.addEventListener('click', () => {
            const step = parseInt(btn.dataset.step, 10);
            const sekarang = parseInt(input.value, 10);
            const target = sekarang + step;

            if (step > 0 && target > maks) {
                input.value = maks;
                peringatan.classList.remove('hidden');
                return;
            }

            const baru = Math.min(maks, Math.max(1, target));
            input.value = baru;
            if (baru <= maks) {
                peringatan.classList.add('hidden');
            }
        }));
    })();
</script>
@endif
@endpush