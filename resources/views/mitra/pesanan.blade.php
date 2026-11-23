@extends('layouts.mitra')
@section('title', 'Pesanan & Pick-Up')
@section('page_title', 'Pesanan & Pick-Up')

@section('content')
    @php
        $tabs = ['menunggu' => 'Menunggu Diambil', 'selesai' => 'Selesai', 'kedaluwarsa' => 'Kedaluwarsa'];
        $toneAmbil = ['menunggu' => 'orange', 'selesai' => 'emerald', 'kedaluwarsa' => 'stone'];
        $labelAmbil = ['menunggu' => 'Menunggu Diambil', 'selesai' => 'Selesai', 'kedaluwarsa' => 'Kedaluwarsa'];
        $toneBayar = ['settlement' => 'emerald', 'pending' => 'amber', 'expire' => 'stone'];
        $inputTiket = 'w-full rounded-2xl border border-stone-200 bg-white px-4 py-3 font-mono text-base font-bold uppercase tracking-widest text-stone-900 placeholder:font-sans placeholder:text-sm placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-stone-400 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15';
    @endphp

    {{-- ====== VERIFIKASI KODE TIKET (SCAN QR KAMERA / ALAT SCANNER / INPUT MANUAL) ====== --}}
    <section class="rounded-3xl border border-orange-200 bg-orange-50 p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0 lg:max-w-lg">
                <h2 class="text-lg font-bold text-stone-900">Verifikasi Kode Tiket Pick-Up</h2>
                <p class="mt-0.5 text-sm text-stone-600">Scan QR Code pembeli via kamera, gunakan alat scanner, atau masukkan kode tiket sebelum makanan diserahkan.</p>
            </div>

            <div class="flex w-full flex-col gap-2.5 sm:flex-row sm:items-center lg:w-auto">
                {{-- Tombol Buka / Tutup Kamera QR Scanner --}}
                <button type="button" id="btn-toggle-scanner-pesanan"
                        class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-2xl border border-orange-300 bg-white px-4 py-3 text-sm font-bold text-orange-700 shadow-sm transition hover:bg-orange-100/60">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 12h10"/>
                    </svg>
                    <span id="label-toggle-scanner-pesanan">Scan QR</span>
                </button>

                {{-- Form Input Kode (Ketik Manual & Alat Barcode/QR Scanner USB/Bluetooth) --}}
                <form id="form-validasi-pesanan" method="POST" action="{{ route('mitra.aksi') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">
                    @csrf
                    <input type="hidden" name="aksi" value="validasi-tiket">
                    <label for="kode-pesanan" class="sr-only">Kode tiket</label>
                    <input id="kode-pesanan" name="kode" type="text" required maxlength="20" autocomplete="off" inputmode="text"
                           placeholder="Contoh: BKS-8841"
                           value="{{ old('aksi') === 'validasi-tiket' ? old('kode') : '' }}" class="{{ $inputTiket }} sm:w-52">
                    <button type="submit" id="btn-submit-pesanan"
                            class="min-h-12 shrink-0 rounded-2xl bg-orange-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                        Validasi
                    </button>
                </form>
            </div>
        </div>

        {{-- Area Preview Kamera di Tengah dengan Lebar Lebih Proporsional --}}
        <div id="scanner-wrapper-pesanan" class="mx-auto mt-5 hidden w-full max-w-xl overflow-hidden rounded-2xl border border-orange-200 bg-stone-900 p-2 shadow-sm">
            <div id="qr-reader-pesanan" class="w-full overflow-hidden rounded-xl"></div>
        </div>

        {{-- Pesan Error jika kamera tidak tersedia / ditolak --}}
        <p id="scanner-error-pesanan" class="mx-auto mt-3 hidden max-w-xl rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-medium text-red-700"></p>
    </section>

    {{-- ====== TAB STATUS ====== --}}
    <div class="mt-6 flex flex-wrap gap-2" role="tablist">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('mitra.pesanan.index', ['tab' => $key]) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="inline-flex min-h-10 items-center gap-2 rounded-2xl border px-4 py-2 text-sm font-medium shadow-sm transition
                      {{ $tab === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">
                {{ $label }}
                <span class="rounded-full px-2 text-xs font-bold {{ $tab === $key ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $hitung[$key] }}</span>
            </a>
        @endforeach
    </div>

    {{-- ====== TABEL PESANAN ====== --}}
    <div class="mt-4 overflow-x-auto rounded-3xl border border-stone-200 bg-white shadow-sm">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-5 py-3 font-medium">Tiket</th>
                    <th class="px-5 py-3 font-medium">Pembeli</th>
                    <th class="px-5 py-3 font-medium">Item Paket</th>
                    <th class="px-5 py-3 font-medium">Total</th>
                    <th class="px-5 py-3 font-medium">Pembayaran</th>
                    <th class="px-5 py-3 font-medium">Batas Ambil</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $o)
                    <tr class="border-t border-stone-100 align-middle">
                        <td class="px-5 py-3.5">
                            <span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-stone-800">{{ $o->kode }}</span>
                            <p class="mt-1 text-xs text-stone-500">{{ $o->dibuat->diffForHumans() }}</p>
                        </td>
                        <td class="px-5 py-3.5 font-bold text-stone-900">{{ $o->pembeli }}</td>
                        <td class="px-5 py-3.5 text-stone-700">{{ $o->item }}</td>
                        <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp($o->total) }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-col items-start gap-1">
                                <x-badge :tone="$toneBayar[$o->bayar]">{{ ucfirst($o->bayar) }}</x-badge>
                                <span class="text-xs text-stone-500">{{ $o->metode }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-stone-600">{{ $o->batas_ambil->format('H:i') }}</td>
                        <td class="px-5 py-3.5"><x-badge :tone="$toneAmbil[$o->status_ambil]">{{ $labelAmbil[$o->status_ambil] }}</x-badge></td>
                        <td class="px-5 py-3.5">
                            <div class="flex justify-end">
                                @if ($o->status_ambil === 'menunggu' && $o->bayar === 'settlement')
                                    <x-mitra-btn aksi="validasi-tiket" :fields="['kode' => $o->kode]" tone="emerald">Validasi</x-mitra-btn>
                                @elseif ($o->status_ambil === 'menunggu')
                                    <span class="text-xs text-amber-600">Menunggu pembayaran</span>
                                @else
                                    <span class="text-xs text-stone-400">—</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-14 text-center">
                            <p class="font-medium text-stone-800">Belum ada pesanan pada tab ini</p>
                            <p class="mt-1 text-xs text-stone-500">Daftar pesanan akan muncul di sini sesuai status pengambilan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <style>
        #qr-reader-pesanan video {
            width: 100% !important;
            max-height: 290px;
            object-fit: cover;
            border-radius: 0.75rem;
        }
    </style>

    {{-- ====== SCRIPT QR CODE SCANNER (KAMERA & ALAT SCANNER EKSTERNAL) ====== --}}
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnToggle   = document.getElementById('btn-toggle-scanner-pesanan');
            const labelToggle = document.getElementById('label-toggle-scanner-pesanan');
            const wrapper     = document.getElementById('scanner-wrapper-pesanan');
            const errorBox    = document.getElementById('scanner-error-pesanan');
            const inputKode   = document.getElementById('kode-pesanan');
            const formTiket   = document.getElementById('form-validasi-pesanan');
            const btnSubmit   = document.getElementById('btn-submit-pesanan');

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
                btnSubmit.textContent = 'Memvalidasi...';

                hentikanKamera().finally(() => {
                    formTiket.submit();
                });
            }

            async function mulaiKamera() {
                errorBox.classList.add('hidden');
                wrapper.classList.remove('hidden');
                labelToggle.textContent = 'Tutup Kamera';

                if (typeof Html5Qrcode === 'undefined') {
                    wrapper.classList.add('hidden');
                    labelToggle.textContent = 'Scan QR';
                    tampilkanError('Library pemindai gagal dimuat. Periksa koneksi internet atau ketik kode secara manual.');
                    return;
                }

                try {
                    html5QrCode = new Html5Qrcode('qr-reader-pesanan');
                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 240, height: 240 } },
                        (decodedText) => prosesHasilScan(decodedText),
                        () => {}
                    );
                    isScanning = true;
                } catch (err) {
                    wrapper.classList.add('hidden');
                    labelToggle.textContent = 'Scan QR';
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
                labelToggle.textContent = 'Scan QR';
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