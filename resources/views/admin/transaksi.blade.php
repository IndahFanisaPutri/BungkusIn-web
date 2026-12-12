@extends('layouts.admin')
@section('title', 'Monitoring Transaksi')
@section('page_title', 'Monitoring Transaksi')

@section('content')
    @php
        $filter = ['' => 'Semua', 'settlement' => 'Settlement', 'pending' => 'Pending', 'expire' => 'Expire', 'deny' => 'Deny'];
        $toneBayar = ['settlement' => 'emerald', 'pending' => 'amber', 'expire' => 'stone', 'deny' => 'red'];
        $pesanan = [
            'menunggu_pembayaran' => ['Menunggu Pembayaran', 'amber'],
            'siap_diambil'        => ['Siap Diambil', 'orange'],
            'selesai'             => ['Selesai', 'emerald'],
            'dibatalkan'          => ['Dibatalkan', 'red'],
            'kedaluwarsa'         => ['Kedaluwarsa', 'stone'],
        ];
    @endphp

    {{-- Ringkasan --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Nilai transaksi berhasil</p>
            <p class="mt-2 text-2xl font-bold text-stone-900">{{ $rp($ringkas->nilai) }}</p>
        </div>
        <div class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm text-emerald-700">Settlement</p>
            <p class="mt-2 text-2xl font-bold text-emerald-900">{{ $ringkas->settlement }} <span class="text-sm font-normal">transaksi</span></p>
        </div>
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Menunggu pembayaran</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $ringkas->pending }} <span class="text-sm font-normal text-stone-500">transaksi</span></p>
        </div>
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Gagal / kedaluwarsa</p>
            <p class="mt-2 text-2xl font-bold text-red-600">{{ $ringkas->gagal }} <span class="text-sm font-normal text-stone-500">transaksi</span></p>
        </div>
    </section>

    {{-- Filter status pembayaran Midtrans --}}
    <div class="mt-6 flex flex-wrap gap-2">
        @foreach ($filter as $key => $label)
            <a href="{{ route('admin.transaksi.index', array_filter(['status' => $key])) }}"
               @if ($status === $key) aria-current="page" @endif
               class="rounded-2xl border px-4 py-2 text-sm font-medium shadow-sm transition
                      {{ $status === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="mt-4 overflow-x-auto rounded-3xl border border-stone-200 bg-white shadow-sm">
        <table class="w-full min-w-[1080px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-5 py-3 font-medium">Pesanan</th>
                    <th class="px-5 py-3 font-medium">Pembeli</th>
                    <th class="px-5 py-3 font-medium">Toko</th>
                    <th class="px-5 py-3 font-medium">Total</th>
                    <th class="px-5 py-3 font-medium">Pembayaran Midtrans</th>
                    <th class="px-5 py-3 font-medium">Tiket Pick-Up</th>
                    <th class="px-5 py-3 font-medium">Batas Ambil</th>
                    <th class="px-5 py-3 font-medium">Status Pesanan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $t)
                    @php
                        $terlewat = $t->status_pesanan === 'siap_diambil' && $t->batas_ambil->isPast();
                        $badgeBayar = $toneBayar[$t->status_bayar] ?? 'stone';
                        $badgePesanan = $pesanan[$t->status_pesanan] ?? ['Menunggu Pembayaran', 'amber'];
                    @endphp
                    <tr class="border-t border-stone-100 align-middle">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-900">{{ $t->id }}</p>
                            <p class="text-xs text-stone-500">{{ $t->dibuat->translatedFormat('d M Y, H:i') }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-stone-800">{{ $t->pembeli }}</td>
                        <td class="px-5 py-3.5 text-stone-700">{{ $t->toko }}</td>
                        <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp($t->total) }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-col items-start gap-1">
                                <x-badge :tone="$badgeBayar">{{ ucfirst($t->status_bayar) }}</x-badge>
                                <span class="text-xs text-stone-500">{{ $t->metode }} · <span class="font-mono">{{ $t->midtrans_id }}</span></span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($t->tiket)
                                <span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-stone-800">{{ $t->tiket }}</span>
                            @else
                                <span class="text-stone-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="{{ $terlewat ? 'font-medium text-red-600' : 'text-stone-600' }}">{{ $t->batas_ambil->translatedFormat('d M, H:i') }}</p>
                            @if ($terlewat) <p class="text-xs text-red-500">Terlewat</p> @endif
                        </td>
                        <td class="px-5 py-3.5"><x-badge :tone="$badgePesanan[1]">{{ $badgePesanan[0] }}</x-badge></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-14 text-center">
                            <p class="text-3xl" aria-hidden="true"></p>
                            <p class="mt-2 font-medium text-stone-800">Belum ada transaksi dengan status ini</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection