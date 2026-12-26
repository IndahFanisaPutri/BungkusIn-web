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
            border-radius: 18px;
            padding: 18px 22px;
            border: 1px solid #9ae6c3;
            background: #e9f9f1;
        }
        .dash-banner.is-closed {
            border-color: #e7e5e4;
            background: #f5f5f4;
        }
        .dash-banner-title {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #1c1917;
        }
        .dash-banner-sub {
            margin: 4px 0 0;
            font-size: 13px;
            color: #57534e;
        }
        .dash-badge-aktif {
            display: inline-flex;
            align-items: center;
            border-radius: 5px;
            background: #009a5a;
            color: #ffffff;
            padding: 2px 7px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .dash-badge-nonaktif {
            display: inline-flex;
            align-items: center;
            border-radius: 5px;
            background: #78716c;
            color: #ffffff;
            padding: 2px 7px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .dash-toggle-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            width: 56px;
            height: 30px;
            padding: 3px;
            border: 0;
            border-radius: 9999px;
            cursor: pointer;
            transition: background-color 0.2s ease;
            flex-shrink: 0;
        }
        .dash-toggle-btn.is-on {
            background: #009a5a !important;
            justify-content: flex-end;
        }
        .dash-toggle-btn.is-off {
            background: #d6d3d1 !important;
            justify-content: flex-start;
        }
        .dash-toggle-knob {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
            display: block;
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
            border-radius: 18px;
            border: 1px solid #ebe7e0;
            background: #ffffff;
            padding: 20px 22px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
            min-width: 0;
        }
        .dash-kpi-label {
            margin: 0;
            font-size: 12.5px;
            font-weight: 700;
            color: #292524;
        }
        .dash-kpi-row {
            margin-top: 14px;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }
        .dash-kpi-val {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: #1c1917;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .dash-kpi-unit {
            font-size: 12.5px;
            font-weight: 500;
            color: #78716c;
        }
        .dash-kpi-note {
            margin: 12px 0 0;
            font-size: 12px;
            color: #78716c;
        }
        .dash-kpi-note.is-stok {
            color: #009a5a !important;
            font-weight: 600;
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
            border-radius: 20px;
            border: 1px solid #fed7aa;
            background: #fffdfb;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        }
        .dash-menunggu-card {
            border-radius: 20px;
            border: 1px solid #ebe7e0;
            background: #ffffff;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
        }
        .dash-panel-title {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: #1c1917;
        }
        .dash-panel-sub {
            margin: 4px 0 0;
            font-size: 12.5px;
            color: #78716c;
            line-height: 1.45;
        }
        .dash-btn-scan {
            margin-top: 20px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 12px;
            border: 1px solid #fdba74 !important;
            background: #ffffff !important;
            color: #ea580c !important;
            padding: 12px 16px;
            font-size: 13.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
        }
        .dash-btn-scan:hover {
            background: #fff7ed !important;
        }
        .dash-input-label {
            display: block;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #78716c;
        }
        .dash-code-input {
            margin-top: 8px;
            width: 100%;
            box-sizing: border-box;
            border-radius: 12px;
            border: 1px solid #e7e5e4 !important;
            background: #ffffff !important;
            color: #1c1917 !important;
            padding: 11px 14px;
            font-size: 13.5px;
            font-family: inherit;
            outline: none;
        }
        .dash-code-input::placeholder {
            color: #a8a29e;
        }
        .dash-code-input:focus {
            border-color: #ea580c !important;
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.14);
        }
        .dash-btn-validasi {
            width: 100%;
            border: 0 !important;
            border-radius: 12px;
            background: #ea580c !important;
            color: #ffffff !important;
            padding: 12px 16px;
            font-size: 13.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
        }
        .dash-btn-validasi:hover {
            background: #c2410c !important;
        }
        .dash-link-semua {
            font-size: 12.5px;
            font-weight: 700;
            color: #ea580c !important;
            text-decoration: none;
            white-space: nowrap;
        }
        .dash-link-semua:hover {
            text-decoration: underline;
        }
        .dash-empty-box {
            margin-top: 20px;
            flex: 1;
            min-height: 235px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-radius: 16px;
            border: 1px solid #f0ece6;
            background: #faf9f7;
            padding: 32px 20px;
        }
        .dash-btn-validasi-row {
            border: 0 !important;
            border-radius: 8px;
            background: #009a5a !important;
            color: #ffffff !important;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
        }
        .dash-btn-validasi-row:hover {
            background: #00824c !important;
        }
    </style>

    <div class="dash-wrap">
        {{-- Banner Status Toko + Toggle Switch --}}
        <div class="dash-banner {{ $buka ? '' : 'is-closed' }}">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="dash-banner-title">
                        {{ $buka ? 'Toko Sedang BUKA' : 'Toko Sedang TUTUP' }}
                    </h2>
                    <span class="{{ $buka ? 'dash-badge-aktif' : 'dash-badge-nonaktif' }}">
                        {{ $buka ? 'AKTIF' : 'NONAKTIF' }}
                    </span>
                </div>
                <p class="dash-banner-sub">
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
                        class="dash-toggle-btn {{ $buka ? 'is-on' : 'is-off' }}">
                    <span class="dash-toggle-knob"></span>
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
                    <p class="dash-kpi-label">{{ $k['label'] }}</p>

                    <div class="dash-kpi-row">
                        <span data-kpi-nilai class="dash-kpi-val">{{ $k['nilai'] }}</span>
                        @if (!empty($k['satuan']))
                            <span data-kpi-satuan class="dash-kpi-unit">{{ $k['satuan'] }}</span>
                        @endif
                    </div>

                    <p data-kpi-catatan class="dash-kpi-note {{ $k['is_stok'] ? 'is-stok' : '' }}">
                        {{ $k['catatan'] }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Bagian Bawah: Validasi Tiket Pick-Up (Kiri) & Menunggu Diambil (Kanan) --}}
        <div class="dash-bottom-grid">
            <div class="dash-validasi-card">
                <h2 class="dash-panel-title">Validasi Tiket Pick-Up</h2>
                <p class="dash-panel-sub">
                    Scan QR Code pembeli atau masukkan kode tiket sebelum menyerahkan makanan.
                </p>

                <button type="button" id="btn-scan-qr-kamera" class="dash-btn-scan">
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
                        <label for="kode_tiket_input" class="dash-input-label">
                            ATAU KETIK KODE / ALAT SCAN
                        </label>
                        <input type="text"
                               id="kode_tiket_input"
                               name="kode"
                               value="{{ old('kode') }}"
                               placeholder="Contoh: BKS-8841"
                               required
                               class="dash-code-input">
                        @error('kode')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="dash-btn-validasi">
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
                        <h2 class="dash-panel-title">Menunggu Diambil</h2>
                        <p class="dash-panel-sub">Pesanan terbaru yang belum diserahkan.</p>
                    </div>
                    <a href="{{ $pesananRoute }}" class="dash-link-semua">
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
                                            class="btn-validasi-cepat dash-btn-validasi-row">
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
                            class="btn-validasi-cepat dash-btn-validasi-row">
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
