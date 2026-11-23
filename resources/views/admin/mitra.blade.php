@extends('layouts.admin')
@section('title', 'Manajemen Mitra')
@section('page_title', 'Manajemen Mitra')

@section('content')
    @php
        $tabs = ['menunggu' => 'Menunggu Verifikasi', 'aktif' => 'Mitra Aktif', 'ditangguhkan' => 'Ditangguhkan', 'ditolak' => 'Ditolak'];
        $tone = ['menunggu' => 'amber', 'aktif' => 'emerald', 'ditangguhkan' => 'red', 'ditolak' => 'stone'];
    @endphp

    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        {{-- Tab filter status --}}
        <div class="flex flex-wrap gap-2" role="tablist">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.mitra.index', array_filter(['tab' => $key, 'q' => $cari])) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 rounded-2xl border px-4 py-2 text-sm font-medium shadow-sm transition
                          {{ $tab === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 text-xs font-bold {{ $tab === $key ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $hitung[$key] }}</span>
                </a>
            @endforeach
        </div>

        {{-- Pencarian toko --}}
        <form method="GET" action="{{ route('admin.mitra.index') }}" class="flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ $cari }}" placeholder="Cari toko, pemilik, atau alamat..."
                   class="w-full min-w-0 rounded-2xl border border-stone-200 bg-white px-4 py-2 text-sm shadow-sm placeholder:text-stone-400 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15 lg:w-72">
            <button class="rounded-2xl bg-stone-900 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-600">Cari</button>
        </form>
    </div>

    <div class="mt-5 overflow-x-auto rounded-3xl border border-stone-200 bg-white shadow-sm">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-5 py-3 font-medium">Toko</th>
                    <th class="px-5 py-3 font-medium">Pemilik &amp; Kontak</th>
                    <th class="px-5 py-3 font-medium">Jenis Usaha</th>
                    <th class="px-5 py-3 text-center font-medium">Produk Aktif</th>
                    <th class="px-5 py-3 font-medium">Bergabung</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $m)
                    <tr class="border-t border-stone-100 align-middle">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-900">{{ $m->nama_toko }}</p>
                            <p class="text-xs text-stone-500">{{ $m->kota }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-stone-800">{{ $m->pemilik }}</p>
                            <p class="text-xs text-stone-500">{{ $m->email }} · {{ $m->telepon }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-stone-700">{{ $m->jenis }}</td>
                        <td class="px-5 py-3.5 text-center font-medium text-stone-800">{{ $m->produk_aktif }}</td>
                        <td class="px-5 py-3.5 text-stone-500">{{ $m->bergabung->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3.5"><x-badge :tone="$tone[$m->status]">{{ $tabs[$m->status] }}</x-badge></td>
                        <td class="px-5 py-3.5">
                            <div class="flex justify-end gap-2">
                                @if ($m->status === 'menunggu')
                                    <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald">Setujui</x-aksi-btn>
                                    <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'rejected']" tone="red" confirm="Tolak pengajuan mitra ini?">Tolak</x-aksi-btn>
                                @elseif ($m->status === 'aktif')
                                    <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'suspended']" tone="red" confirm="Tangguhkan mitra ini? Produknya akan disembunyikan dari katalog.">Tangguhkan</x-aksi-btn>
                                @elseif ($m->status === 'ditangguhkan')
                                    <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald">Aktifkan</x-aksi-btn>
                                @else
                                    <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald" confirm="Setujui toko yang sebelumnya ditolak?">Setujui</x-aksi-btn>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <p class="text-3xl" aria-hidden="true"></p>
                            <p class="mt-2 font-medium text-stone-800">Tidak ada mitra pada tab ini</p>
                            @if ($cari !== '')
                                <p class="text-sm text-stone-500">Coba kata kunci lain atau hapus pencarian.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
