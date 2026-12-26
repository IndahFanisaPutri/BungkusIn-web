@extends('layouts.mitra')
@section('title', 'Dashboard Toko')

@push('head')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v={{ file_exists(public_path('favicon.svg')) ? filemtime(public_path('favicon.svg')) : time() }}">
@endpush

@section('content')
    @php
        $buka = (bool) ($tokoBuka ?? false);
        $toggleRoute = \Illuminate\Support\Facades\Route::has('mitra.toko.status')
            ? route('mitra.toko.status')
            : route('mitra.toko.toggle');
        $pesananRoute = \Illuminate\Support\Facades\Route::has('mitra.pesanan.index')
            ? route('mitra.pesanan.index')
            : '#';
    @endphp

    <style>
        /* Pengunci paritas Vercel vs lokal untuk struktur Blade dashboard */
        #form-toggle-toko button[type="submit"] {
            background-color: {{ $buka ? '#009a5a' : '#d6d3d1' }} !important;
        }
        #btn-scan-qr-kamera {
            border-color: #fdba74 !important;
            background-color: #ffffff !important;
            color: #ea580c !important;
        }
        #btn-scan-qr-kamera:hover {
            background-color: #fff7ed !important;
        }
        #kode_tiket_input {
            border-color: #e7e5e4 !important;
            background-color: #ffffff !important;
            color: #1c1917 !important;
        }
        #kode_tiket_input:focus {
            border-color: #ea580c !important;
        }
        #form-validasi-tiket button[type="submit"] {
            background-color: #ea580c !important;
            color: #ffffff !important;
        }
        #form-validasi-tiket button[type="submit"]:hover {
            background-color: #c2410c !important;
        }
        .btn-validasi-cepat {
            background-color: #009a5a !important;
            color: #ffffff !important;
        }
        .btn-validasi-cepat:hover {
            background-color: #00824c !important;
        }
    </style>

    <div class="space-y-6">
        {{-- Banner Status Toko + Toggle Switch --}}
        <div class="flex flex-col justify-between gap-4 rounded-2xl border px-5 py-4 sm:flex-row sm:items-center {{ $buka ? 'border-emerald-200 bg-emerald-50/70' : 'border-stone-200 bg-stone-100/80' }}">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-lg font-extrabold tracking-tight text-stone-900">
                        {{ $buka ? 'Toko Sedang BUKA' : 'Toko Sedang TUTUP' }}
                    </h2>
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wide {{ $buka ? 'bg-emerald-600 text-white' : 'bg-stone-500 text-white' }}">
                        {{ $buka ? 'AKTIF' : 'NONAKTIF' }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $buka
                        ? 'Produk surplus tampil di katalog dan dapat dipesan pembeli.'
                        : 'Produk surplus disembunyikan sementara dari katalog hingga toko dibuka kembali.' }}
                </p>
            </div>

            <form id="form-toggle-toko" action="{{ $toggleRoute }}" method="POST" class="shrink-0">
                @csrf
                <input type="hidden" name="status" value="{{ $buka ? 'tutup' : 'buka' }}">
                <button type="submit"
                        aria-label="{{ $buka ? 'Tutup Toko' : 'Buka Toko' }}"
                        class="relative inline-flex h-8 w-14 shrink-0 cursor-pointer items-center rounded-full p-1 transition {{ $buka ? 'bg-emerald-600 justify-end' : 'bg-stone-300 justify-start' }}">
                    <span class="h-6 w-6 rounded-full bg-white shadow-xs transition"></span>
                </button>
            </form>
        </div>

        {{-- Alert --}}
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        <div id="mitra-ajax-alert" class="hidden rounded-xl px-4 py-3 text-sm font-medium"></div>

        {{-- 4 Kartu KPI --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kpi as $k)
                @php
                    $isStok = ($k->key ?? '') === 'stok';
                @endphp
                <div data-kpi-key="{{ $k->key }}" class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                    <p class="text-xs font-bold text-stone-700">
                        {{ $k->label }}
                    </p>

                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span data-kpi-nilai class="text-3xl font-extrabold tracking-tight text-stone-900 tabular-nums">
                            {{ $k->nilai }}
                        </span>
                        @if (!empty($k->satuan))
                            <span data-kpi-satuan class="text-xs font-medium text-stone-500">{{ $k->satuan }}</span>
                        @endif
                    </div>

                    <p data-kpi-catatan class="mt-2.5 text-xs {{ $isStok ? 'font-semibold text-emerald-600' : 'text-stone-500' }}">
                        {{ $k->catatan }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Bagian Bawah: Validasi Tiket Pick-Up (Kiri) & Menunggu Diambil (Kanan) --}}
        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: Validasi Tiket Pick-Up --}}
            <div class="rounded-2xl border border-orange-200/90 bg-[#FFFDF9] p-6 shadow-2xs lg:col-span-5">
                <h2 class="text-lg font-extrabold text-stone-900">Validasi Tiket Pick-Up</h2>
                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                    Scan QR Code pembeli atau masukkan kode tiket sebelum menyerahkan makanan.
                </p>

                <button type="button"
                        id="btn-scan-qr-kamera"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl border border-orange-300 bg-white px-4 py-3 text-sm font-bold text-orange-600 transition hover:bg-orange-50">
                    <span aria-hidden="true">⛶</span>
                    <span>Scan QR via Kamera</span>
                </button>

                <div id="qr-reader-box" class="mt-3 hidden overflow-hidden rounded-xl border border-orange-200 bg-stone-900 p-3 text-white">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold">Arahkan kamera ke QR tiket pembeli</span>
                        <button type="button" id="btn-tutup-qr" class="rounded-md bg-white/15 px-2 py-0.5 text-[11px] font-bold hover:bg-white/25">
                            Tutup
                        </button>
                    </div>
                    <video id="qr-video-preview" class="mt-2 max-h-56 w-full rounded-lg bg-black object-cover" autoplay playsinline muted></video>
                </div>

                <form id="form-validasi-tiket" action="{{ route('mitra.aksi') }}" method="POST" class="mt-5 space-y-3">
                    @csrf
                    <input type="hidden" name="aksi" value="validasi-tiket">

                    <div>
                        <label for="kode_tiket_input" class="block text-[11px] font-extrabold uppercase tracking-wider text-stone-500">
                            ATAU KETIK KODE / ALAT SCAN
                        </label>
                        <input type="text"
                               id="kode_tiket_input"
                               name="kode"
                               value="{{ old('kode') }}"
                               placeholder="Contoh: BKS-8841"
                               required
                               class="mt-2 w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-orange-500 focus:outline-none">
                        @error('kode')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-orange-600 px-4 py-3 text-sm font-bold text-white shadow-2xs transition hover:bg-orange-700">
                        Validasi Tiket
                    </button>

                    <p class="pt-1 text-center text-[11px] text-stone-500">
                        Mendukung kamera HP/laptop, alat scanner kasir, atau ketik manual (<span class="font-mono font-semibold text-stone-700">BKS-0000</span>).
                    </p>
                </form>
            </div>

            {{-- Panel Kanan: Menunggu Diambil --}}
            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs lg:col-span-7">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-stone-900">Menunggu Diambil</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Pesanan terbaru yang belum diserahkan.</p>
                    </div>
                    <a href="{{ $pesananRoute }}"
                       class="shrink-0 text-xs font-bold text-orange-600 hover:text-orange-700 hover:underline">
                        Semua pesanan →
                    </a>
                </div>

                <div id="daftar-menunggu-container" class="mt-5 divide-y divide-stone-100">
                    @forelse ($menunggu as $row)
                        @php
                            $batasFormat = $row->batas_ambil instanceof \Carbon\Carbon
                                ? $row->batas_ambil->format('H:i')
                                : (string) $row->batas_ambil;
                        @endphp
                        <div class="flex items-center justify-between gap-4 py-4 first:pt-1 last:pb-1">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md border border-dashed border-stone-300 bg-stone-50 px-2 py-0.5 font-mono text-xs font-bold text-stone-800">
                                        {{ $row->kode }}
                                    </span>
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                        Dibayar
                                    </span>
                                </div>
                                <p class="text-sm font-extrabold text-stone-900">{{ $row->pembeli }}</p>
                                <p class="text-xs text-stone-600">{{ $row->item }}</p>
                                <p class="text-[11px] text-stone-400">
                                    Batas ambil {{ $batasFormat }} · {{ $row->metode }}
                                </p>
                            </div>

                            <button type="button"
                                    data-validasi-kode="{{ $row->kode }}"
                                    class="btn-validasi-cepat shrink-0 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                                Validasi
                            </button>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-stone-200 bg-stone-50 px-5 py-10 text-center">
                            <p class="text-sm font-bold text-stone-700">Tidak ada pesanan yang menunggu diambil</p>
                            <p class="mt-1 text-xs text-stone-500">Pesanan baru yang sudah dibayar akan muncul otomatis di sini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (() => {
        const syncUrl = @json(route('mitra.dashboard.sync'));
        const aksiUrl = @json(route('mitra.aksi'));
        const csrfToken = @json(csrf_token());
        const initialSync = @json($syncAwal ?? []);

        const listContainer = document.getElementById('daftar-menunggu-container');
        const formValidasi = document.getElementById('form-validasi-tiket');
        const kodeInput = document.getElementById('kode_tiket_input');
        const alertBox = document.getElementById('mitra-ajax-alert');
        const scanBtn = document.getElementById('btn-scan-qr-kamera');
        const qrBox = document.getElementById('qr-reader-box');
        const qrVideo = document.getElementById('qr-video-preview');
        const tutupQrBtn = document.getElementById('btn-tutup-qr');

        let qrStream = null;
        let qrRafId = null;

        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const tampilkanAlert = (tipe, pesan) => {
            if (!alertBox) return;
            alertBox.className = 'rounded-xl px-4 py-3 text-sm font-medium ' + (
                tipe === 'success'
                    ? 'border border-emerald-200 bg-emerald-50 text-emerald-800'
                    : 'border border-red-200 bg-red-50 text-red-800'
            );
            alertBox.textContent = pesan;
            alertBox.classList.remove('hidden');
        };

        const renderMenunggu = (items) => {
            if (!listContainer) return;
            if (!Array.isArray(items) || items.length === 0) {
                listContainer.className = 'mt-5';
                listContainer.innerHTML = `
                    <div class="rounded-xl border border-dashed border-stone-200 bg-stone-50 px-5 py-10 text-center">
                        <p class="text-sm font-bold text-stone-700">Tidak ada pesanan yang menunggu diambil</p>
                        <p class="mt-1 text-xs text-stone-500">Pesanan baru yang sudah dibayar akan muncul otomatis di sini.</p>
                    </div>
                `;
                return;
            }

            listContainer.className = 'mt-5 divide-y divide-stone-100';
            listContainer.innerHTML = items.map((row) => `
                <div class="flex items-center justify-between gap-4 py-4 first:pt-1 last:pb-1">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md border border-dashed border-stone-300 bg-stone-50 px-2 py-0.5 font-mono text-xs font-bold text-stone-800">
                                ${escapeHtml(row.kode)}
                            </span>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                Dibayar
                            </span>
                        </div>
                        <p class="text-sm font-extrabold text-stone-900">${escapeHtml(row.pembeli)}</p>
                        <p class="text-xs text-stone-600">${escapeHtml(row.item)}</p>
                        <p class="text-[11px] text-stone-400">
                            Batas ambil ${escapeHtml(row.batas_ambil)} · ${escapeHtml(row.metode)}
                        </p>
                    </div>
                    <button type="button"
                            data-validasi-kode="${escapeHtml(row.kode)}"
                            class="btn-validasi-cepat shrink-0 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                        Validasi
                    </button>
                </div>
            `).join('');
        };

        const terapkanSync = (payload) => {
            if (!payload || typeof payload !== 'object') return;

            if (Array.isArray(payload.kpi)) {
                payload.kpi.forEach((k) => {
                    const card = document.querySelector(`[data-kpi-key="${CSS.escape(k.key)}"]`);
                    if (!card) return;
                    const nilaiEl = card.querySelector('[data-kpi-nilai]');
                    const satuanEl = card.querySelector('[data-kpi-satuan]');
                    const catatanEl = card.querySelector('[data-kpi-catatan]');
                    if (nilaiEl && k.nilai !== undefined) nilaiEl.textContent = k.nilai;
                    if (satuanEl && k.satuan !== undefined) satuanEl.textContent = k.satuan;
                    if (catatanEl && k.catatan !== undefined) catatanEl.textContent = k.catatan;
                });
            }

            renderMenunggu(payload.menunggu ?? []);
        };

        const kirimValidasiAjax = async (kode) => {
            const cleanKode = String(kode ?? '').trim();
            if (!cleanKode) return;

            try {
                const res = await fetch(aksiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        aksi: 'validasi-tiket',
                        kode: cleanKode,
                    }),
                });
                const data = await res.json();
                tampilkanAlert(data.tipe || (res.ok ? 'success' : 'error'), data.message || 'Proses selesai.');
                if (data.sync) {
                    terapkanSync(data.sync);
                }
                if (res.ok && kodeInput) {
                    kodeInput.value = '';
                }
            } catch (_) {
                if (formValidasi && kodeInput) {
                    kodeInput.value = cleanKode;
                    formValidasi.submit();
                }
            }
        };

        const muatSync = async () => {
            try {
                const res = await fetch(syncUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!res.ok) return;
                const data = await res.json();
                terapkanSync(data);
            } catch (_) {}
        };

        const hentikanKamera = () => {
            if (qrRafId) cancelAnimationFrame(qrRafId);
            qrRafId = null;
            if (qrStream) {
                qrStream.getTracks().forEach((t) => t.stop());
                qrStream = null;
            }
            if (qrVideo) qrVideo.srcObject = null;
            qrBox?.classList.add('hidden');
        };

        const mulaiKamera = async () => {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                tampilkanAlert('error', 'Kamera tidak didukung di browser ini. Ketik kode tiket secara manual.');
                return;
            }
            try {
                hentikanKamera();
                qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                if (qrVideo) qrVideo.srcObject = qrStream;
                qrBox?.classList.remove('hidden');

                if ('BarcodeDetector' in window) {
                    const detector = new BarcodeDetector({ formats: ['qr_code'] });
                    const scanLoop = async () => {
                        if (!qrVideo || qrVideo.readyState < 2) {
                            qrRafId = requestAnimationFrame(scanLoop);
                            return;
                        }
                        try {
                            const codes = await detector.detect(qrVideo);
                            if (codes.length > 0 && codes[0].rawValue) {
                                const hasil = String(codes[0].rawValue).trim();
                                hentikanKamera();
                                if (kodeInput) kodeInput.value = hasil;
                                await kirimValidasiAjax(hasil);
                                return;
                            }
                        } catch (_) {}
                        qrRafId = requestAnimationFrame(scanLoop);
                    };
                    qrRafId = requestAnimationFrame(scanLoop);
                }
            } catch (_) {
                tampilkanAlert('error', 'Izin kamera ditolak atau kamera tidak tersedia.');
            }
        };

        scanBtn?.addEventListener('click', mulaiKamera);
        tutupQrBtn?.addEventListener('click', hentikanKamera);

        formValidasi?.addEventListener('submit', (e) => {
            if (!kodeInput) return;
            e.preventDefault();
            kirimValidasiAjax(kodeInput.value);
        });

        listContainer?.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-validasi-cepat');
            if (!btn) return;
            kirimValidasiAjax(btn.dataset.validasiKode || '');
        });

        if (initialSync && Object.keys(initialSync).length > 0) {
            terapkanSync(initialSync);
        }

        setInterval(muatSync, 15000);
    })();
</script>
@endpush
