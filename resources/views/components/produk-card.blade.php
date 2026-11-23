{{-- Kartu produk surplus. Pemakaian: <x-produk-card :p="$produk" /> --}}
@props(['p'])
@php $tidakTersedia = $p->stok_efektif < 1 || ! $p->toko->buka; @endphp
<article class="group flex flex-col overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <a href="{{ route('produk.show', $p->slug) }}" class="relative block aspect-4/3 overflow-hidden {{ $p->latar }}">
        @if ($p->foto)
            <img src="{{ $p->foto }}" alt="{{ $p->nama }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="grid h-full w-full place-items-center text-6xl transition duration-300 group-hover:scale-110" aria-hidden="true">{{ $p->ikon }}</div>
        @endif

        @if ($p->persen === 100 || $p->harga_diskon === 0)
            <span class="absolute left-3 top-3 rounded-full bg-emerald-600 px-3 py-1 text-xs font-bold text-white shadow-sm">GRATIS (100%)</span>
        @elseif ($p->persen > 0)
            <span class="absolute left-3 top-3 rounded-full bg-red-600 px-3 py-1 text-xs font-bold text-white shadow-sm">DISKON {{ $p->persen }}%</span>
        @endif

        <span class="absolute right-3 top-3 rounded-full bg-stone-900/85 px-3 py-1 text-xs font-medium text-white">{{ $p->sisa_badge }}</span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="text-xs font-medium text-stone-500">{{ $p->toko->nama }}</p>
        <a href="{{ route('produk.show', $p->slug) }}" class="mt-0.5 font-bold leading-snug text-stone-900 hover:text-orange-600">{{ $p->nama }}</a>
        <p class="mt-1 text-xs text-stone-500">Sisa Stok: {{ $p->stok_efektif }} Porsi</p>

        <div class="mt-auto flex items-end justify-between gap-2 pt-4">
            <div>
                @if ($p->persen === 100 || $p->harga_diskon === 0)
                    <p class="text-xs text-stone-400 line-through">{{ $rp($p->harga_normal) }}</p>
                    <p class="text-xl font-bold text-emerald-600">Gratis</p>
                @elseif ($p->persen > 0)
                    <p class="text-xs text-stone-400 line-through">{{ $rp($p->harga_normal) }}</p>
                    <p class="text-xl font-bold text-stone-900">{{ $rp($p->harga_diskon) }}</p>
                @else
                    <p class="text-xl font-bold text-stone-900">{{ $rp($p->harga_normal) }}</p>
                @endif
            </div>

            @if ($tidakTersedia)
                <x-badge>{{ $p->toko->buka ? 'Habis' : 'Toko tutup' }}</x-badge>
            @else
                <form method="POST" action="{{ route('keranjang.tambah') }}">
                    @csrf
                    <input type="hidden" name="produk_id" value="{{ $p->id }}">
                    <button type="submit" aria-label="Tambah {{ $p->nama }} ke keranjang"
                            class="grid h-10 w-10 place-items-center rounded-full bg-orange-600 text-white shadow-sm transition hover:bg-orange-700 active:scale-95">
                        <x-ikon nama="plus" class="h-5 w-5" />
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>