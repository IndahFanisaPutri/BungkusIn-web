@extends('layouts.admin')
@section('title', 'Katalog & Kategori')
@section('page_title', 'Katalog & Kategori')

@section('content')
    @php
        $moderasi = [
            'disetujui'     => ['Tayang', 'emerald'],
            'dinonaktifkan' => ['Dinonaktifkan', 'red'],
        ];
        $kategoriAktif = $kategoriDipilih ?? '';
    @endphp

    {{-- ====== KATEGORI (tetap, didefinisikan di Product::CATEGORIES) ====== --}}
    <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-stone-900">Kategori Makanan</h2>
        <p class="text-sm text-stone-500">Kategori dipakai pada filter katalog pembeli.</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($kategori as $k)
                <div class="rounded-2xl border border-stone-200 bg-[#FAF8F5] p-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-orange-50 text-xl" aria-hidden="true">{{ $k->ikon }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-bold text-stone-900">{{ $k->nama }}</p>
                            <p class="text-xs text-stone-500">{{ $k->jumlah_produk }} produk</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ====== MODERASI PRODUK SURPLUS ====== --}}
    <section class="mt-6 rounded-3xl border border-stone-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Moderasi Produk Surplus</h2>
                <p class="text-sm text-stone-500">Nonaktifkan produk yang melanggar aturan agar tidak tampil di katalog.</p>
            </div>
            @if ($perluTinjau > 0)
                <x-badge tone="amber">{{ $perluTinjau }} produk dinonaktifkan</x-badge>
            @endif
        </div>

        {{-- Filter Kategori Makanan --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-stone-100 bg-[#FAF8F5]/60 px-6 py-3.5">
            <span class="mr-1 text-xs font-bold uppercase tracking-wider text-stone-500">Filter Kategori:</span>

            <a href="{{ route('admin.katalog.index') }}"
               @if ($kategoriAktif === '') aria-current="page" @endif
               class="rounded-2xl border px-3.5 py-1.5 text-xs font-bold transition
                      {{ $kategoriAktif === ''
                         ? 'border-orange-600 bg-orange-600 text-white shadow-2xs'
                         : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                Semua Kategori
            </a>

            @foreach ($kategori as $k)
                @php $isSelected = $kategoriAktif === $k->slug; @endphp
                <a href="{{ route('admin.katalog.index', ['kategori' => $k->slug]) }}"
                   @if ($isSelected) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 rounded-2xl border px-3.5 py-1.5 text-xs font-bold transition
                          {{ $isSelected
                             ? 'border-orange-600 bg-orange-600 text-white shadow-2xs'
                             : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                    <span aria-hidden="true">{{ $k->ikon }}</span>
                    <span>{{ $k->nama }}</span>
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Produk</th>
                        <th class="px-5 py-3 font-medium">Mitra</th>
                        <th class="px-5 py-3 font-medium">Kategori</th>
                        <th class="px-5 py-3 font-medium">Harga Normal</th>
                        <th class="px-5 py-3 font-medium">Harga Surplus</th>
                        <th class="px-5 py-3 text-center font-medium">Stok</th>
                        <th class="px-5 py-3 font-medium">Batas Ambil</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($produk as $p)
                        <tr class="border-t border-stone-100 align-middle">
                            <td class="px-5 py-3.5 font-bold text-stone-900">{{ $p->nama }}</td>
                            <td class="px-5 py-3.5 text-stone-700">{{ $p->mitra }}</td>
                            <td class="px-5 py-3.5 text-stone-700">{{ $p->kategori }}</td>
                            <td class="px-5 py-3.5 text-stone-400 line-through">{{ $rp($p->harga_normal) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="font-bold text-orange-600">{{ $rp($p->harga_diskon) }}</span>
                                <x-badge tone="orange" class="ml-1">-{{ $p->persen_diskon }}%</x-badge>
                            </td>
                            <td class="px-5 py-3.5 text-center text-stone-800">{{ $p->stok }}</td>
                            <td class="px-5 py-3.5 {{ $p->kedaluwarsa->isPast() ? 'text-red-600' : 'text-stone-500' }}">
                                {{ $p->kedaluwarsa->translatedFormat('d M, H:i') }}
                                @if ($p->kedaluwarsa->isPast()) <span class="block text-xs">Terlewat</span> @endif
                            </td>
                            <td class="px-5 py-3.5"><x-badge :tone="$moderasi[$p->moderasi][1]">{{ $moderasi[$p->moderasi][0] }}</x-badge></td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    @if ($p->moderasi === 'disetujui')
                                        <x-aksi-btn :url="route('admin.katalog.moderasi', $p->id)" method="PATCH" :fields="['is_active' => 0]" tone="red" confirm="Nonaktifkan produk ini dari katalog?">Nonaktifkan</x-aksi-btn>
                                    @else
                                        <x-aksi-btn :url="route('admin.katalog.moderasi', $p->id)" method="PATCH" :fields="['is_active' => 1]" tone="emerald">Aktifkan</x-aksi-btn>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-14 text-center">
                                <p class="text-3xl" aria-hidden="true">🥐</p>
                                <p class="mt-2 font-medium text-stone-800">
                                    {{ $kategoriAktif !== '' ? 'Belum ada produk surplus pada kategori ini' : 'Belum ada produk surplus dari mitra' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-stone-100 px-6 py-4">{{ $produk->links() }}</div>
    </section>
@endsection