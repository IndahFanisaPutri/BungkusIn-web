@extends('layouts.admin')
@section('title', 'Dashboard Utama')
@section('page_title', 'Dashboard Utama')

@section('content')
    {{-- ====== 4 KPI CARD OPERASIONAL ====== --}}
    <section aria-label="Indikator utama" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpi as $k)
            <div class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-stone-500">{{ $k->label }}</p>
                <p class="mt-3 flex items-baseline gap-1.5">
                    <span class="text-3xl font-bold tracking-tight text-stone-900">{{ $k->nilai }}</span>
                    <span class="text-sm text-stone-500">{{ $k->satuan }}</span>
                </p>
                <p class="mt-2 text-xs {{ $k->tone === 'emerald' ? 'text-emerald-600' : 'text-stone-500' }}">{{ $k->catatan }}</p>
            </div>
        @endforeach
    </section>

    {{-- ====== GRID UTAMA: KIRI (OPERASIONAL & ANTREAN) + KANAN (AKSI CEPAT & PENGATURAN) ====== --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-3">

        {{-- ================= KOLOM KIRI (2/3 LEBAR) ================= --}}
        <div class="space-y-6 lg:col-span-2">

            {{-- 1. ANTREAN VERIFIKASI MITRA BARU --}}
            <section class="rounded-3xl border border-stone-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-stone-900">Antrean Verifikasi Mitra Baru</h2>
                        @if ($antrean->count() > 0)
                            <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-700">{{ $antrean->count() }}</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.mitra.index') }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">Kelola semua mitra →</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-6 py-3 font-medium">Toko</th>
                                <th class="px-6 py-3 font-medium">Pemilik</th>
                                <th class="px-6 py-3 font-medium">Mendaftar</th>
                                <th class="px-6 py-3 text-right font-medium">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($antrean as $m)
                                <tr class="border-t border-stone-100 hover:bg-stone-50/60">
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-stone-900">{{ $m->nama_toko }}</p>
                                        <p class="text-xs text-stone-500">{{ $m->kota ?: 'Alamat belum lengkap' }}</p>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <p class="text-stone-800">{{ $m->pemilik }}</p>
                                        <p class="text-xs text-stone-500">{{ $m->email }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-stone-500">{{ $m->bergabung->diffForHumans() }}</td>
                                    <td class="px-6 py-3.5">
                                        <div class="flex justify-end gap-2">
                                            <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald">Setujui</x-aksi-btn>
                                            <x-aksi-btn :url="route('admin.mitra.status', $m->id)" method="PATCH" :fields="['status' => 'rejected']" tone="red" confirm="Tolak pengajuan mitra ini?">Tolak</x-aksi-btn>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-sm text-stone-500">Tidak ada antrean verifikasi mitra saat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 2. MONITORING TRANSAKSI LIVE --}}
            <section class="rounded-3xl border border-stone-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-stone-900">Monitoring Transaksi Live</h2>
                        <p class="text-xs text-stone-500">Pesanan paket surplus terbaru yang masuk ke sistem</p>
                    </div>
                    <a href="{{ route('admin.transaksi.index') }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">Semua transaksi →</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-6 py-3 font-medium">Kode Pesanan</th>
                                <th class="px-6 py-3 font-medium">Pembeli & Toko</th>
                                <th class="px-6 py-3 font-medium">Nominal</th>
                                <th class="px-6 py-3 font-medium">Status Bayar</th>
                                <th class="px-6 py-3 text-right font-medium">Pick-Up</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transaksiLive as $t)
                                @php
                                    $badgeBayar = match ($t->payment_status) {
                                        'paid', 'settlement' => ['label' => 'Lunas', 'class' => 'bg-emerald-100 text-emerald-700'],
                                        'failed', 'expired'  => ['label' => 'Gagal', 'class' => 'bg-red-100 text-red-700'],
                                        default              => ['label' => 'Pending', 'class' => 'bg-amber-100 text-amber-800'],
                                    };
                                    $badgeAmbil = match ($t->fulfillment_status) {
                                        'picked_up', 'completed' => ['label' => 'Selesai', 'class' => 'bg-stone-100 text-stone-700'],
                                        'ready'                  => ['label' => 'Siap Diambil', 'class' => 'bg-orange-100 text-orange-700'],
                                        'cancelled'              => ['label' => 'Dibatalkan', 'class' => 'bg-red-50 text-red-600'],
                                        default                  => ['label' => 'Menunggu', 'class' => 'bg-stone-100 text-stone-500'],
                                    };
                                @endphp
                                <tr class="border-t border-stone-100 hover:bg-stone-50/60">
                                    <td class="px-6 py-3.5">
                                        <span class="font-mono text-xs font-bold text-stone-900">{{ $t->kode }}</span>
                                        <p class="text-[11px] text-stone-400">{{ $t->waktu->diffForHumans() }}</p>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <p class="font-medium text-stone-900">{{ $t->pembeli }}</p>
                                        <p class="text-xs text-stone-500">{{ $t->toko }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 font-bold text-stone-900">{{ $rp($t->total) }}</td>
                                    <td class="px-6 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeBayar['class'] }}">
                                            {{ $badgeBayar['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeAmbil['class'] }}">
                                            {{ $badgeAmbil['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-stone-500">Belum ada transaksi tercatat di sistem.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 3. ANTREAN PENCAIRAN DANA / PAYOUT MITRA --}}
            <section class="rounded-3xl border border-stone-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-stone-900">Antrean Pencairan Dana (Payout Mitra)</h2>
                        @if ($antreanPayout->count() > 0)
                            <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-700">{{ $antreanPayout->count() }}</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.keuangan.index') }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">Riwayat keuangan →</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-6 py-3 font-medium">Toko Mitra</th>
                                <th class="px-6 py-3 font-medium">Nominal Cair</th>
                                <th class="px-6 py-3 font-medium">Potongan Komisi</th>
                                <th class="px-6 py-3 font-medium">Diajukan</th>
                                <th class="px-6 py-3 text-right font-medium">Konfirmasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($antreanPayout as $p)
                                <tr class="border-t border-stone-100 hover:bg-stone-50/60">
                                    <td class="px-6 py-3.5 font-bold text-stone-900">{{ $p->toko }}</td>
                                    <td class="px-6 py-3.5 font-bold text-emerald-700">{{ $rp($p->jumlah) }}</td>
                                    <td class="px-6 py-3.5 text-stone-600">{{ $rp($p->komisi) }}</td>
                                    <td class="px-6 py-3.5 text-xs text-stone-500">{{ $p->diajukan->diffForHumans() }}</td>
                                    <td class="px-6 py-3.5">
                                        <div class="flex justify-end gap-2">
                                            <x-aksi-btn :url="route('admin.payout.status', $p->id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald">Setujui</x-aksi-btn>
                                            <x-aksi-btn :url="route('admin.payout.status', $p->id)" method="PATCH" :fields="['status' => 'rejected']" tone="red" confirm="Tolak pengajuan pencairan dana ini?">Tolak</x-aksi-btn>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-stone-500">Tidak ada pengajuan penarikan dana yang menunggu persetujuan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- ================= KOLOM KANAN (1/3 LEBAR) ================= --}}
        <div class="space-y-6">

            {{-- 4. PUSAT AKSI CEPAT / QUICK ACTIONS (TANPA BINGKAI HITAM) --}}
            <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-stone-900">Pusat Aksi Cepat</h2>
                <p class="mt-0.5 text-xs text-stone-500">Pintasan kontrol operasional Super Admin</p>

                <div class="mt-4 space-y-3">
                    <a href="{{ route('admin.katalog.index') }}"
                       class="flex items-center justify-between rounded-xl border-0 bg-[#FAF8F5] px-4 py-3 text-sm font-medium text-stone-800 transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none">
                        <span>Moderasi Katalog & Kategori</span>
                        @if ($produkNonaktif > 0)
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ $produkNonaktif }}</span>
                        @else
                            <span class="text-stone-400">→</span>
                        @endif
                    </a>

                    <a href="{{ route('admin.konten.index') }}"
                       class="flex items-center justify-between rounded-xl border-0 bg-[#FAF8F5] px-4 py-3 text-sm font-medium text-stone-800 transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none">
                        <span>Buat Voucher & Kelola Banner</span>
                        <span class="text-stone-400">→</span>
                    </a>

                    <a href="{{ route('admin.users.index') }}"
                       class="flex items-center justify-between rounded-xl border-0 bg-[#FAF8F5] px-4 py-3 text-sm font-medium text-stone-800 transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none">
                        <span>Kelola Akun Pembeli & Mitra</span>
                        <span class="text-stone-400">→</span>
                    </a>

                    <a href="{{ route('admin.transaksi.index') }}"
                       class="flex items-center justify-between rounded-xl border-0 bg-[#FAF8F5] px-4 py-3 text-sm font-medium text-stone-800 transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none">
                        <span>Audit Pembayaran Midtrans</span>
                        <span class="text-stone-400">→</span>
                    </a>
                </div>
            </section>

            {{-- 5. KONTROL PENGATURAN SISTEM & CRUD PROMO BERANDA --}}
            <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Kontrol Sistem & Promo</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Pengaturan komisi platform & kelola promo halaman utama</p>
                </div>

                {{-- Form Ubah Komisi Platform --}}
                <form method="POST" action="{{ route('admin.komisi.update') }}" class="mt-5 rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                    @csrf
                    <label for="komisi-platform" class="block text-xs font-bold uppercase tracking-wide text-stone-700">
                        Komisi Platform (%)
                    </label>
                    <div class="mt-2.5 flex items-center gap-2">
                        <input id="komisi-platform" type="number" name="komisi" min="1" max="30" step="0.5"
                               value="{{ $komisiPersen }}"
                               class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3.5 text-sm font-bold text-stone-900 focus:border-orange-500 focus:outline-none">
                        <button type="submit"
                                class="h-10 shrink-0 rounded-xl bg-orange-600 px-4 text-xs font-bold text-white shadow-sm transition hover:bg-orange-700">
                            Simpan
                        </button>
                    </div>
                    <p class="mt-2 text-[11px] leading-relaxed text-stone-500">
                        Potongan platform aktif sebesar <strong class="text-stone-700">{{ $komisiPersen }}%</strong> dari setiap pesanan lunas.
                    </p>
                </form>

                {{-- Form Tambah Promo Baru --}}
                <form method="POST" action="{{ route('admin.promo.store') }}" class="mt-4 rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                    @csrf
                    <p class="text-xs font-bold uppercase tracking-wide text-stone-700">Tambah Promo Baru</p>

                    <div class="mt-3 space-y-3">
                        <div class="flex gap-2">
                            <div class="flex-1">
                                <label class="mb-1 block text-[11px] font-medium text-stone-500">Kode Voucher</label>
                                <input type="text" name="code" placeholder="HEMAT50" required
                                       class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3 font-mono text-xs font-bold uppercase text-stone-900 placeholder:font-sans placeholder:font-normal placeholder:text-stone-400 focus:border-orange-500 focus:outline-none">
                            </div>
                            <div class="w-24 shrink-0">
                                <label class="mb-1 block text-[11px] font-medium text-stone-500">Diskon (%)</label>
                                <input type="number" name="discount_percent" min="1" max="100" placeholder="50" required
                                       class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-center text-xs font-bold text-stone-900 placeholder:font-normal placeholder:text-stone-400 focus:border-orange-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-stone-500">Keterangan Promo</label>
                            <input type="text" name="title" placeholder="Contoh: Diskon 50% Paket Surplus Pertama" required
                                   class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-xs text-stone-900 placeholder:text-stone-400 focus:border-orange-500 focus:outline-none">
                        </div>

                        <button type="submit"
                                class="mt-1 h-10 w-full rounded-xl bg-orange-600 px-4 text-xs font-bold text-white shadow-sm transition hover:bg-orange-700">
                            Tambah & Tayangkan Promo
                        </button>
                    </div>
                </form>

                {{-- Daftar Promo (Edit, Aktif/Nonaktif, Hapus) --}}
                <div class="mt-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Daftar Promo Terdaftar</p>
                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-stone-600">{{ $promos->count() }}</span>
                    </div>

                    <div class="mt-3 space-y-3">
                        @forelse ($promos as $promo)
                            <div class="rounded-2xl border border-stone-200 bg-white p-4 transition hover:border-stone-300">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-sm font-bold tracking-tight text-stone-900">{{ $promo->code }}</span>
                                            <span class="rounded-lg bg-orange-50 px-2 py-0.5 text-[11px] font-bold text-orange-700">
                                                -{{ $promo->discount_percent }}%
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs leading-relaxed text-stone-600">{{ $promo->title }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-wide {{ $promo->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                        {{ $promo->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                    </span>
                                </div>

                                {{-- Form Edit Inline (Membulat & Selaras) --}}
                                <details class="mt-3 group">
                                    <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-lg bg-orange-50 px-2.5 py-1 text-xs font-semibold text-orange-700 transition hover:bg-orange-100">
                                        <span>Edit detail promo</span>
                                    </summary>

                                    <form method="POST" action="{{ route('admin.promo.update', $promo->id) }}" class="mt-3 space-y-3 rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-3.5">
                                        @csrf
                                        @method('PATCH')
                                        <div class="flex gap-2">
                                            <div class="flex-1">
                                                <label class="mb-1 block text-[11px] font-medium text-stone-600">Kode Voucher</label>
                                                <input type="text" name="code" value="{{ $promo->code }}" required
                                                       class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3 font-mono text-xs font-bold uppercase text-stone-900 focus:border-orange-500 focus:outline-none">
                                            </div>
                                            <div class="w-24 shrink-0">
                                                <label class="mb-1 block text-[11px] font-medium text-stone-600">Diskon (%)</label>
                                                <input type="number" name="discount_percent" min="1" max="100" value="{{ $promo->discount_percent }}" required
                                                       class="h-10 w-full rounded-xl border border-stone-200 bg-white px-2.5 text-center text-xs font-bold text-stone-900 focus:border-orange-500 focus:outline-none">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-stone-600">Keterangan Promo</label>
                                            <input type="text" name="title" value="{{ $promo->title }}" required
                                                   class="h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-xs text-stone-900 focus:border-orange-500 focus:outline-none">
                                        </div>
                                        <button type="submit" class="h-10 w-full rounded-xl bg-orange-600 px-4 text-xs font-bold text-white shadow-sm transition hover:bg-orange-700">
                                            Simpan Perubahan
                                        </button>
                                    </form>
                                </details>

                                {{-- Tombol Toggle Aktif/Nonaktif & Hapus --}}
                                <div class="mt-3.5 flex items-center gap-2 border-t border-stone-100 pt-3">
                                    <form method="POST" action="{{ route('admin.promo.toggle', $promo->id) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="h-9 w-full rounded-xl border px-3 text-xs font-bold transition
                                                       {{ $promo->is_active
                                                          ? 'border-stone-200 bg-stone-50 text-stone-700 hover:bg-stone-100'
                                                          : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.promo.destroy', $promo->id) }}" onsubmit="return confirm('Hapus promo {{ $promo->code }} secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="h-9 rounded-xl border border-red-200 bg-red-50/70 px-3.5 text-xs font-bold text-red-600 transition hover:bg-red-100">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="rounded-2xl border border-dashed border-stone-200 py-6 text-center text-xs text-stone-500">
                                Belum ada promo yang dibuat.
                            </p>
                        @endforelse
                    </div>
                </div>
            </section>

        </div>
    </div>
@endsection