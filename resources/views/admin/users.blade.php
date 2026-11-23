@extends('layouts.admin')
@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
    @php
        $tabs = ['' => 'Semua', 'buyer' => 'Buyer', 'mitra' => 'Mitra', 'admin' => 'Admin'];
        $toneRole = ['buyer' => 'sky', 'mitra' => 'orange', 'admin' => 'stone'];
    @endphp

    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        {{-- Filter peran --}}
        <div class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.users.index', array_filter(['peran' => $key, 'q' => $cari])) }}"
                   @if ($peran === $key) aria-current="page" @endif
                   class="inline-flex items-center gap-2 rounded-2xl border px-4 py-2 text-sm font-medium shadow-sm transition
                          {{ $peran === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 text-xs font-bold {{ $peran === $key ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $hitung[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
            @if ($peran !== '') <input type="hidden" name="peran" value="{{ $peran }}"> @endif
            <input type="search" name="q" value="{{ $cari }}" placeholder="Cari nama atau email..."
                   class="w-full min-w-0 rounded-2xl border border-stone-200 bg-white px-4 py-2 text-sm shadow-sm placeholder:text-stone-400 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15 lg:w-72">
            <button class="rounded-2xl bg-stone-900 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-600">Cari</button>
        </form>
    </div>

    <div class="mt-5 overflow-x-auto rounded-3xl border border-stone-200 bg-white shadow-sm">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-5 py-3 font-medium">Pengguna</th>
                    <th class="px-5 py-3 font-medium">Peran</th>
                    <th class="px-5 py-3 font-medium">Aktivitas</th>
                    <th class="px-5 py-3 font-medium">Bergabung</th>
                    <th class="px-5 py-3 font-medium">Status Akun</th>
                    <th class="px-5 py-3 text-right font-medium">Kontrol</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $u)
                    <tr class="border-t border-stone-100 align-middle">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-orange-100 font-bold text-orange-700" aria-hidden="true">{{ Str::upper(Str::substr($u->nama, 0, 1)) }}</span>
                                <div>
                                    <p class="font-bold text-stone-900">{{ $u->nama }}</p>
                                    <p class="text-xs text-stone-500">{{ $u->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5"><x-badge :tone="$toneRole[$u->peran]">{{ ucfirst($u->peran) }}</x-badge></td>
                        <td class="px-5 py-3.5 text-stone-700">{{ $u->info }}</td>
                        <td class="px-5 py-3.5 text-stone-500">{{ $u->bergabung->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :tone="$u->status === 'aktif' ? 'emerald' : 'red'">{{ $u->status === 'aktif' ? 'Aktif' : 'Ditangguhkan' }}</x-badge>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex justify-end">
                                @if ($u->peran === 'admin')
                                    <span class="text-xs text-stone-400">🔒 Terkunci</span>
                                @elseif ($u->status === 'aktif')
                                    <x-aksi-btn aksi="tangguhkan-user" :ref="$u->nama" tone="red" :confirm="'Tangguhkan akun '.$u->nama.'? Pengguna tidak dapat masuk.'">Tangguhkan</x-aksi-btn>
                                @else
                                    <x-aksi-btn aksi="aktifkan-user" :ref="$u->nama" tone="emerald">Aktifkan</x-aksi-btn>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-14 text-center">
                            <p class="text-3xl" aria-hidden="true">👥</p>
                            <p class="mt-2 font-medium text-stone-800">Pengguna tidak ditemukan</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-stone-500">Akun admin hanya dibuat lewat database seeder dan tidak dapat dinonaktifkan dari halaman ini.</p>
@endsection
