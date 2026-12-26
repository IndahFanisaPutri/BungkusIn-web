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

        $kpiRaw = collect($kpi ?? []);
        $kpiMap = $kpiRaw->keyBy(fn ($item) => $item->key ?? '');

        $kpiTerjual = $kpiMap->get('terjual') ?? $kpiMap->get('porsi_terjual') ?? $kpiRaw->get(0);
        $kpiMenunggu = $kpiMap->get('menunggu') ?? $kpiRaw->get(1);
        $kpiPendapatan = $kpiMap->get('pendapatan') ?? $kpiMap->get('pendapatan_bersih') ?? $kpiRaw->get(2);
        $kpiStok = $kpiMap->get('stok') ?? $kpiMap->get('sisa_stok') ?? $kpiMap->get('stok_aktif') ?? $kpiRaw->get(3);

        $kpiCards = [
            [
                'key' => 'terjual',
                'label' => 'Porsi Terjual Hari Ini',
                'nilai' => $kpiTerjual->nilai ?? 0,
                'satuan' => $kpiTerjual->satuan ?? 'porsi',
                'catatan' => $kpiTerjual->catatan ?? '0 pesanan dibayar hari ini',
                'is_stok' => false,
            ],
            [
                'key' => 'menunggu',
                'label' => 'Menunggu Diambil',
                'nilai' => $kpiMenunggu->nilai ?? 0,
                'satuan' => $kpiMenunggu->satuan ?? 'pesanan',
                'catatan' => $kpiMenunggu->catatan ?? 'Siap diserahkan ke pembeli',
                'is_stok' => false,
            ],
            [
                'key' => 'pendapatan',
                'label' => 'Pendapatan Bersih Hari Ini',
                'nilai' => $kpiPendapatan->nilai ?? 'Rp 0',
                'satuan' => '',
                'catatan' => $kpiPendapatan->catatan ?? 'Setelah komisi platform 10%',
                'is_stok' => false,
            ],
            [
                'key' => 'stok',
                'label' => 'Sisa Stok Aktif',
                'nilai' => $kpiStok->nilai ?? 0,
                'satuan' => $kpiStok->satuan ?? 'porsi',
                'catatan' => $kpiStok->catatan ?? 'Stok tersinkron dengan katalog',
                'is_stok' => true,
            ],
        ];
    @endphp

    <style>
        .dash-wrap {
            display: flex;
            flex-direction: column;
            gap: 20px;
            font-family: inherit;
        }
        .dash-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-radius: 20px;
            padding: 18px 22px;
            border: 1px solid #a7f3d0;
            background: #e9f9f1;
        }
        .dash-banner.is-closed {
            border-color: #e7e5e4;
            background: #f5f5f4;
        }
        .dash-badge-aktif {
            display: inline-flex;
            align-items: center;
            border-radius: 6px;
            background: #059669;
            color: #ffffff;
            padding: 2px 7px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
        }
        .dash-badge-nonaktif {
            display: inline-flex;
            align-items: center;
            border-radius: 6px;
            background: #78716c;
            color: #ffffff;
            padding: 2px 7px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
        }
        .dash-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }
        @media (max-width: 1200px) {
            .dash-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 620px) {
            .dash-kpi-grid {
                grid-template-columns: 1fr;
            }
        }
        .dash-kpi-card {
            border-radius: 20px;
            border: 1px solid #ebe7e0;
            background: #ffffff;
            padding: 20px 22px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.03);
            min-width: 0;
        }
        .dash-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
            gap: 20px;
            align-items: stretch;
        }
        @media (max-width: 1024px) {
            .dash-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
        .dash-validasi-card {
            border-radius: 22px;
            border: 1px solid #fed7aa;
            background: #fffdfb;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.03);
        }
        .dash-menunggu-card {
            border-radius: 22px;
            border: 1px solid #ebe7e0;
            background: #ffffff;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
        }
        .dash-empty-box {
            margin-top: 20px;
            flex: 1;
            min-height: 230px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-radius: 18px;
            border: 1px solid #f0ece6;
            background: #faf9f7;
            padding: 32px 20px;
        }
    </style>

    <div class="dash-wrap">
        {{-- Banner Status Toko + Toggle Switch --}}
        <div class="dash-banner {{ $buka ? '' : 'is-closed' }}">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-[18px] font-extrabold tracking-tight text-stone-900">
                        {{ $buka ? 'Toko Sedang BUKA' : 'Toko Sedang TUTUP' }}
                    </h2>
                    <span class="{{ $buka ? 'dash-badge-aktif' : 'dash-badge-nonaktif' }}">
                        {{ $buka ? 'AKTIF' : 'NONAKTIF' }}
                    </span>
                </div>
                <p class="mt-1 text-[13.5px] text-stone-600">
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
                        style="background: {{ $buka ? '#059669' : '#d6d3d1' }};"
                        class="relative inline-flex h-8 w-14 shrink-0 cursor-pointer items-center rounded-full p-1 transition {{ $buka ? 'justify-end' : 'justify-start' }}">
                    <span class="h-6 w-6 rounded-full bg-white shadow-xs transition"></span>
                </button>
            </form>
        </div>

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
        <div class="dash-kpi-grid">
            @foreach ($kpiCards as $k)
                <div data-kpi-key="{{ $k['key'] }}" class="dash-kpi-card">
                    <p class="text-[12.5px] font-bold text-stone-800">{{ $k['label'] }}</p>

                    <div class="mt-3.5 flex items-baseline gap-1.5">
                        <span data-kpi-nilai class="text-[30px] font-extrabold tracking-tight text-stone-900 tabular-nums leading-none">
                            {{ $k['nilai'] }}
                        </span>
                        @if (!empty($k['satuan']))
                            <span data-kpi-satuan class="text-[12.5px] font-medium text-stone-500">{{ $k['satuan'] }}</span>
                        @endif
                    </div>

                    <p data-kpi-catatan class="mt-3 text-[12px] {{ $k['is_stok'] ? 'font-semibold text-[#059669]' : 'text-stone-500' }}">
                        {{ $k['catatan'] }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Bagian Bawah: Validasi Tiket Pick-Up (Kiri) & Menunggu Diambil (Kanan) --}}
        <div class="dash-bottom-grid">
            <div class="dash-validasi-card">
                <h2 class="text-[18px] font-extrabold text-stone-900">Validasi Tiket Pick-Up</h2>
                <p class="mt-1 text-[12.5px] leading-relaxed text-stone-500">
                    Scan QR Code pembeli atau masukkan kode tiket sebelum menyerahkan makanan.
                </p>

                <button type="button"
                        id="btn-scan-qr-kamera"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl border border-[#fdba74] bg-white px-4 py-3 text-[13.5px] font-bold text-[#ea580c] transition hover:bg-orange-50">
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
                               class="mt-2 w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#ea580c] focus:outline-none">
                        @error('kode')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-[#ea580c] px-4 py-3 text-[13.5px] font-bold text-white shadow-2xs transition hover:bg-[#c2410c]">
                        Validasi Tiket
                    </button>

                    <p class="pt-1 text-center text-[11px] text-stone-500">
                        Mendukung kamera HP/laptop, alat scanner kasir, atau ketik manual (<span class="font-mono font-semibold text-stone-700">BKS-0000</span>).
                    </p>
                </form>
            </div>

            <div class="dash-menunggu-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-extrabold text-stone-900">Menunggu Diambil</h2>
                        <p class="mt-0.5 text-[12.5px] text-stone-500">Pesanan terbaru yang belum diserahkan.</p>
                    </div>
                    <a href="{{ $pesananRoute }}"
                       class="shrink-0 text-[12.5px] font-bold text-[#ea580c] hover:text-[#c2410c] hover:underline">
                        Semua pesanan →
                    </a>
                </div>

                <div id="daftar-menunggu-container" class="dash-empty-box">
                    @if (!empty($menunggu) && count($menunggu) > 0)
                        <div class="w-full divide-y divide-stone-100 text-left">
                            @foreach ($menunggu as $row)
                                @php
                                    $batasFormat = $row->batas_ambil instanceof \Carbon\Carbon
                                        ? $row->batas_ambil->format('H:i')
                                        : (string) $row->batas_ambil;
                                @endphp
                                <div class="flex items-center justify-between gap-4 py-4 first:pt-1 last:pb-1">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md border border-dashed border-stone-300 bg-white px-2 py-0.5 font-mono text-xs font-bold text-stone-800">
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
                                            class="btn-validasi-cepat shrink-0 rounded-lg bg-[#059669] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#047857]">
                                        Validasi
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[14px] font-bold text-stone-700">Tidak ada pesanan yang menunggu diambil</p>
                        <p class="mt-1 text-[12.5px] text-stone-500">Pesanan baru yang sudah dibayar akan muncul otomatis di sini.</p>
                    @endif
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
                listContainer.className = 'dash-empty-box';
                listContainer.innerHTML = `
                    <p class="text-[14px] font-bold text-stone-700">Tidak ada pesanan yang menunggu diambil</p>
                    <p class="mt-1 text-[12.5px] text-stone-500">Pesanan baru yang sudah dibayar akan muncul otomatis di sini.</p>
                `;
                return;
            }

            listContainer.className = 'mt-5 divide-y divide-stone-100';
            listContainer.innerHTML = items.map((row) => `
                <div class="flex items-center justify-between gap-4 py-4 first:pt-1 last:pb-1">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md border border-dashed border-stone-300 bg-white px-2 py-0.5 font-mono text-xs font-bold text-stone-800">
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
                            class="btn-validasi-cepat shrink-0 rounded-lg bg-[#059669] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#047857]">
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
                    body: JSON.stringify({ aksi: 'validasi-tiket', kode: cleanKode }),
                });
                const data = await res.json();
                tampilkanAlert(data.tipe || (res.ok ? 'success' : 'error'), data.message || 'Proses selesai.');
                if (data.sync) terapkanSync(data.sync);
                if (res.ok && kodeInput) kodeInput.value = '';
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
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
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
