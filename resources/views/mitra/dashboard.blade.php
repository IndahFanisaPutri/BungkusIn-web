@extends('layouts.mitra')
@section('title', 'Dashboard Toko')
@section('page_title', 'Dashboard Toko')

@section('content')
    @php
        $inputTiket = 'w-full rounded-2xl border border-stone-200 bg-white px-4 py-3 font-mono text-base font-bold uppercase tracking-widest text-stone-900 placeholder:font-sans placeholder:text-sm placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-stone-400 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15';
    @endphp

    {{-- ====== BANNER STATUS VERIFIKASI TOKO ====== --}}
    @if ($statusToko !== 'approved')
        @php
            $infoStatus = [
                'pending'   => ['border-amber-200 bg-amber-50 text-amber-900', 'Toko Anda sedang menunggu verifikasi admin', 'Produk yang Anda tambahkan belum akan tampil di katalog publik sampai toko disetujui.'],
                'rejected'  => ['border-red-200 bg-red-50 text-red-900', 'Pengajuan toko Anda ditolak', 'Produk tidak akan tampil di katalog publik. Hubungi admin BungkusIn untuk mengajukan ulang.'],
                'suspended' => ['border-red-200 bg-red-50 text-red-900', 'Toko Anda sedang ditangguhkan', 'Seluruh produk disembunyikan dari katalog publik sampai admin mengaktifkan kembali toko Anda.'],
            ][$statusToko] ?? ['border-stone-200 bg-white text-stone-800', 'Status toko: '.$statusToko, 'Produk belum tampil di katalog publik.'];
        @endphp
        <div role="alert" class="mb-6 rounded-3xl border p-5 shadow-sm {{ $infoStatus[0] }}">
            <p class="font-bold">{{ $infoStatus[1] }}</p>
            <p class="mt-0.5 text-sm">{{ $infoStatus[2] }}</p>
        </div>
    @endif

    {{-- ====== KARTU STATUS OPERASIONAL & SWITCH BUKA / TUTUP TOKO ====== --}}
    <section class="rounded-3xl border p-4 shadow-sm transition sm:px-6 sm:py-5 {{ $tokoBuka ? 'border-emerald-200 bg-emerald-50' : 'border-stone-200 bg-stone-100' }}">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold tracking-tight sm:text-xl {{ $tokoBuka ? 'text-emerald-950' : 'text-stone-900' }}">
                        {{ $tokoBuka ? 'Toko Sedang BUKA' : 'Toko Sedang TUTUP' }}
                    </h2>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $tokoBuka ? 'bg-emerald-600 text-white' : 'bg-stone-600 text-white' }}">
                        {{ $tokoBuka ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <p class="mt-1 text-xs sm:text-sm {{ $tokoBuka ? 'text-emerald-800' : 'text-stone-600' }}">
                    {{ $tokoBuka ? 'Produk surplus tampil di katalog dan dapat dipesan pembeli.' : 'Produk disembunyikan sementara dari katalog hingga toko dibuka kembali.' }}
                </p>
            </div>

            <form method="POST" action="{{ route('mitra.toko.status') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="status" value="{{ $tokoBuka ? 'tutup' : 'buka' }}">

                <button type="submit"
                        role="switch"
                        aria-checked="{{ $tokoBuka ? 'true' : 'false' }}"
                        aria-label="{{ $tokoBuka ? 'Tutup toko' : 'Buka toko' }}"
                        style="border: none; outline: none; box-shadow: none;"
                        class="relative inline-flex h-8 w-14 cursor-pointer items-center rounded-full border-0 p-0 outline-none ring-0 transition focus:outline-none focus:ring-0 {{ $tokoBuka ? 'bg-emerald-600' : 'bg-stone-300' }}">
                    <span class="absolute left-1 top-1 h-6 w-6 rounded-full bg-white shadow-sm transition {{ $tokoBuka ? 'translate-x-6' : '' }}"></span>
                </button>
            </form>
        </div>
    </section>

    {{-- ====== 4 KPI HARIAN ====== --}}
    <section aria-label="Indikator harian" class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ($kpi as $k)
            <div class="rounded-3xl border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-stone-500 sm:text-sm">{{ $k->label }}</p>
                </div>
                <p class="mt-3 flex flex-wrap items-baseline gap-1.5">
                    <span class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">{{ $k->nilai }}</span>
                    @if ($k->satuan) <span class="text-xs text-stone-500 sm:text-sm">{{ $k->satuan }}</span> @endif
                </p>
                <p class="mt-2 text-xs {{ $k->tone === 'emerald' ? 'text-emerald-600' : 'text-stone-500' }}">{{ $k->catatan }}</p>
            </div>
        @endforeach
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">

        {{-- ====== VALIDASI KODE TIKET (SCAN QR KAMERA / ALAT SCANNER / INPUT MANUAL) ====== --}}
        <section class="rounded-3xl border border-orange-200 bg-orange-50 p-5 shadow-sm sm:p-6 lg:col-span-2">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Validasi Tiket Pick-Up</h2>
                <p class="mt-1 text-sm text-stone-600">Scan QR Code pembeli atau masukkan kode tiket sebelum menyerahkan makanan.</p>
            </div>

            {{-- 1. Tombol & Area Kamera QR Scanner --}}
            <div class="mt-5">
                <button type="button" id="btn-toggle-scanner"
                        class="flex min-h-12 w-full items-center justify-center gap-2 rounded-2xl border border-orange-300 bg-white px-4 py-3 text-sm font-bold text-orange-700 shadow-sm transition hover:bg-orange-100/60">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 12h10"/>
                    </svg>
                    <span id="label-toggle-scanner">Scan QR via Kamera</span>
                </button>

                {{-- Area Preview Kamera (Bersih tanpa teks keterangan di bawahnya) --}}
                <div id="scanner-wrapper" class="mt-3 hidden overflow-hidden rounded-2xl border border-orange-200 bg-stone-900 p-2">
                    <div id="qr-reader" class="w-full overflow-hidden rounded-xl"></div>
                </div>

                {{-- Pesan Error jika kamera tidak tersedia / ditolak --}}
                <p id="scanner-error" class="mt-2.5 hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></p>
            </div>

            {{-- 2. Pemisah Rapi dengan Garis Border Standar --}}
            <div class="mt-5 border-t border-orange-200/80 pt-4">
                <label for="kode-dashboard" class="mb-2 block text-xs font-bold uppercase tracking-wider text-stone-500">
                    Atau Ketik Kode / Alat Scan
                </label>

                {{-- Form Input Kode --}}
                <form id="form-validasi-tiket" method="POST" action="{{ route('mitra.aksi') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="aksi" value="validasi-tiket">
                    <input id="kode-dashboard" name="kode" type="text" required maxlength="20" autocomplete="off" inputmode="text"
                           placeholder="Contoh: BKS-8841" value="{{ old('aksi') === 'validasi-tiket' ? old('kode') : '' }}" class="{{ $inputTiket }}">
                    <button type="submit" id="btn-submit-tiket"
                            class="min-h-12 w-full rounded-2xl bg-orange-600 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                        Validasi Tiket
                    </button>
                </form>

                <p class="mt-3 text-xs text-stone-500">
                    Mendukung kamera HP/laptop, alat scanner kasir, atau ketik manual (<span class="font-mono font-bold text-stone-700">BKS-0000</span>).
                </p>
            </div>
        </section>

        {{-- ====== PESANAN MENUNGGU DIAMBIL ====== --}}
        <section class="rounded-3xl border border-stone-200 bg-white shadow-sm lg:col-span-3">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Menunggu Diambil</h2>
                    <p class="text-sm text-stone-500">Pesanan terbaru yang belum diserahkan.</p>
                </div>
                <a href="{{ route('mitra.pesanan.index') }}" class="whitespace-nowrap text-sm font-medium text-orange-600 hover:text-orange-700">Semua pesanan →</a>
            </div>

            <ul class="divide-y divide-stone-100">
                @forelse ($menunggu as $o)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-sm font-bold tracking-wider text-stone-800">{{ $o->kode }}</span>
                                <x-badge tone="emerald">Dibayar</x-badge>
                            </div>
                            <p class="mt-1.5 font-bold text-stone-900">{{ $o->pembeli }}</p>
                            <p class="truncate text-sm text-stone-600">{{ $o->item }}</p>
                            <p class="text-xs text-stone-500">Batas ambil {{ $o->batas_ambil->format('H:i') }} · {{ $o->metode }}</p>
                        </div>
                        <x-mitra-btn aksi="validasi-tiket" :fields="['kode' => $o->kode]" tone="emerald" class="sm:w-auto">Validasi</x-mitra-btn>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-stone-500">Tidak ada pesanan yang menunggu diambil.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- ====== SCRIPT QR CODE SCANNER (KAMERA & ALAT SCANNER EKSTERNAL) ====== --}}
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnToggle   = document.getElementById('btn-toggle-scanner');
            const labelToggle = document.getElementById('label-toggle-scanner');
            const wrapper     = document.getElementById('scanner-wrapper');
            const errorBox    = document.getElementById('scanner-error');
            const inputKode   = document.getElementById('kode-dashboard');
            const formTiket   = document.getElementById('form-validasi-tiket');
            const btnSubmit   = document.getElementById('btn-submit-tiket');

            let html5QrCode = null;
            let isScanning  = false;
            let isSubmitted = false;

            function ekstrakKodeTiket(rawText) {
                const bersih = (rawText || '').trim().toUpperCase();
                const match  = bersih.match(/BKS-[A-Z0-9]+/);
                return match ? match[0] : bersih;
            }

            function prosesHasilScan(decodedText) {
                if (isSubmitted) return;
                const kode = ekstrakKodeTiket(decodedText);
                if (!kode) return;

                isSubmitted = true;
                inputKode.value = kode;
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Memvalidasi ' + kode + '...';

                hentikanKamera().finally(() => {
                    formTiket.submit();
                });
            }

            async function mulaiKamera() {
                errorBox.classList.add('hidden');
                wrapper.classList.remove('hidden');
                labelToggle.textContent = 'Tutup Kamera Scan';

                if (typeof Html5Qrcode === 'undefined') {
                    wrapper.classList.add('hidden');
                    labelToggle.textContent = 'Scan QR via Kamera';
                    tampilkanError('Library pemindai gagal dimuat. Periksa koneksi internet atau ketik kode secara manual.');
                    return;
                }

                try {
                    html5QrCode = new Html5Qrcode('qr-reader');
                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        (decodedText) => prosesHasilScan(decodedText),
                        () => {}
                    );
                    isScanning = true;
                } catch (err) {
                    wrapper.classList.add('hidden');
                    labelToggle.textContent = 'Scan QR via Kamera';
                    tampilkanError('Kamera tidak dapat diakses atau izin ditolak. Silakan gunakan alat scan atau ketik kode secara manual.');
                }
            }

            async function hentikanKamera() {
                if (html5QrCode && isScanning) {
                    try {
                        await html5QrCode.stop();
                        html5QrCode.clear();
                    } catch (e) {}
                }
                isScanning = false;
                wrapper.classList.add('hidden');
                labelToggle.textContent = 'Scan QR via Kamera';
            }

            function tampilkanError(pesan) {
                errorBox.textContent = pesan;
                errorBox.classList.remove('hidden');
            }

            btnToggle.addEventListener('click', function () {
                if (isScanning) {
                    hentikanKamera();
                } else {
                    mulaiKamera();
                }
            });

            inputKode.addEventListener('change', function () {
                inputKode.value = ekstrakKodeTiket(inputKode.value);
            });
        });
    </script>
@endsection