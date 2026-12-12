{{-- Kartu produk surplus. Pemakaian: <x-produk-card :p="$produk" /> --}}
@props(['p'])
@php
    $stokTersisa = max(0, (int) data_get($p, 'stok', data_get($p, 'stok_efektif', data_get($p, 'stock', 0))));
    $tokoBuka = (bool) data_get($p, 'toko.buka', true);
    $tidakTersedia = $stokTersisa < 1 || ! $tokoBuka;
    $ratingNilai = data_get($p, 'rating');
    $jmlUlasan = (int) data_get($p, 'jml_ulasan', 0);
    $stokMenipis = $stokTersisa > 0 && $stokTersisa <= 3;
    $persenDiskon = (int) data_get($p, 'persen', 0);
    $hargaDiskon = (int) data_get($p, 'harga_diskon', 0);
    $hargaNormal = (int) data_get($p, 'harga_normal', 0);
    $slugProduk = data_get($p, 'slug');
    $urlDetail = $slugProduk ? route('produk.show', $slugProduk) : '#';
@endphp
<article class="group flex flex-col overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <a href="{{ $urlDetail }}" class="relative block aspect-4/3 overflow-hidden {{ data_get($p, 'latar', 'bg-stone-100') }}">
        @if (data_get($p, 'foto'))
            <img src="{{ data_get($p, 'foto') }}" alt="{{ data_get($p, 'nama', 'Produk') }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="grid h-full w-full place-items-center text-6xl transition duration-300 group-hover:scale-110" aria-hidden="true">{{ data_get($p, 'ikon', '🍽️') }}</div>
        @endif

        @if ($persenDiskon === 100 || $hargaDiskon === 0)
            <span class="absolute left-3 top-3 rounded-full bg-emerald-600 px-3 py-1 text-xs font-bold text-white shadow-sm">GRATIS (100%)</span>
        @elseif ($persenDiskon > 0)
            <span class="absolute left-3 top-3 rounded-full bg-red-600 px-3 py-1 text-xs font-bold text-white shadow-sm">DISKON {{ $persenDiskon }}%</span>
        @endif

        <span class="absolute right-3 top-3 rounded-full bg-stone-900/85 px-3 py-1 text-xs font-medium text-white">{{ data_get($p, 'sisa_badge', '') }}</span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="text-xs font-medium text-stone-500">{{ data_get($p, 'toko.nama', 'Mitra Toko') }}</p>
        <a href="{{ $urlDetail }}" class="mt-0.5 font-bold leading-snug text-stone-900 hover:text-orange-600">{{ data_get($p, 'nama', 'Produk') }}</a>

        {{-- Baris Rating & Jumlah Stok Tersisa --}}
        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-950">
                <span class="text-amber-600" aria-hidden="true">★</span>
                @if (!is_null($ratingNilai) && is_numeric($ratingNilai) && (float) $ratingNilai > 0)
                    <span>{{ number_format((float) $ratingNilai, 1, ',', '.') }}</span>
                    <span class="font-semibold text-amber-900">({{ $jmlUlasan }})</span>
                @else
                    <span class="font-semibold text-amber-900">Belum ada rating</span>
                @endif
            </span>

            @if ($stokTersisa < 1)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 800; background-color: #f5f5f4; color: #57534e; border: 1px solid #e7e5e4; font-variant-numeric: tabular-nums;"
                      class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold tabular-nums">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 9999px; background-color: #a8a29e;" aria-hidden="true"></span>
                    <span>Sisa 0 porsi</span>
                </span>
            @elseif ($stokMenipis)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 800; background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-variant-numeric: tabular-nums;"
                      class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold tabular-nums">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 9999px; background-color: #dc2626;" aria-hidden="true"></span>
                    <span>Sisa {{ $stokTersisa }} porsi</span>
                </span>
            @else
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 800; background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-variant-numeric: tabular-nums;"
                      class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold tabular-nums">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 9999px; background-color: #059669;" aria-hidden="true"></span>
                    <span>Sisa {{ $stokTersisa }} porsi</span>
                </span>
            @endif
        </div>

        <div class="mt-1.5 flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-baseline gap-2">
                @if ($persenDiskon === 100 || $hargaDiskon === 0)
                    <p class="text-xl font-black text-emerald-600">Gratis</p>
                    <p class="text-xs font-semibold text-red-600 line-through">{{ $rp($hargaNormal) }}</p>
                @elseif ($persenDiskon > 0)
                    <p class="text-xl font-black text-stone-950">{{ $rp($hargaDiskon) }}</p>
                    <p class="text-xs font-semibold text-red-600 line-through">{{ $rp($hargaNormal) }}</p>
                @else
                    <p class="text-xl font-black text-stone-950">{{ $rp($hargaNormal) }}</p>
                @endif
            </div>

            @if ($tidakTersedia)
                <x-badge>{{ ! $tokoBuka ? 'Toko tutup' : 'Habis' }}</x-badge>
            @else
                <form method="POST" action="{{ route('keranjang.tambah') }}" data-preserve-scroll="true">
                    @csrf
                    <input type="hidden" name="produk_id" value="{{ data_get($p, 'id') }}">
                    <button type="submit" aria-label="Tambah {{ data_get($p, 'nama', 'Produk') }} ke keranjang"
                            class="grid h-10 w-10 place-items-center rounded-full bg-orange-600 text-white shadow-sm transition hover:bg-orange-700 active:scale-95">
                        <x-ikon nama="plus" class="h-5 w-5" />
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>