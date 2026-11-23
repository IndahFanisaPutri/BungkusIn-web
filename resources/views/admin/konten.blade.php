@extends('layouts.admin')
@section('title', 'Konten & Promo')
@section('page_title', 'Konten & Promo')

@section('content')
    @php
        $input = 'w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 text-[15px] placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
        $label = 'mb-1.5 block text-sm font-medium text-stone-800';
    @endphp

    <div class="grid gap-6 xl:grid-cols-2">

        {{-- ====== STATISTIK DAMPAK SOSIAL BERANDA ====== --}}
        <section class="rounded-3xl border border-emerald-200 bg-emerald-50 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-emerald-900"> Statistik Dampak Sosial Beranda</h2>
            <p class="mt-1 text-sm text-emerald-800">Angka ini ditampilkan pada bagian dampak di beranda publik.</p>

            <form method="POST" action="{{ route('admin.aksi', 'simpan-statistik') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="porsi" class="{{ $label }}">Makanan terselamatkan (porsi)</label>
                    <input id="porsi" name="porsi" type="number" min="0" required value="{{ old('porsi', $statistik->porsi) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="co2" class="{{ $label }}">CO2 dicegah (ton)</label>
                    <input id="co2" name="co2" type="number" min="0" step="0.1" required value="{{ old('co2', $statistik->co2) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="mitra" class="{{ $label }}">Mitra bergabung</label>
                    <input id="mitra" name="mitra" type="number" min="0" required value="{{ old('mitra', $statistik->mitra) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="pengguna" class="{{ $label }}">Pengguna terdaftar</label>
                    <input id="pengguna" name="pengguna" type="number" min="0" required value="{{ old('pengguna', $statistik->pengguna) }}" class="{{ $input }}">
                </div>
                <div class="sm:col-span-2">
                    <button class="rounded-2xl bg-emerald-600 px-6 py-2.5 font-medium text-white shadow-sm transition hover:bg-emerald-700">Simpan Statistik</button>
                </div>
            </form>
        </section>

        {{-- ====== BANNER BERANDA ====== --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-stone-900">Banner Beranda</h2>
            <p class="mt-1 text-sm text-stone-500">Atur teks utama yang dilihat pengunjung pertama kali.</p>

            <form method="POST" action="{{ route('admin.aksi', 'simpan-banner') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="judul" class="{{ $label }}">Judul banner</label>
                    <input id="judul" name="judul" type="text" maxlength="80" required value="{{ old('judul', $banner->first()->judul) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="subjudul" class="{{ $label }}">Sub-judul</label>
                    <textarea id="subjudul" name="subjudul" rows="2" maxlength="160" class="{{ $input }}">{{ old('subjudul', $banner->first()->subjudul) }}</textarea>
                </div>
                <button class="rounded-2xl bg-orange-600 px-6 py-2.5 font-medium text-white shadow-sm transition hover:bg-orange-700">Simpan Banner</button>
            </form>

            <ul class="mt-6 divide-y divide-stone-100 rounded-2xl border border-stone-200">
                @foreach ($banner as $b)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-stone-900">{{ $b->judul }}</p>
                            <p class="text-xs text-stone-500">{{ $b->tayang }}</p>
                        </div>
                        <x-badge :tone="$b->aktif ? 'emerald' : 'stone'">{{ $b->aktif ? 'Tayang' : 'Nonaktif' }}</x-badge>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- ====== VOUCHER PROMO ====== --}}
    <section class="mt-6 rounded-3xl border border-stone-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-stone-100 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Voucher Promo</h2>
                <p class="text-sm text-stone-500">Buat kode potongan untuk kampanye penyelamatan makanan.</p>
            </div>

            <form method="POST" action="{{ route('admin.aksi', 'buat-voucher') }}" class="flex flex-col gap-2 sm:flex-row">
                @csrf
                <input name="kode" type="text" required maxlength="20" placeholder="KODE (cth: HEMAT10)" aria-label="Kode voucher"
                       class="rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2 text-sm uppercase placeholder:normal-case placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                <input name="potongan" type="number" min="1" max="100" required placeholder="Potongan %" aria-label="Potongan persen"
                       class="w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2 text-sm placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15 sm:w-36">
                <button class="whitespace-nowrap rounded-2xl bg-orange-600 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-orange-700">+ Buat Voucher</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Kode</th>
                        <th class="px-5 py-3 font-medium">Deskripsi</th>
                        <th class="px-5 py-3 font-medium">Potongan</th>
                        <th class="px-5 py-3 font-medium">Pemakaian</th>
                        <th class="px-5 py-3 font-medium">Berlaku s/d</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($voucher as $v)
                        @php $persen = (int) round($v->terpakai / max($v->kuota, 1) * 100); @endphp
                        <tr class="border-t border-stone-100 align-middle">
                            <td class="px-5 py-3.5">
                                <span class="rounded-xl border border-dashed border-orange-300 bg-orange-50 px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-orange-700">{{ $v->kode }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-stone-700">{{ $v->deskripsi }}</td>
                            <td class="px-5 py-3.5 font-bold text-orange-600">{{ $v->potongan }}%</td>
                            <td class="px-5 py-3.5">
                                <p class="text-xs text-stone-600">{{ $angka($v->terpakai) }} / {{ $angka($v->kuota) }}</p>
                                <div class="mt-1 h-1.5 w-28 overflow-hidden rounded-full bg-stone-100">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min($persen, 100) }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-500">{{ $v->berlaku_sampai->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3.5"><x-badge :tone="$v->status === 'aktif' ? 'emerald' : 'stone'">{{ $v->status === 'aktif' ? 'Aktif' : 'Berakhir' }}</x-badge></td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end">
                                    <x-aksi-btn aksi="hapus-voucher" :ref="$v->kode" tone="red" :confirm="'Hapus voucher '.$v->kode.'?'">Hapus</x-aksi-btn>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
