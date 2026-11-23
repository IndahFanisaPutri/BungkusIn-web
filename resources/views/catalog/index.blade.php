@extends('layouts.app')
@section('title', 'Katalog — BungkusIn')

@section('content')
    @php
        // Tautan kategori mempertahankan kata kunci & urutan yang sedang aktif
        $keep = array_filter(['q' => $search, 'sort' => $sort !== 'latest' ? $sort : null]);
        $pill = fn (bool $active) => 'rounded-full border px-4 py-1.5 text-sm font-medium transition '
            .($active ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-400 hover:text-orange-600');
    @endphp

    {{-- Hero + pencarian --}}
    <section class="rounded-3xl bg-gradient-to-br from-orange-600 to-orange-500 px-6 py-8 text-white sm:px-10">
        <h1 class="text-3xl font-bold leading-tight sm:text-4xl">Selamatkan makanan lezat, hemat hingga 70%</h1>
        <p class="mt-2 max-w-xl text-orange-50">Makanan surplus dari toko di sekitarmu, siap diambil hari ini.</p>

        <form method="GET" action="{{ route('katalog') }}" class="mt-6 flex max-w-2xl flex-col gap-2 sm:flex-row">
            @if ($category !== '') <input type="hidden" name="category" value="{{ $category }}"> @endif
            @if ($sort !== 'latest') <input type="hidden" name="sort" value="{{ $sort }}"> @endif

            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama makanan atau toko..."
                   class="w-full rounded-full border-0 bg-white px-5 py-3 text-stone-800 placeholder-stone-400 shadow-lg shadow-orange-900/10 focus:outline-none focus:ring-4 focus:ring-white/40">
            <button class="rounded-full bg-stone-900 px-7 py-3 font-medium text-white transition hover:bg-stone-800">Cari</button>
        </form>
    </section>

    {{-- Filter kategori + urutan --}}
    <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('katalog', $keep) }}" class="{{ $pill($category === '') }}">Semua</a>
            @foreach ($categories as $cat)
                <a href="{{ route('katalog', $keep + ['category' => $cat->slug]) }}" class="{{ $pill($category === $cat->slug) }}">{{ $cat->name }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('katalog') }}" class="flex items-center gap-2 text-sm">
            @if ($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif
            @if ($category !== '') <input type="hidden" name="category" value="{{ $category }}"> @endif
            <label for="sort" class="text-stone-500">Urutkan</label>
            <select id="sort" name="sort" onchange="this.form.submit()"
                    class="rounded-full border border-stone-200 bg-white px-4 py-1.5 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                <option value="discount" @selected($sort === 'discount')>Diskon terbesar</option>
            </select>
        </form>
    </div>

    <p class="mt-5 text-sm text-stone-500">{{ $products->total() }} produk ditemukan</p>

    {{-- Grid produk --}}
    @if ($products->isEmpty())
        <div class="mt-6 rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
            <p class="text-4xl" aria-hidden="true">🔍</p>
            <p class="mt-3 font-medium text-stone-800">Belum ada produk yang cocok</p>
            <p class="text-sm text-stone-500">Coba kata kunci lain atau tampilkan semua kategori.</p>
            <a href="{{ route('katalog') }}" class="mt-5 inline-flex rounded-full bg-orange-600 px-6 py-2 font-medium text-white hover:bg-orange-700">Reset filter</a>
        </div>
    @else
        <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($products as $product)
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-stone-200/70 bg-white transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-stone-300/40">
                    <div class="relative aspect-[4/3] overflow-hidden bg-orange-50">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @else
                            <div class="grid h-full w-full place-items-center text-5xl" aria-hidden="true">🥖</div>
                        @endif

                        {{-- Badge diskon oranye --}}
                        <span class="absolute left-3 top-3 rounded-full bg-orange-600 px-3 py-1 text-sm font-bold text-white shadow-md">
                            -{{ $product->discount_percent }}%
                        </span>

                        @if ($product->stock <= 3)
                            <span class="absolute bottom-3 right-3 rounded-full bg-white/95 px-2.5 py-1 text-xs font-medium text-red-600">
                                Sisa {{ $product->stock }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-xs font-medium text-orange-600">{{ $product->category->name }}</p>
                        <h2 class="mt-1 line-clamp-2 text-lg font-bold leading-snug text-stone-900">{{ $product->name }}</h2>
                        <p class="mt-1 text-sm text-stone-500">{{ $product->store->name }}</p>

                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-xl font-bold text-orange-600">Rp {{ number_format($product->discount_price, 0, ',', '.') }}</span>
                            <span class="text-sm text-stone-400 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                        </div>

                        <div class="mt-auto flex items-center justify-between pt-4 text-xs text-stone-500">
                            <span>Stok: {{ $product->stock }}</span>
                            @if ($product->store->pickup_window)
                                <span>Ambil {{ $product->store->pickup_window }}</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">{{ $products->links() }}</div>
    @endif
@endsection
