@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
    @php
        $badgeStyleMap = [
            'pending'     => 'background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
            'aktif'       => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'lunas'       => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'selesai'     => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'kedaluwarsa' => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
            'dibatalkan'  => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
        ];
        $labelStatus = [
            'pending'     => 'Menunggu Pembayaran',
            'aktif'       => 'Aktif',
            'lunas'       => 'Lunas',
            'selesai'     => 'Selesai',
            'kedaluwarsa' => 'Kedaluwarsa',
            'dibatalkan'  => 'Dibatalkan',
        ];

        $jumlahSemua = $riwayat->count();
        $jumlahSelesai = $riwayat->filter(fn ($t) => strtolower(trim((string) ($t->status ?? ''))) === 'selesai')->count();
        $jumlahKedaluwarsa = $riwayat->filter(fn ($t) => strtolower(trim((string) ($t->status ?? ''))) === 'kedaluwarsa')->count();
        $modalPayloadList = [];
        $fotoProfilAktif = !empty($profil->foto) ? $profil->foto : (auth()->user()?->avatar_display_url ?? null);
    @endphp

    <style>
        .profil-stat-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.75rem;
        }

        @media (min-width: 640px) {
            .profil-stat-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .profil-two-col {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }

        @media (min-width: 1024px) {
            .profil-two-col {
                grid-template-columns: minmax(0, 1.05fr) minmax(0, 1.15fr);
            }
        }

        .profil-card {
            background-color: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 1rem;
            overflow: hidden;
        }

        .profil-card-header {
            background-color: #FAF8F5;
            border-bottom: 1px solid #f5f5f4;
        }

        .profil-input {
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid #e7e5e4;
            background-color: #ffffff;
            padding: 0.5rem 0.875rem;
            font-size: 0.875rem;
            color: #1c1917;
        }

        .profil-input:focus {
            outline: none;
            border-color: #fb923c;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.14);
        }

        #list-riwayat-transaksi .item-riwayat-trx + .item-riwayat-trx {
            border-top: 1px solid #e7e5e4;
        }

        .trx-items-horizontal {
            display: flex;
            flex-wrap: wrap;
            gap: 0.625rem;
        }

        .trx-item-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            background-color: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 0.875rem;
            padding: 0.4rem 0.7rem;
            max-width: 100%;
        }

        .modal-rating-scroll::-webkit-scrollbar {
            width: 6px;
        }

        .modal-rating-scroll::-webkit-scrollbar-thumb {
            background-color: #d6d3d1;
            border-radius: 9999px;
        }
    </style>

    <div class="space-y-6">
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Profil Saya</h1>
                <p class="mt-0.5 text-sm text-stone-500">Kelola data diri, foto profil, dan riwayat transaksi Anda.</p>
            </div>
            <a href="{{ route('tiket.index') }}"
               style="border: 1px solid #e7e5e4;"
               class="inline-flex shrink-0 items-center justify-center rounded-full bg-white px-4 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-600 sm:text-sm">
                Lihat Tiket Aktif
            </a>
        </div>

        {{-- Statistik Ringkas --}}
        <div class="profil-stat-grid">
            <div class="profil-card px-5 py-4">
                <p class="text-xs font-medium text-stone-500">Total Transaksi</p>
                <p class="mt-1 text-2xl font-bold text-stone-900 tabular-nums">{{ $statistik->total_transaksi }}</p>
            </div>
            <div class="profil-card px-5 py-4">
                <p class="text-xs font-medium text-stone-500">Tiket Aktif</p>
                <p class="mt-1 text-2xl font-bold text-orange-600 tabular-nums">{{ $statistik->tiket_aktif }}</p>
            </div>
            <div class="profil-card px-5 py-4">
                <p class="text-xs font-medium text-stone-500">Total Belanja Surplus</p>
                <p class="mt-1 text-2xl font-bold text-stone-900 tabular-nums">{{ $rp($statistik->total_belanja) }}</p>
            </div>
        </div>

        {{-- Sebelah-Sebelahan: Edit Profil (Kiri) & Riwayat Transaksi (Kanan) --}}
        <div class="profil-two-col">
            {{-- KIRI: EDIT PROFIL --}}
            <section class="profil-card min-w-0">
                <div class="profil-card-header flex items-center gap-3.5 px-5 py-4">
                    <div class="relative shrink-0">
                        @if (!empty($fotoProfilAktif))
                            <img id="preview-avatar"
                                 src="{{ $fotoProfilAktif }}"
                                 alt="{{ $profil->nama }}"
                                 style="border: 1px solid #fed7aa;"
                                 class="h-14 w-14 rounded-full object-cover"
                                 onerror="this.classList.add('hidden'); document.getElementById('fallback-avatar')?.classList.remove('hidden'); document.getElementById('fallback-avatar')?.classList.add('flex');">
                            <div id="fallback-avatar"
                                 style="border: 1px solid #fed7aa;"
                                 class="hidden h-14 w-14 items-center justify-center rounded-full bg-orange-100 text-lg font-bold text-orange-700">
                                {{ $profil->inisial }}
                            </div>
                        @else
                            <img id="preview-avatar"
                                 src=""
                                 alt="{{ $profil->nama }}"
                                 style="border: 1px solid #fed7aa;"
                                 class="hidden h-14 w-14 rounded-full object-cover">
                            <div id="fallback-avatar"
                                 style="border: 1px solid #fed7aa;"
                                 class="flex h-14 w-14 items-center justify-center rounded-full bg-orange-100 text-lg font-bold text-orange-700">
                                {{ $profil->inisial }}
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <h2 class="truncate text-base font-bold text-stone-900">{{ $profil->nama }}</h2>
                        <p class="truncate text-xs text-stone-500">
                            {{ $profil->email !== '' ? $profil->email : 'Email belum diatur' }}
                        </p>
                        @if ($profil->telepon !== '')
                            <p class="mt-0.5 text-xs text-stone-400">{{ $profil->telepon }}</p>
                        @endif
                    </div>
                </div>

                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 p-5">
                    @csrf

                    <div>
                        <label for="foto_profil" class="block text-xs font-semibold text-stone-700">
                            Ganti Foto Profil
                        </label>
                        <input id="foto_profil"
                               name="foto_profil"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               onchange="previewFotoProfil(this)"
                               style="border: 1px solid #e7e5e4;"
                               class="mt-1.5 block w-full rounded-xl bg-[#FAF8F5] px-3 py-1.5 text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-orange-700">
                        <p class="mt-1 text-[11px] text-stone-400">JPG, PNG, atau WEBP · maks. 2 MB</p>

                        @if (!empty($fotoProfilAktif))
                            <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-red-600">
                                <input type="checkbox" name="hapus_foto" value="1" class="rounded border-stone-300 text-red-600 focus:ring-red-500">
                                <span>Hapus foto profil saat ini</span>
                            </label>
                        @endif
                    </div>

                    <div>
                        <label for="nama" class="block text-xs font-semibold text-stone-700">
                            Nama Lengkap
                        </label>
                        <input id="nama"
                               name="nama"
                               type="text"
                               required
                               value="{{ old('nama', $profil->nama) }}"
                               class="profil-input mt-1.5">
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-stone-700">
                            Email
                        </label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email', $profil->email) }}"
                               placeholder="nama@email.com"
                               class="profil-input mt-1.5">
                    </div>

                    <div>
                        <label for="telepon" class="block text-xs font-semibold text-stone-700">
                            No. HP / WhatsApp
                        </label>
                        <input id="telepon"
                               name="telepon"
                               type="text"
                               value="{{ old('telepon', $profil->telepon) }}"
                               placeholder="08xxxxxxxxxx"
                               class="profil-input mt-1.5">
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold text-stone-700">
                            Alamat / Area Pick-Up
                        </label>
                        <textarea id="alamat"
                                  name="alamat"
                                  rows="2"
                                  placeholder="Alamat atau patokan area sekitar Anda"
                                  class="profil-input mt-1.5">{{ old('alamat', $profil->alamat) }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full rounded-full bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-700">
                        Simpan Perubahan
                    </button>
                </form>
            </section>

            {{-- KANAN: RIWAYAT TRANSAKSI + FILTER SELESAI / KEDALUWARSA --}}
            <section class="profil-card min-w-0">
                <div class="profil-card-header space-y-3 px-5 py-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-stone-900">Riwayat Transaksi</h2>
                            <p class="mt-0.5 text-[11px] text-stone-500">Pesanan berstatus Selesai dapat langsung diberi rating makanan &amp; toko.</p>
                        </div>
                        <span id="counter-riwayat-tampil" class="text-xs font-medium text-stone-500">{{ $jumlahSemua }} transaksi</span>
                    </div>

                    @if ($riwayat->isNotEmpty())
                        <div id="filter-riwayat-tabs" class="flex flex-wrap items-center gap-1.5">
                            <button type="button"
                                    data-filter="semua"
                                    onclick="filterRiwayatTransaksi('semua')"
                                    class="btn-filter-trx cursor-pointer rounded-full bg-orange-600 px-3 py-1 text-xs font-bold text-white transition">
                                Semua ({{ $jumlahSemua }})
                            </button>
                            <button type="button"
                                    data-filter="selesai"
                                    onclick="filterRiwayatTransaksi('selesai')"
                                    class="btn-filter-trx cursor-pointer rounded-full border border-stone-200 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-600">
                                Selesai ({{ $jumlahSelesai }})
                            </button>
                            <button type="button"
                                    data-filter="kedaluwarsa"
                                    onclick="filterRiwayatTransaksi('kedaluwarsa')"
                                    class="btn-filter-trx cursor-pointer rounded-full border border-stone-200 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-red-300 hover:text-red-600">
                                Kedaluwarsa ({{ $jumlahKedaluwarsa }})
                            </button>
                        </div>
                    @endif
                </div>

                @if ($riwayat->isEmpty())
                    <div class="px-6 py-14 text-center">
                        <p class="text-sm font-semibold text-stone-800">Belum ada riwayat transaksi</p>
                        <p class="mt-1 text-xs text-stone-500">Pesanan makanan surplus Anda akan muncul di sini.</p>
                        <a href="{{ route('katalog.index') }}"
                           class="mt-4 inline-flex rounded-full bg-orange-600 px-5 py-2 text-xs font-semibold text-white transition hover:bg-orange-700">
                            Jelajahi Katalog
                        </a>
                    </div>
                @else
                    <div id="list-riwayat-transaksi">
                        @foreach ($riwayat as $trx)
                            @php
                                $statusTrx = strtolower(trim((string) ($trx->status ?? '')));
                                $teksStatus = $labelStatus[$statusTrx] ?? ($statusTrx !== '' ? ucfirst($statusTrx) : 'Status');
                                $styleBadge = $badgeStyleMap[$statusTrx] ?? 'background-color: #f5f5f4; color: #44403c; border: 1px solid #d6d3d1;';
                                $tokoIdTrx = (int) ($trx->toko_id ?? 0);
                                $trxSlug = Str::slug($trx->kode);
                                $ulasanTrx = $trx->ulasan ?? null;
                                $ratingAwal = (int) ($ulasanTrx->rating ?? 5);
                                $komentarAwal = (string) ($ulasanTrx->comment ?? '');
                                $itemRatingsAwal = is_array($ulasanTrx->item_ratings ?? null) ? $ulasanTrx->item_ratings : [];

                                $itemsNormalized = collect($trx->items ?? [])->values()->map(function ($it, $idx) use ($itemRatingsAwal, $ratingAwal) {
                                    $fotoItem = is_array($it) ? ($it['foto'] ?? null) : ($it->foto ?? null);
                                    $ikonItem = is_array($it) ? ($it['ikon'] ?? '🍽️') : ($it->ikon ?? '🍽️');
                                    $namaItem = is_array($it) ? ($it['nama'] ?? 'Item') : ($it->nama ?? 'Item');
                                    $qtyItem  = max(1, (int) (is_array($it) ? ($it['qty'] ?? 1) : ($it->qty ?? 1)));
                                    $produkId = (int) (is_array($it) ? ($it['produk_id'] ?? 0) : ($it->produk_id ?? 0));
                                    $slugItem = (string) (is_array($it) ? ($it['slug'] ?? '') : ($it->slug ?? ''));

                                    $ratingItemAwal = $ratingAwal;
                                    $komentarItemAwal = '';
                                    foreach ($itemRatingsAwal as $ir) {
                                        $irArr = is_array($ir) ? $ir : (array) $ir;
                                        $cocokProduk = $produkId > 0 && (int) ($irArr['produk_id'] ?? 0) === $produkId;
                                        $cocokNama = Str::lower(trim((string) ($irArr['nama'] ?? ''))) === Str::lower(trim((string) $namaItem));
                                        if ($cocokProduk || $cocokNama) {
                                            $ratingItemAwal = max(1, min(5, (int) ($irArr['rating'] ?? $ratingAwal)));
                                            $komentarItemAwal = (string) ($irArr['comment'] ?? $irArr['ulasan'] ?? '');
                                            break;
                                        }
                                    }

                                    return [
                                        'index'     => $idx,
                                        'produk_id' => $produkId,
                                        'slug'      => $slugItem,
                                        'nama'      => (string) $namaItem,
                                        'qty'       => $qtyItem,
                                        'foto'      => $fotoItem,
                                        'ikon'      => (string) $ikonItem,
                                        'rating'    => $ratingItemAwal,
                                        'comment'   => $komentarItemAwal,
                                    ];
                                })->all();

                                if ($statusTrx === 'selesai' && $tokoIdTrx > 0) {
                                    $modalPayloadList[$trxSlug] = [
                                        'slug'         => $trxSlug,
                                        'kode'         => (string) $trx->kode,
                                        'toko_id'      => $tokoIdTrx,
                                        'toko_nama'    => (string) $trx->toko,
                                        'action_url'   => route('toko.rating.store', $tokoIdTrx),
                                        'store_rating' => $ratingAwal,
                                        'comment'      => $komentarAwal,
                                        'is_edit'      => (bool) $ulasanTrx,
                                        'items'        => $itemsNormalized,
                                    ];
                                }
                            @endphp
                            <div data-trx-status="{{ $statusTrx }}" class="item-riwayat-trx p-5 transition hover:bg-stone-50/40">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span style="border: 1px solid #e7e5e4;" class="rounded-md bg-[#FAF8F5] px-2.5 py-0.5 font-mono text-xs font-semibold text-stone-800">
                                                {{ $trx->kode }}
                                            </span>
                                            <span class="truncate text-xs text-stone-400">{{ $trx->order_id }}</span>
                                        </div>

                                        <p class="mt-2 truncate text-sm font-bold text-stone-900">
                                            @if ($tokoIdTrx > 0)
                                                <a href="{{ route('toko.show', $tokoIdTrx) }}" class="transition hover:text-orange-600">
                                                    {{ $trx->toko }}
                                                </a>
                                            @else
                                                {{ $trx->toko }}
                                            @endif
                                        </p>

                                        <p class="mt-0.5 text-xs text-stone-400">
                                            {{ $trx->dibuat->translatedFormat('d M Y, H:i') }} WIB · {{ $trx->metode }}
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 flex-col items-end justify-between gap-2 text-right">
                                        <span style="{{ $styleBadge }}" class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold leading-5">
                                            @if ($statusTrx === 'selesai')
                                                <span>✓</span>
                                            @endif
                                            <span>{{ $teksStatus }}</span>
                                        </span>
                                        <p class="text-sm font-extrabold text-orange-600 tabular-nums">
                                            {{ $rp($trx->total) }}
                                        </p>
                                    </div>
                                </div>

                                @if (!empty($trx->items))
                                    <div style="background-color: #FAF8F5; border: 1px solid #f5f5f4;" class="mt-3.5 rounded-2xl p-3">
                                        <div class="trx-items-horizontal">
                                            @foreach ($trx->items as $it)
                                                @php
                                                    $fotoItem = is_array($it) ? ($it['foto'] ?? null) : ($it->foto ?? null);
                                                    $ikonItem = is_array($it) ? ($it['ikon'] ?? '🍽️') : ($it->ikon ?? '🍽️');
                                                    $namaItem = is_array($it) ? ($it['nama'] ?? 'Item') : ($it->nama ?? 'Item');
                                                    $qtyItem  = is_array($it) ? ($it['qty'] ?? 1) : ($it->qty ?? 1);
                                                @endphp
                                                <div class="trx-item-pill">
                                                    @if (!empty($fotoItem))
                                                        <img src="{{ $fotoItem }}"
                                                             alt="{{ $namaItem }}"
                                                             loading="lazy"
                                                             class="h-7 w-7 shrink-0 rounded-lg border border-stone-200 bg-stone-100 object-cover"
                                                             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.classList.add('inline-flex');">
                                                        <span class="hidden h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-xs" aria-hidden="true">{{ $ikonItem }}</span>
                                                    @else
                                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-xs" aria-hidden="true">{{ $ikonItem }}</span>
                                                    @endif
                                                    <span class="max-w-[140px] truncate text-xs font-semibold text-stone-800 sm:text-sm">{{ $namaItem }}</span>
                                                    <span class="shrink-0 rounded-full bg-[#FAF8F5] px-2 py-0.5 text-[11px] font-bold text-stone-500 border border-stone-200/80 tabular-nums">
                                                        × {{ $qtyItem }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- BLOK RATING & ULASAN UNTUK PESANAN SELESAI --}}
                                @if ($statusTrx === 'selesai' && $tokoIdTrx > 0)
                                    @php
                                        $ringkasanItemUlasan = collect($itemsNormalized)->filter(fn ($ni) => !empty($ni['comment']))->values();
                                    @endphp
                                    <div style="background-color: #FFFBF5; border: 1px solid #fde68a;" class="mt-3.5 rounded-2xl p-4">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span style="background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide">
                                                        ✓ Pesanan Selesai
                                                    </span>
                                                    @if ($ulasanTrx)
                                                        <span style="background-color: #fef3c7; color: #78350f; border: 1px solid #fcd34d;" class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-extrabold">
                                                            <span>★</span>
                                                            <span>Toko {{ $ulasanTrx->rating }}/5</span>
                                                        </span>
                                                    @endif
                                                </div>

                                                <p class="mt-1.5 text-xs font-extrabold text-stone-900 sm:text-sm">
                                                    {{ $ulasanTrx ? 'Rating & Ulasan Anda untuk Pesanan Ini' : 'Beri Rating Makanan & Toko' }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] text-stone-600">
                                                    {{ $ulasanTrx ? 'Rating makanan & toko sudah tersimpan. Klik Edit Rating untuk memperbarui kapan saja.' : 'Pesanan sudah diterima—beri rating untuk setiap makanan yang dibeli serta toko.' }}
                                                </p>
                                            </div>

                                            <button type="button"
                                                    onclick="bukaModalRating('{{ $trxSlug }}')"
                                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full bg-orange-600 px-4 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-orange-700">
                                                <span>★</span>
                                                <span>{{ $ulasanTrx ? 'Edit Rating' : 'Beri Rating' }}</span>
                                            </button>
                                        </div>

                                        @if ($ulasanTrx && $komentarAwal !== '')
                                            <div style="background-color: #ffffff; border: 1px solid #fde68a;" class="mt-3 rounded-xl px-3.5 py-2.5">
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Ulasan Toko</p>
                                                <p class="mt-0.5 text-xs font-medium text-stone-800">“{{ $komentarAwal }}”</p>
                                            </div>
                                        @endif

                                        @if ($ringkasanItemUlasan->isNotEmpty())
                                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                                @foreach ($ringkasanItemUlasan as $riu)
                                                    <span style="background-color: #ffffff; border: 1px solid #fde68a;" class="inline-flex max-w-full items-center gap-1.5 rounded-xl px-2.5 py-1 text-[11px] text-stone-700">
                                                        <span class="font-bold text-amber-800">★ {{ $riu['rating'] }}/5</span>
                                                        <span class="font-semibold text-stone-900">{{ $riu['nama'] }}:</span>
                                                        <span class="truncate text-stone-600">“{{ $riu['comment'] }}”</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div id="empty-filter-riwayat" class="hidden px-6 py-12 text-center">
                        <p id="empty-filter-title" class="text-sm font-semibold text-stone-800">Tidak ada transaksi pada filter ini</p>
                        <p class="mt-1 text-xs text-stone-500">Coba pilih filter status transaksi lainnya.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- LAMAN MENGAMBANG (MODAL) BERI RATING MAKANAN & TOKO --}}
    <div id="modal-rating-pesanan"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-rating-judul"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-950/60 p-4 backdrop-blur-[2px]">
        <div class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-2xl">
            {{-- Header Modal --}}
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 bg-[#FAF8F5] px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-orange-600">Rating &amp; Ulasan Pesanan</p>
                    <h2 id="modal-rating-judul" class="mt-0.5 text-lg font-black text-stone-900">Beri Rating Makanan &amp; Toko</h2>
                    <p id="modal-rating-subjudul" class="mt-0.5 text-xs text-stone-500"></p>
                </div>
                <button type="button"
                        onclick="tutupModalRating()"
                        aria-label="Tutup modal rating"
                        class="grid h-9 w-9 shrink-0 cursor-pointer place-items-center rounded-full border border-stone-200 bg-white text-stone-500 transition hover:border-stone-300 hover:text-stone-900">
                    ✕
                </button>
            </div>

            {{-- Form Modal --}}
            <form id="form-modal-rating" method="POST" action="" class="modal-rating-scroll flex-1 space-y-5 overflow-y-auto px-6 py-5">
                @csrf
                <input type="hidden" name="ticket_code" id="modal-ticket-code" value="">
                <input type="hidden" name="rating" id="modal-store-rating-input" value="5">

                {{-- Bagian 1: Rating & Ulasan Masing-Masing Makanan yang Dibeli --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-extrabold uppercase tracking-wider text-stone-800">
                            1. Rating &amp; Ulasan Makanan yang Dibeli
                        </label>
                        <span class="text-[11px] text-stone-400">1–5 bintang &amp; ulasan per item</span>
                    </div>
                    <div id="modal-daftar-makanan" class="space-y-3"></div>
                </div>

                {{-- Bagian 2: Rating & Ulasan untuk Toko --}}
                <div style="background-color: #FFFBF5; border: 1px solid #fde68a;" class="rounded-2xl p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-amber-900">
                                2. Rating &amp; Ulasan untuk Toko
                            </p>
                            <p id="modal-nama-toko-label" class="mt-0.5 text-sm font-bold text-stone-900"></p>
                        </div>
                        <span id="modal-store-rating-teks" style="background-color: #fef3c7; color: #78350f;" class="rounded-full px-3 py-1 text-xs font-extrabold">
                            5/5 ★
                        </span>
                    </div>

                    <div id="modal-grup-bintang-toko" class="mt-3 flex flex-wrap items-center gap-1.5">
                        @for ($b = 1; $b <= 5; $b++)
                            <button type="button"
                                    data-bintang-toko="{{ $b }}"
                                    onclick="setRatingTokoModal({{ $b }})"
                                    class="btn-bintang-toko inline-flex cursor-pointer items-center gap-1 rounded-full border px-3 py-1.5 text-xs font-bold transition">
                                <span>★</span>
                                <span>{{ $b }}</span>
                            </button>
                        @endfor
                    </div>

                    <div class="mt-3">
                        <label for="modal-comment-input" class="block text-[11px] font-bold text-stone-800">
                            Ulasan untuk Toko (Opsional)
                        </label>
                        <textarea id="modal-comment-input"
                                  name="comment"
                                  rows="2"
                                  maxlength="500"
                                  placeholder="Tulis ulasan pelayanan toko, proses pick-up, atau kemasan..."
                                  class="profil-input mt-1 text-xs"></textarea>
                    </div>
                </div>

                {{-- Footer Aksi Modal --}}
                <div class="flex items-center justify-end gap-2.5 border-t border-stone-100 pt-4">
                    <button type="button"
                            onclick="tutupModalRating()"
                            class="cursor-pointer rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="cursor-pointer rounded-full bg-orange-600 px-5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-orange-700">
                        Kirim Rating
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const DATA_MODAL_RATING = @json($modalPayloadList);
    let modalItemRatingsState = [];

    function previewFotoProfil(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = document.getElementById('preview-avatar');
            const fallback = document.getElementById('fallback-avatar');
            if (img && e.target && e.target.result) {
                img.src = e.target.result;
                img.classList.remove('hidden');
            }
            if (fallback) {
                fallback.classList.add('hidden');
                fallback.classList.remove('flex');
            }
        };
        reader.readAsDataURL(input.files[0]);
    }

    function escapeHtmlModal(teks) {
        return String(teks ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderDaftarMakananModal() {
        const container = document.getElementById('modal-daftar-makanan');
        if (!container) return;

        if (!modalItemRatingsState.length) {
            container.innerHTML = '<div style="background-color: #FFFBF5; border: 1px solid #fde68a;" class="rounded-2xl px-4 py-3 text-xs text-stone-500">Tidak ada rincian item makanan pada transaksi ini.</div>';
            return;
        }

        container.innerHTML = modalItemRatingsState.map((item, idx) => {
            const thumb = item.foto
                ? `<img src="${escapeHtmlModal(item.foto)}" alt="${escapeHtmlModal(item.nama)}" style="border: 1px solid #fde68a;" class="h-11 w-11 shrink-0 rounded-xl object-cover">`
                : `<span style="background-color: #fef3c7; border: 1px solid #fde68a;" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-base">${escapeHtmlModal(item.ikon || '🍽️')}</span>`;

            const starsHtml = [1, 2, 3, 4, 5].map((b) => {
                const aktif = Number(item.rating) === b;
                const styleStr = aktif
                    ? 'background-color: #fef3c7; border-color: #f59e0b; color: #78350f;'
                    : 'background-color: #ffffff; border-color: #e7e5e4; color: #44403c;';
                return `<button type="button"
                                onclick="setRatingItemModal(${idx}, ${b})"
                                style="${styleStr}"
                                class="inline-flex cursor-pointer items-center gap-0.5 rounded-full border px-2.5 py-1 text-xs font-bold transition hover:border-amber-300">
                            <span>★</span>
                            <span>${b}</span>
                        </button>`;
            }).join('');

            return `<div style="background-color: #FFFBF5; border: 1px solid #fde68a;" class="rounded-2xl p-4">
                        <input type="hidden" name="item_ratings[${idx}][produk_id]" value="${Number(item.produk_id || 0)}">
                        <input type="hidden" name="item_ratings[${idx}][slug]" value="${escapeHtmlModal(item.slug || '')}">
                        <input type="hidden" name="item_ratings[${idx}][nama]" value="${escapeHtmlModal(item.nama)}">
                        <input type="hidden" id="modal-item-rating-val-${idx}" name="item_ratings[${idx}][rating]" value="${Number(item.rating || 5)}">

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                ${thumb}
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-stone-900">${escapeHtmlModal(item.nama)}</p>
                                    <p class="text-xs text-stone-500">Jumlah: ${Number(item.qty || 1)} porsi</p>
                                </div>
                            </div>
                            <span id="modal-item-rating-badge-${idx}" style="background-color: #fef3c7; color: #78350f;" class="rounded-full px-3 py-1 text-xs font-extrabold">
                                ${Number(item.rating)}/5 ★
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            ${starsHtml}
                        </div>

                        <div class="mt-3">
                            <label for="modal-item-comment-${idx}" class="block text-[11px] font-bold text-stone-800">
                                Ulasan untuk ${escapeHtmlModal(item.nama)} (tampil di halaman detail produk)
                            </label>
                            <textarea id="modal-item-comment-${idx}"
                                      name="item_ratings[${idx}][comment]"
                                      rows="2"
                                      maxlength="300"
                                      oninput="updateKomentarItemModal(${idx}, this.value)"
                                      placeholder="Tulis ulasan rasa, tekstur, atau porsi ${escapeHtmlModal(item.nama)}..."
                                      class="profil-input mt-1 text-xs">${escapeHtmlModal(item.comment || '')}</textarea>
                        </div>
                    </div>`;
        }).join('');
    }

    function updateKomentarItemModal(idx, teks) {
        if (!modalItemRatingsState[idx]) return;
        modalItemRatingsState[idx].comment = String(teks ?? '');
    }

    function setRatingItemModal(idx, nilai) {
        if (!modalItemRatingsState[idx]) return;
        modalItemRatingsState[idx].rating = Math.max(1, Math.min(5, parseInt(nilai, 10) || 5));
        renderDaftarMakananModal();
    }

    function setRatingTokoModal(nilai) {
        const angka = Math.max(1, Math.min(5, parseInt(nilai, 10) || 5));
        const input = document.getElementById('modal-store-rating-input');
        const teks = document.getElementById('modal-store-rating-teks');
        const buttons = document.querySelectorAll('#modal-grup-bintang-toko .btn-bintang-toko');

        if (input) input.value = String(angka);
        if (teks) teks.textContent = `${angka}/5 ★`;

        buttons.forEach((btn) => {
            const b = parseInt(btn.dataset.bintangToko || '0', 10);
            const aktif = b === angka;
            btn.style.backgroundColor = aktif ? '#fef3c7' : '#ffffff';
            btn.style.borderColor = aktif ? '#f59e0b' : '#e7e5e4';
            btn.style.color = aktif ? '#78350f' : '#44403c';
        });
    }

    function bukaModalRating(slug) {
        const data = DATA_MODAL_RATING[slug];
        const modal = document.getElementById('modal-rating-pesanan');
        const form = document.getElementById('form-modal-rating');
        if (!data || !modal || !form) return;

        form.action = data.action_url;
        document.getElementById('modal-ticket-code').value = data.kode || '';
        document.getElementById('modal-rating-judul').textContent = data.is_edit
            ? 'Edit Rating Makanan & Toko'
            : 'Beri Rating Makanan & Toko';
        document.getElementById('modal-rating-subjudul').textContent = `Kode Tiket ${data.kode} · ${data.toko_nama}`;
        document.getElementById('modal-nama-toko-label').textContent = data.toko_nama || 'Toko';
        document.getElementById('modal-comment-input').value = data.comment || '';

        modalItemRatingsState = (Array.isArray(data.items) ? data.items : []).map((it) => ({
            produk_id: Number(it.produk_id || 0),
            slug: String(it.slug || ''),
            nama: String(it.nama || 'Item'),
            qty: Math.max(1, Number(it.qty || 1)),
            foto: it.foto || null,
            ikon: it.ikon || '🍽️',
            rating: Math.max(1, Math.min(5, Number(it.rating || data.store_rating || 5))),
            comment: String(it.comment || ''),
        }));

        renderDaftarMakananModal();
        setRatingTokoModal(Number(data.store_rating || 5));

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function tutupModalRating() {
        const modal = document.getElementById('modal-rating-pesanan');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupModalRating();
        }
    });

    document.getElementById('modal-rating-pesanan')?.addEventListener('click', function (e) {
        if (e.target === this) {
            tutupModalRating();
        }
    });

    function filterRiwayatTransaksi(mode) {
        const target = (mode || 'semua').toLowerCase();
        const items = document.querySelectorAll('#list-riwayat-transaksi .item-riwayat-trx');
        const tombolFilter = document.querySelectorAll('#filter-riwayat-tabs .btn-filter-trx');
        const counter = document.getElementById('counter-riwayat-tampil');
        const emptyBox = document.getElementById('empty-filter-riwayat');
        const emptyTitle = document.getElementById('empty-filter-title');

        let tampilCount = 0;

        items.forEach((el) => {
            const st = (el.dataset.trxStatus || '').toLowerCase();
            const cocok = target === 'semua' || st === target;
            el.classList.toggle('hidden', !cocok);
            if (cocok) {
                tampilCount++;
            }
        });

        tombolFilter.forEach((btn) => {
            const aktif = (btn.dataset.filter || '') === target;
            btn.className = aktif
                ? 'btn-filter-trx cursor-pointer rounded-full bg-orange-600 px-3 py-1 text-xs font-bold text-white transition'
                : 'btn-filter-trx cursor-pointer rounded-full border border-stone-200 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-600';
        });

        if (counter) {
            counter.textContent = `${tampilCount} transaksi`;
        }

        if (emptyBox) {
            emptyBox.classList.toggle('hidden', tampilCount > 0);
            if (tampilCount === 0 && emptyTitle) {
                if (target === 'selesai') {
                    emptyTitle.textContent = 'Belum ada riwayat transaksi berstatus Selesai';
                } else if (target === 'kedaluwarsa') {
                    emptyTitle.textContent = 'Belum ada riwayat transaksi berstatus Kedaluwarsa';
                } else {
                    emptyTitle.textContent = 'Tidak ada transaksi pada filter ini';
                }
            }
        }
    }
</script>
@endpush