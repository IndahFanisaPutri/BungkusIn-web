@extends('layouts.app')
@section('title', $toko->nama)

@section('content')
@php
    $inisial = Str::upper(Str::substr($toko->nama, 0, 2));
@endphp

<div style="padding-bottom: 2.5rem;">
    {{-- Navigasi Kembali --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-sm">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
           class="inline-flex items-center gap-1.5 font-medium text-stone-600 transition hover:text-orange-600">
            <span>←</span>
            <span>Kembali</span>
        </a>
        <a href="{{ route('katalog.index') }}" class="font-medium text-orange-600 hover:text-orange-700">
            Lihat semua katalog →
        </a>
    </div>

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

                {{-- Nama, Status, Rating, Alamat/Telepon/Jam Buka & Deskripsi --}}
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

                        {{-- Rating Toko --}}
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">
                            <span>★</span>
                            @if (!is_null($toko->rating))
                                <span>{{ number_format($toko->rating, 1) }}</span>
                                <span class="font-normal text-amber-700">({{ $toko->jml_ulasan }} ulasan)</span>
                            @else
                                <span class="font-normal text-amber-700">Belum ada rating</span>
                            @endif
                        </span>
                    </div>

                    {{-- Alamat, Nomor Telepon & Jam Buka (di atas Deskripsi Toko) --}}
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

                    {{-- Deskripsi Toko (di bawah Alamat, Telepon & Jam Buka) --}}
                    <div class="mt-4 max-w-2xl rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-orange-700">
                            Deskripsi Toko
                        </p>
                        <p class="mt-1.5 text-sm leading-relaxed text-stone-700">
                            {!! nl2br(e($toko->keterangan)) !!}
                        </p>
                    </div>

                    {{-- Alamat Google Maps & Tombol Arahkan ke Peta Google Maps --}}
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

            {{-- Kolom Kanan: Tombol Favorit di Atas & Tulisan Kecil Tebal Sejajar di Pojok Tepi Kanan Bawah --}}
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
</div>
@endsection