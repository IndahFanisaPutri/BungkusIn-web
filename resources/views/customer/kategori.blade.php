@extends('layouts.app')
@section('title', 'Kategori')

@section('content')
    @php
        $fotoKategori = [
            'roti-pastry'      => 'images/kategori/roti-pastry.jpg',
            'roti-dan-pastry'  => 'images/kategori/roti-pastry.jpg',
            'kafe-minuman'     => 'images/kategori/kafe-minuman.jpg',
            'kafe-dan-minuman' => 'images/kategori/kafe-minuman.jpg',
            'kue-cake'         => 'images/kategori/kue-cake.jpg',
            'kue-dan-cake'     => 'images/kategori/kue-cake.jpg',
            'makanan-berat'    => 'images/kategori/makanan-berat.jpg',
            'paket-misteri'    => 'images/kategori/paket-misteri.jpg',
        ];
    @endphp

    <div class="mb-3">
        <a href="{{ route('home') }}"
           onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
           style="background-color: #fff3e6; color: #c2410c; border: 1px solid #fed7aa; font-weight: 900; letter-spacing: -0.01em;"
           class="inline-flex min-h-8 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs shadow-xs transition hover:brightness-95">
            <span aria-hidden="true">←</span>
            <span>Kembali</span>
        </a>
    </div>

    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold text-stone-900">Jelajahi Kategori</h1>
        <p class="text-stone-500">Pilih jenis kategori makanan yang ingin dijelajahi</p>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($kategori as $k)
            @php
                $pathDb = $k->foto ?? ($k->gambar ?? null);
                $pathMapping = $fotoKategori[$k->slug] ?? null;
                $srcFoto = null;

                if (!empty($pathDb)) {
                    $srcFoto = \Illuminate\Support\Str::startsWith($pathDb, ['http://', 'https://', '/'])
                        ? $pathDb
                        : asset($pathDb);
                } elseif (!empty($pathMapping) && file_exists(public_path($pathMapping))) {
                    $srcFoto = asset($pathMapping);
                }

                $jumlahItem = (int) (
                    $k->jumlah
                    ?? $k->jumlah_produk
                    ?? $k->produk_count
                    ?? $k->paket_count
                    ?? (isset($k->produks) ? $k->produks->count() : 0)
                );
            @endphp

            <a href="{{ route('katalog.index', ['kategori' => $k->slug]) }}"
               style="border: 1px solid #e7e5e4;"
               class="group flex items-center gap-5 rounded-3xl bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-orange-300 hover:shadow-md">
                <span style="background-color: #FAF8F5; border: 1px solid #f5f5f4;"
                      class="relative grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-2xl transition group-hover:bg-orange-50">
                    @if ($srcFoto)
                        <img src="{{ $srcFoto }}"
                             alt="{{ $k->nama }}"
                             class="h-full w-full object-cover object-center transition duration-300 group-hover:scale-105">
                    @else
                        <x-kategori-ikon :slug="$k->slug" class="h-16 w-16" />
                    @endif
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-stone-900 transition group-hover:text-orange-600">{{ $k->nama }}</h2>
                    <p class="mt-0.5 text-sm text-stone-500">{{ $k->deskripsi }}</p>
                    <p class="mt-2.5">
                        @if ($jumlahItem > 0)
                            <span style="background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;"
                                  class="inline-flex items-center gap-1 rounded-full px-3 py-0.5 text-xs font-bold tabular-nums">
                                <span>{{ $jumlahItem }} produk tersedia</span>
                            </span>
                        @else
                            <span style="background-color: #f5f5f4; color: #57534e; border: 1px solid #e7e5e4;"
                                  class="inline-flex items-center rounded-full px-3 py-0.5 text-xs font-semibold">
                                Belum ada paket
                            </span>
                        @endif
                    </p>
                </div>
            </a>
        @endforeach
    </div>
@endsection