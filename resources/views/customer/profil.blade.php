@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
    @php
        $toneStatus  = ['aktif' => 'emerald', 'selesai' => 'stone', 'kedaluwarsa' => 'red'];
        $labelStatus = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'kedaluwarsa' => 'Kedaluwarsa'];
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

        @if (session('success'))
            <div style="border: 1px solid #a7f3d0;" class="rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="border: 1px solid #fecaca;" class="rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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
                        @if (!empty($profil->foto))
                            <img id="preview-avatar"
                                 src="{{ $profil->foto }}"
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

                        @if (!empty($profil->foto))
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

            {{-- KANAN: RIWAYAT TRANSAKSI --}}
            <section class="profil-card min-w-0">
                <div class="profil-card-header flex items-center justify-between px-5 py-4">
                    <h2 class="text-base font-bold text-stone-900">Riwayat Transaksi</h2>
                    <span class="text-xs font-medium text-stone-500">{{ $riwayat->count() }} transaksi</span>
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
                    <div style="border-color: #f5f5f4;" class="divide-y">
                        @foreach ($riwayat as $trx)
                            <div class="p-5 transition hover:bg-stone-50/50">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span style="border: 1px solid #e7e5e4;" class="rounded-md bg-[#FAF8F5] px-2 py-0.5 font-mono text-xs font-semibold text-stone-800">
                                                {{ $trx->kode }}
                                            </span>
                                            <span class="text-xs text-stone-400">{{ $trx->order_id }}</span>
                                        </div>
                                        <p class="mt-1.5 text-sm font-bold text-stone-900">{{ $trx->toko }}</p>
                                        <p class="mt-0.5 text-xs text-stone-400">
                                            {{ $trx->dibuat->translatedFormat('d M Y, H:i') }} WIB · {{ $trx->metode }}
                                        </p>
                                    </div>

                                    <div class="text-right">
                                        <x-badge :tone="$toneStatus[$trx->status] ?? 'stone'">
                                            {{ $labelStatus[$trx->status] ?? ucfirst($trx->status) }}
                                        </x-badge>
                                        <p class="mt-1.5 text-sm font-bold text-orange-600 tabular-nums">
                                            {{ $rp($trx->total) }}
                                        </p>
                                    </div>
                                </div>

                                @if (!empty($trx->items))
                                    <ul style="border: 1px solid #f5f5f4;" class="mt-3 space-y-2 rounded-xl bg-[#FAF8F5] px-3.5 py-2.5 text-xs text-stone-700 sm:text-sm">
                                        @foreach ($trx->items as $it)
                                            @php
                                                $fotoItem = is_array($it) ? ($it['foto'] ?? null) : ($it->foto ?? null);
                                                $ikonItem = is_array($it) ? ($it['ikon'] ?? '🍽️') : ($it->ikon ?? '🍽️');
                                                $namaItem = is_array($it) ? ($it['nama'] ?? 'Item') : ($it->nama ?? 'Item');
                                                $qtyItem  = is_array($it) ? ($it['qty'] ?? 1) : ($it->qty ?? 1);
                                            @endphp
                                            <li class="flex items-center gap-2.5">
                                                @if (!empty($fotoItem))
                                                    <img src="{{ $fotoItem }}"
                                                         alt="{{ $namaItem }}"
                                                         loading="lazy"
                                                         class="h-8 w-8 shrink-0 rounded-lg border border-stone-200 bg-stone-100 object-cover shadow-2xs"
                                                         onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.classList.add('inline-flex');">
                                                    <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                                @else
                                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                                @endif
                                                <span class="font-medium text-stone-800">{{ $namaItem }}</span>
                                                <span class="text-xs text-stone-400">× {{ $qtyItem }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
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
</script>
@endpush