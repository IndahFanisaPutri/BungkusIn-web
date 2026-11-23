@extends('layouts.admin')
@section('title', 'Keuangan & Payout')
@section('page_title', 'Keuangan & Payout')

@section('content')
    @php
        $tone  = ['menunggu' => 'amber', 'disetujui' => 'emerald', 'ditolak' => 'red'];
        $label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
    @endphp

    {{-- Kartu saldo --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-3xl bg-orange-600 p-5 text-white shadow-sm">
            <p class="text-sm text-orange-100">Saldo komisi platform</p>
            <p class="mt-2 text-3xl font-bold tracking-tight">{{ $rp($saldo->komisi_tersedia) }}</p>
            <p class="mt-2 text-xs text-orange-100">Komisi {{ $komisiPersen }}% dari transaksi settlement</p>
        </div>
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Komisi bulan ini</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $rp($saldo->komisi_bulan_ini) }}</p>
        </div>
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Payout menunggu persetujuan</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $rp($saldo->withdraw_menunggu) }}</p>
        </div>
        <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Total dicairkan ke mitra</p>
            <p class="mt-2 text-2xl font-bold text-stone-900">{{ $rp($saldo->total_dicairkan) }}</p>
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">

        {{-- Pengaturan komisi --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-stone-900">Pengaturan Komisi</h2>
            <p class="mt-1 text-sm text-stone-500">Persentase yang dipotong dari setiap pesanan sebelum dana masuk ke mitra.</p>

            <form method="POST" action="{{ route('admin.aksi', 'simpan-komisi') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="komisi" class="mb-1.5 block text-sm font-medium text-stone-800">Komisi platform (%)</label>
                    <div class="relative">
                        <input id="komisi" name="komisi" type="number" min="1" max="30" step="0.5" required
                               value="{{ old('komisi', $komisiPersen) }}"
                               class="w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 pr-10 text-[15px] focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-stone-500">%</span>
                    </div>
                    <p class="mt-1.5 text-xs text-stone-500">Rentang yang diizinkan: 1% – 30%.</p>
                </div>

                <div class="rounded-2xl bg-orange-50 px-4 py-3 text-sm text-orange-800">
                    Contoh: pesanan {{ $rp(50000) }} &rarr; komisi {{ $rp(50000 * $komisiPersen / 100) }},
                    diterima mitra {{ $rp(50000 - 50000 * $komisiPersen / 100) }}.
                </div>

                <button class="w-full rounded-2xl bg-orange-600 py-2.5 font-medium text-white shadow-sm transition hover:bg-orange-700">Simpan Komisi</button>
            </form>
        </section>

        {{-- Tabel pencairan dana --}}
        <section class="rounded-3xl border border-stone-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-lg font-bold text-stone-900">Pengajuan Pencairan Dana (Withdraw)</h2>
                <p class="text-sm text-stone-500">Setujui setelah saldo mitra dan data rekening tervalidasi.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Mitra</th>
                            <th class="px-5 py-3 font-medium">Rekening</th>
                            <th class="px-5 py-3 font-medium">Jumlah</th>
                            <th class="px-5 py-3 font-medium">Diajukan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($withdraw as $w)
                            <tr class="border-t border-stone-100 align-middle">
                                <td class="px-5 py-3.5 font-bold text-stone-900">{{ $w->mitra }}</td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $w->bank }} <span class="font-mono text-xs text-stone-500">{{ $w->rekening }}</span></td>
                                <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp($w->jumlah) }}</td>
                                <td class="px-5 py-3.5 text-stone-500">{{ $w->diajukan->diffForHumans() }}</td>
                                <td class="px-5 py-3.5"><x-badge :tone="$tone[$w->status]">{{ $label[$w->status] }}</x-badge></td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        @if ($w->status === 'menunggu')
                                            <x-aksi-btn aksi="setujui-withdraw" :ref="$w->mitra" tone="emerald">Setujui</x-aksi-btn>
                                            <x-aksi-btn aksi="tolak-withdraw" :ref="$w->mitra" tone="red" confirm="Tolak pencairan dana ini?">Tolak</x-aksi-btn>
                                        @else
                                            <span class="text-xs text-stone-400">Selesai</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
