@extends('layouts.mitra')
@section('title', 'Ulasan Pembeli')
@section('page_title', 'Ulasan Pembeli')

@section('content')
    @php
        $jumlahUlasan  = $ulasan->count();
        $total         = max($jumlahUlasan, 1);
        $belumDibalas  = $ulasan->filter(fn ($u) => empty($u->balasan))->count();
        $sudahDibalas  = $jumlahUlasan - $belumDibalas;
        $input         = 'w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
        $bintang       = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
        $templateBalas = [
            'Terima kasih banyak sudah menyelamatkan makanan kami!',
            'Terima kasih atas ulasannya, ditunggu pesanan berikutnya.',
            'Mohon maaf atas kekurangannya, akan segera kami perbaiki.',
        ];
    @endphp

    <div class="grid items-start gap-6 lg:grid-cols-3">

        {{-- ====== KOLOM KIRI: RINGKASAN RATING TOKO ====== --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-6 lg:col-span-1">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-bold text-stone-800">Ringkasan Rating Toko</p>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700">
                    {{ $jumlahUlasan }} ulasan
                </span>
            </div>

            <div class="mt-4 flex items-center gap-4 rounded-2xl border border-stone-100 bg-[#FAF8F5] p-4">
                <div class="flex items-baseline gap-1">
                    <span class="text-4xl font-bold tracking-tight text-stone-900 sm:text-5xl">{{ number_format($rata, 1, ',', '.') }}</span>
                    <span class="text-sm font-medium text-stone-400">/ 5,0</span>
                </div>
                <div class="min-w-0 border-l border-stone-200 pl-4">
                    <p class="text-lg tracking-wider text-amber-500" aria-label="Rating {{ $rata }} dari 5">{{ $bintang((int) round($rata)) }}</p>
                    <p class="mt-0.5 text-xs text-stone-500">
                        {{ $jumlahUlasan > 0 ? 'Rata-rata kepuasan pembeli' : 'Belum ada penilaian' }}
                    </p>
                </div>
            </div>

            {{-- Distribusi Bintang --}}
            <div class="mt-5 space-y-2.5">
                @foreach ($distribusi as $bintangNilai => $jumlah)
                    @php $persen = $jumlahUlasan > 0 ? round($jumlah / $total * 100) : 0; @endphp
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-8 shrink-0 font-medium text-stone-600">{{ $bintangNilai }} ★</span>
                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full rounded-full bg-amber-400 transition-all" style="width: {{ $persen }}%"></div>
                        </div>
                        <span class="w-7 shrink-0 text-right text-xs font-semibold text-stone-500">{{ $jumlah }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Statistik Respons --}}
            <div class="mt-5 grid grid-cols-2 gap-2.5 border-t border-stone-100 pt-4 text-center">
                <div class="rounded-2xl bg-orange-50/70 p-3">
                    <p class="text-lg font-bold text-orange-600">{{ $belumDibalas }}</p>
                    <p class="text-[11px] font-medium text-stone-600">Perlu dibalas</p>
                </div>
                <div class="rounded-2xl bg-emerald-50/70 p-3">
                    <p class="text-lg font-bold text-emerald-600">{{ $sudahDibalas }}</p>
                    <p class="text-[11px] font-medium text-stone-600">Sudah dibalas</p>
                </div>
            </div>

            <div class="mt-4 rounded-2xl border border-emerald-200/70 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-emerald-800">
                Balasan yang cepat dan ramah meningkatkan kepercayaan pembeli untuk kembali menyelamatkan paket surplus Anda.
            </div>
        </section>

        {{-- ====== KOLOM KANAN: FILTER & DAFTAR ULASAN ====== --}}
        <section class="space-y-4 lg:col-span-2">
            {{-- Header & Tab Filter Status Balasan --}}
            <div class="flex flex-col gap-3 rounded-3xl border border-stone-200 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Semua Ulasan Masuk</h2>
                    <p class="text-xs text-stone-500">Tanggapi masukan pembeli langsung dari halaman ini.</p>
                </div>

                <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter status balasan">
                    <button type="button" data-filter="semua"
                            class="filter-ulasan rounded-xl border border-orange-600 bg-orange-600 px-3 py-1.5 text-xs font-bold text-white transition">
                        Semua ({{ $jumlahUlasan }})
                    </button>
                    <button type="button" data-filter="belum"
                            class="filter-ulasan rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:border-orange-300 hover:text-orange-600">
                        Belum Dibalas ({{ $belumDibalas }})
                    </button>
                    <button type="button" data-filter="sudah"
                            class="filter-ulasan rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:border-orange-300 hover:text-orange-600">
                        Sudah Dibalas ({{ $sudahDibalas }})
                    </button>
                </div>
            </div>

            {{-- Daftar Kartu Ulasan --}}
            @forelse ($ulasan as $u)
                <article data-status="{{ $u->balasan ? 'sudah' : 'belum' }}"
                         class="item-ulasan rounded-3xl border border-stone-200 bg-white p-5 shadow-sm transition sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-orange-100 text-sm font-bold text-orange-700" aria-hidden="true">
                                {{ Str::upper(Str::substr($u->pembeli, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate font-bold text-stone-900">{{ $u->pembeli }}</p>
                                    @if ($u->balasan)
                                        <x-badge tone="emerald">Dibalas</x-badge>
                                    @else
                                        <x-badge tone="amber">Menunggu Balasan</x-badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-xs text-stone-500">{{ $u->tanggal->translatedFormat('d M Y') }} · {{ $u->produk }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 whitespace-nowrap text-base tracking-wider text-amber-500 sm:text-lg" aria-label="{{ $u->rating }} dari 5">
                            {{ $bintang($u->rating) }}
                        </span>
                    </div>

                    <p class="mt-3.5 text-sm leading-relaxed text-stone-700 sm:text-[15px]">{{ $u->komentar }}</p>

                    @if ($u->balasan)
                        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4">
                            <p class="text-xs font-bold text-emerald-700">Balasan Toko</p>
                            <p class="mt-1 text-sm text-emerald-900">{{ $u->balasan }}</p>
                        </div>
                    @else
                        <div class="mt-4 border-t border-stone-100 pt-4">
                            {{-- Pilihan Template Balasan Cepat --}}
                            <div class="mb-2.5 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-semibold text-stone-400">Balas cepat:</span>
                                @foreach ($templateBalas as $teks)
                                    <button type="button"
                                            data-target="balasan-{{ $u->id }}"
                                            data-teks="{{ $teks }}"
                                            class="btn-quick-reply rounded-xl border border-stone-200 bg-stone-50 px-2.5 py-1 text-left text-[11px] font-medium text-stone-600 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700">
                                        {{ Str::limit($teks, 38) }}
                                    </button>
                                @endforeach
                            </div>

                            <form method="POST" action="{{ route('mitra.aksi') }}" class="flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input type="hidden" name="aksi" value="balas-ulasan">
                                <input type="hidden" name="id" value="{{ $u->id }}">
                                <label for="balasan-{{ $u->id }}" class="sr-only">Balasan untuk {{ $u->pembeli }}</label>
                                <input id="balasan-{{ $u->id }}" name="balasan" type="text" required minlength="3" maxlength="300"
                                       placeholder="Tulis balasan untuk {{ $u->pembeli }}..." class="{{ $input }}">
                                <button type="submit"
                                        class="min-h-11 shrink-0 whitespace-nowrap rounded-2xl bg-orange-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                                    Kirim Balasan
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <div class="flex flex-col items-center justify-center rounded-3xl border border-stone-200 bg-white px-6 py-16 text-center shadow-sm">
                    <div class="grid h-12 w-12 place-items-center rounded-2xl border border-orange-100 bg-orange-50 text-orange-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3.5-3.5H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-base font-bold text-stone-900">Belum ada ulasan dari pembeli</h3>
                    <p class="mt-1 max-w-md text-sm text-stone-500">
                        Ulasan dan rating bintang akan muncul di sini setelah pembeli menyelesaikan pengambilan pesanan paket surplus dari toko Anda.
                    </p>
                </div>
            @endforelse

            {{-- State Kosong Saat Filter Tidak Menemukan Ulasan --}}
            <div id="filter-kosong" class="hidden rounded-3xl border border-stone-200 bg-white px-6 py-12 text-center shadow-sm">
                <p class="font-bold text-stone-800">Tidak ada ulasan pada kategori filter ini</p>
                <p class="mt-1 text-xs text-stone-500">Pilih tab "Semua" untuk melihat seluruh ulasan pembeli.</p>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Isi otomatis kolom balasan saat tombol template cepat diklik
        document.querySelectorAll('.btn-quick-reply').forEach((btn) => {
            btn.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                if (input) {
                    input.value = this.dataset.teks;
                    input.focus();
                }
            });
        });

        // 2. Filter cepat (Semua / Belum Dibalas / Sudah Dibalas)
        const filterBtns = document.querySelectorAll('.filter-ulasan');
        const items      = document.querySelectorAll('.item-ulasan');
        const emptyBox   = document.getElementById('filter-kosong');

        filterBtns.forEach((btn) => {
            btn.addEventListener('click', function () {
                const target = this.dataset.filter;

                filterBtns.forEach((b) => {
                    b.classList.remove('border-orange-600', 'bg-orange-600', 'text-white', 'font-bold');
                    b.classList.add('border-stone-200', 'bg-white', 'text-stone-600', 'font-semibold');
                });
                this.classList.remove('border-stone-200', 'bg-white', 'text-stone-600', 'font-semibold');
                this.classList.add('border-orange-600', 'bg-orange-600', 'text-white', 'font-bold');

                let tampil = 0;
                items.forEach((item) => {
                    const cocok = target === 'semua' || item.dataset.status === target;
                    item.classList.toggle('hidden', !cocok);
                    if (cocok) tampil++;
                });

                if (emptyBox && items.length > 0) {
                    emptyBox.classList.toggle('hidden', tampil > 0);
                }
            });
        });
    })();
</script>
@endpush