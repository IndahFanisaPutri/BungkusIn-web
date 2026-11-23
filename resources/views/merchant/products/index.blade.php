@extends('layouts.app')
@section('title', 'Produk & Stok — BungkusIn')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Produk &amp; Stok Harian</h1>
            <p class="mt-1 text-sm text-stone-500">{{ $store->name }} — perbarui stok sisa makanan setiap hari.</p>
        </div>
        <a href="{{ route('merchant.products.create') }}"
           class="inline-flex items-center justify-center rounded-full bg-orange-600 px-5 py-2.5 font-medium text-white shadow-lg shadow-orange-600/25 transition hover:bg-orange-700">
            + Tambah Produk
        </a>
    </div>

    {{-- Peringatan jika toko belum diverifikasi --}}
    @unless ($store->isApproved())
        <div class="mt-5 rounded-2xl border border-amber-300/70 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Toko Anda masih berstatus <strong>{{ $store->verification_status }}</strong>.
            Produk baru tampil di katalog setelah toko disetujui admin.
        </div>
    @endunless

    @error('stock')
        <div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
    @enderror

    {{-- Pencarian produk sendiri --}}
    <form method="GET" class="mt-6 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari produk Anda..."
               class="w-full max-w-xs rounded-full border border-stone-200 bg-white px-4 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15">
        <button class="rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium hover:border-orange-400 hover:text-orange-600">Cari</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-3xl border border-stone-200/70 bg-white">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Produk</th>
                    <th class="px-4 py-3 font-medium">Harga</th>
                    <th class="px-4 py-3 font-medium">Stok hari ini</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $badge = match ($product->status) {
                            'available' => ['Tersedia', 'bg-emerald-100 text-emerald-700'],
                            'sold_out'  => ['Habis', 'bg-red-100 text-red-700'],
                            default     => ['Nonaktif', 'bg-stone-200 text-stone-600'],
                        };
                    @endphp
                    <tr class="border-t border-stone-100 align-middle">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-12 w-12 rounded-xl object-cover">
                                @else
                                    <div class="grid h-12 w-12 place-items-center rounded-xl bg-orange-50 text-xl" aria-hidden="true">🍞</div>
                                @endif
                                <div>
                                    <p class="font-medium text-stone-900">{{ $product->name }}</p>
                                    <p class="text-xs text-stone-500">{{ $product->category->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-bold text-orange-600">Rp {{ number_format($product->discount_price, 0, ',', '.') }}</p>
                            <p class="text-xs text-stone-400">
                                <span class="line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                                <span class="ml-1 rounded bg-orange-100 px-1.5 py-0.5 font-medium text-orange-700">-{{ $product->discount_percent }}%</span>
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('merchant.products.stock', $product) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="stock" min="0" max="10000" value="{{ $product->stock }}"
                                       aria-label="Stok {{ $product->name }}"
                                       class="w-20 rounded-xl border border-stone-200 bg-[#FDF5E9] px-3 py-1.5 text-sm focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                                <button class="rounded-full border border-stone-200 px-3 py-1.5 text-xs font-medium hover:border-orange-400 hover:text-orange-600">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $badge[1] }}">{{ $badge[0] }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('merchant.products.edit', $product) }}" class="font-medium text-orange-600 hover:text-orange-700">Ubah</a>
                                <form method="POST" action="{{ route('merchant.products.destroy', $product) }}"
                                      onsubmit="return confirm('Hapus produk {{ addslashes($product->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-medium text-red-600 hover:text-red-700">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-14 text-center">
                            <p class="text-3xl" aria-hidden="true">🥐</p>
                            <p class="mt-2 font-medium text-stone-800">Belum ada produk</p>
                            <p class="text-sm text-stone-500">Tambahkan makanan sisa hari ini agar bisa dibeli pelanggan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $products->links() }}</div>
@endsection
