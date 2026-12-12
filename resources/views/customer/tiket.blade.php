@extends('layouts.app')
@section('title', 'Tiket Saya')

@section('content')
    @php
        $toneStatus  = [
            'pending'     => 'amber',
            'aktif'       => 'emerald',
            'lunas'       => 'emerald',
            'selesai'     => 'emerald',
            'kedaluwarsa' => 'red',
            'dibatalkan'  => 'red',
        ];
        $badgeStyleMap = [
            'pending'     => 'background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
            'aktif'       => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'lunas'       => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'selesai'     => 'background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;',
            'kedaluwarsa' => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
            'dibatalkan'  => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
        ];
        $labelStatus = [
            'pending'     => 'Menunggu Pembayaran',
            'aktif'       => 'Aktif',
            'lunas'       => 'Lunas',
            'selesai'     => 'Selesai',
            'kedaluwarsa' => 'Kedaluwarsa',
            'dibatalkan'  => 'Dibatalkan',
        ];

        $normalisasiStatusRiwayat = function ($nilai) {
            $s = strtolower(trim((string) $nilai));
            if (in_array($s, ['kedaluwarsa', 'kadaluarsa', 'expired'], true)) {
                return 'kedaluwarsa';
            }
            if (in_array($s, ['dibatalkan', 'batal', 'cancelled', 'canceled'], true)) {
                return 'dibatalkan';
            }
            if (in_array($s, ['selesai', 'completed', 'done'], true)) {
                return 'selesai';
            }
            return $s;
        };

        $aktifCollection = collect($aktif ?? []);
        $riwayatCollection = collect($riwayat ?? []);

        $countSemuaRiwayat = $riwayatCollection->count();
        $countSelesaiRiwayat = $riwayatCollection->filter(fn ($item) => $normalisasiStatusRiwayat(data_get($item, 'status', '')) === 'selesai')->count();
        $countKedaluwarsaRiwayat = $riwayatCollection->filter(fn ($item) => $normalisasiStatusRiwayat(data_get($item, 'status', '')) === 'kedaluwarsa')->count();
        $countDibatalkanRiwayat = $riwayatCollection->filter(fn ($item) => $normalisasiStatusRiwayat(data_get($item, 'status', '')) === 'dibatalkan')->count();
    @endphp

    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold text-stone-900 sm:text-3xl">Tiket Saya</h1>
        <p class="text-sm text-stone-500">Tunjukkan kode tiket ke kasir toko untuk mengambil pesanan Anda.</p>
    </div>

    @if (session('success'))
        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="mt-4 flex gap-2" role="tablist">
        @foreach (['aktif' => 'Tiket Aktif ('.$aktifCollection->count().')', 'riwayat' => 'Riwayat Pesanan ('.$riwayatCollection->count().')'] as $key => $label)
            <a href="{{ route('tiket.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
               class="inline-flex min-h-9 items-center rounded-full border px-4 py-1.5 text-xs font-medium shadow-sm transition sm:text-sm
                      {{ $tab === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- ====== TIKET AKTIF & MENUNGGU PEMBAYARAN (1 KARTU QR PER TOKO) ====== --}}
    @if ($tab === 'aktif')
        @forelse ($aktifCollection as $t)
            @php
                $kodeTiket = (string) data_get($t, 'kode', '');
                $qrRaw = data_get($t, 'qr_payload');
                $qrKode = is_string($qrRaw) && trim($qrRaw) !== ''
                    ? trim($qrRaw)
                    : (is_array($qrRaw) && ! empty($qrRaw) ? json_encode($qrRaw) : $kodeTiket);

                $statusTiket = strtolower(trim((string) data_get($t, 'status', 'aktif')));
                $tokoNama = (string) data_get($t, 'toko', 'Mitra Toko');
                $tokoAlamat = (string) data_get($t, 'alamat', '');
                $orderIdTiket = (string) data_get($t, 'order_id', '');
                $metodeTiket = (string) data_get($t, 'metode', 'Midtrans');
                $totalTiket = (int) data_get($t, 'total', 0);
                $itemsTiket = is_iterable(data_get($t, 'items', [])) ? data_get($t, 'items', []) : [];

                $batasRaw = data_get($t, 'batas_ambil');
                $batasCarbon = $batasRaw instanceof \Carbon\CarbonInterface
                    ? $batasRaw
                    : (is_numeric($batasRaw) ? \Carbon\Carbon::createFromTimestamp((int) $batasRaw) : null);
            @endphp

            <article class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                <div class="grid md:grid-cols-5">
                    {{-- Kiri: QR besar + kode unik per toko --}}
                    <div class="flex flex-col items-center justify-center gap-3 bg-[#FAF3E8] p-6 text-center md:col-span-2 md:border-r md:border-dashed md:border-stone-300">
                        <div class="flex h-48 w-48 items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-white p-2.5 shadow-xs sm:h-52 sm:w-52 [&_svg]:h-full [&_svg]:w-full [&_img]:h-full [&_img]:w-full [&_img]:object-contain">
                            <x-qr-simulasi :kode="$qrKode" />
                        </div>
                        <div>
                            <p class="text-[11px] font-medium uppercase tracking-widest text-stone-500">Kode Tiket</p>
                            <p class="font-mono text-2xl font-bold tracking-wider text-stone-900">{{ $kodeTiket }}</p>
                        </div>
                        <x-badge :tone="$toneStatus[$statusTiket] ?? 'stone'">
                            {{ $labelStatus[$statusTiket] ?? ($statusTiket !== '' ? ucfirst($statusTiket) : 'Aktif') }}
                        </x-badge>
                    </div>

                    {{-- Kanan: detail toko, item, countdown, total & aksi status --}}
                    <div class="flex flex-col justify-between space-y-4 p-5 md:col-span-3">
                        <div class="space-y-3">
                            <div class="border-b border-stone-100 pb-2.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="h-6 w-1.5 shrink-0 rounded-full bg-orange-600" aria-hidden="true"></span>
                                    <h2 class="text-2xl font-black tracking-tight text-stone-950 sm:text-3xl">{{ $tokoNama }}</h2>
                                </div>
                                @if ($tokoAlamat !== '')
                                    <p class="mt-1 pl-4 text-xs leading-snug text-stone-500">{{ $tokoAlamat }}</p>
                                @endif
                                <p class="mt-0.5 pl-4 text-[11px] text-stone-400">Order {{ $orderIdTiket }} · {{ $metodeTiket }}</p>
                            </div>

                            <ul class="space-y-2 text-xs text-stone-700 sm:text-sm">
                                @foreach ($itemsTiket as $it)
                                    @php
                                        $fotoItem = data_get($it, 'foto');
                                        $ikonItem = data_get($it, 'ikon', '🍽️') ?: '🍽️';
                                        $namaItem = (string) data_get($it, 'nama', 'Paket');
                                        $qtyItem = (int) data_get($it, 'qty', 1);
                                    @endphp
                                    <li class="flex items-center gap-2.5">
                                        @if (!empty($fotoItem))
                                            <img src="{{ $fotoItem }}"
                                                 alt="{{ $namaItem }}"
                                                 loading="lazy"
                                                 class="h-8 w-8 shrink-0 rounded-lg border border-stone-200 bg-stone-100 object-cover shadow-2xs"
                                                 onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.classList.add('inline-flex');">
                                            <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                        @else
                                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                        @endif
                                        <span class="font-medium text-stone-800">{{ $namaItem }}</span>
                                        <span class="text-xs text-stone-400">× {{ $qtyItem }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="rounded-xl border border-orange-200/80 bg-orange-50 px-3.5 py-3">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-orange-800">
                                    Ambil sebelum {{ $batasCarbon ? $batasCarbon->format('H:i') : '—' }} WIB (jam tutup toko) — sisa waktu
                                </p>
                                <div class="mt-1.5 font-mono text-xl font-extrabold tracking-wide text-orange-600 tabular-nums sm:text-2xl"
                                     data-countdown="{{ $batasCarbon ? ($batasCarbon->timestamp * 1000) : 0 }}">
                                    —
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-3">
                            <div>
                                <span class="text-xs font-bold text-stone-700 sm:text-sm">Total Pesanan Toko</span>
                                <span class="ml-2 text-xl font-extrabold tracking-tight text-orange-600 tabular-nums sm:text-2xl">{{ $rp($totalTiket) }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($statusTiket === 'pending' && $orderIdTiket !== '')
                                    <a href="{{ route('pembayaran.show', $orderIdTiket) }}"
                                       class="rounded-full bg-orange-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-orange-700">
                                        Lanjutkan Bayar
                                    </a>
                                @elseif (in_array($statusTiket, ['aktif', 'lunas'], true) && $kodeTiket !== '')
                                    <form action="{{ route('tiket.selesai', $kodeTiket) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-full border border-stone-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-emerald-400 hover:text-emerald-700">
                                            Tandai Selesai Diambil
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="mt-4 rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <p class="text-4xl" aria-hidden="true"></p>
                <p class="mt-3 text-base font-bold text-stone-900">Belum ada tiket aktif</p>
                <p class="text-sm text-stone-500">Bungkus makanan surplus dan tiket pick-up akan muncul di sini.</p>
                <div class="mt-5 flex justify-center gap-3">
                    <a href="{{ route('katalog.index') }}" class="rounded-full bg-orange-600 px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-orange-700">Cari Makanan</a>
                    @guest <a href="{{ route('login') }}" class="rounded-full border border-stone-200 bg-white px-6 py-2.5 text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300">Masuk</a> @endguest
                </div>
            </div>
        @endforelse

    {{-- ====== RIWAYAT ====== --}}
    @else
        @if ($riwayatCollection->isNotEmpty())
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-[#FAF8F5] px-4 py-3">
                <div id="filter-riwayat-pesanan-group" class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            data-filter-riwayat="semua"
                            onclick="filterRiwayatPesanan('semua')"
                            style="background-color: #ea580c; color: #ffffff; border: 1px solid #ea580c;"
                            class="btn-filter-riwayat cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-bold transition">
                        Semua ({{ $countSemuaRiwayat }})
                    </button>

                    <button type="button"
                            data-filter-riwayat="selesai"
                            onclick="filterRiwayatPesanan('selesai')"
                            style="background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;"
                            class="btn-filter-riwayat cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-bold transition hover:brightness-95">
                        Selesai ({{ $countSelesaiRiwayat }})
                    </button>

                    <button type="button"
                            data-filter-riwayat="kedaluwarsa"
                            onclick="filterRiwayatPesanan('kedaluwarsa')"
                            style="background-color: #ffffff; color: #991b1b; border: 1px solid #fecaca;"
                            class="btn-filter-riwayat cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-bold transition hover:brightness-95">
                        Kedaluwarsa ({{ $countKedaluwarsaRiwayat }})
                    </button>

                    <button type="button"
                            data-filter-riwayat="dibatalkan"
                            onclick="filterRiwayatPesanan('dibatalkan')"
                            style="background-color: #ffffff; color: #991b1b; border: 1px solid #fecaca;"
                            class="btn-filter-riwayat cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-bold transition hover:brightness-95">
                        Dibatalkan ({{ $countDibatalkanRiwayat }})
                    </button>
                </div>
            </div>
        @endif

        <div id="wadah-tabel-riwayat-pesanan" class="mt-4 overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-sm">
            <table id="tabel-riwayat-pesanan" class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Tiket</th>
                        <th class="px-5 py-3 font-medium">Toko</th>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 font-medium">Total</th>
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatCollection as $t)
                        @php
                            $statusNorm = $normalisasiStatusRiwayat(data_get($t, 'status', ''));
                            $styleStatus = $badgeStyleMap[$statusNorm] ?? 'background-color: #f5f5f4; color: #44403c; border: 1px solid #d6d3d1;';
                            $teksStatus = $labelStatus[$statusNorm] ?? (data_get($t, 'status') ? ucfirst((string) data_get($t, 'status')) : 'Status');
                            $dibuatRaw = data_get($t, 'dibuat');
                            $dibuatCarbon = $dibuatRaw instanceof \Carbon\CarbonInterface
                                ? $dibuatRaw
                                : (is_numeric($dibuatRaw) ? \Carbon\Carbon::createFromTimestamp((int) $dibuatRaw) : null);
                            $itemsRow = is_iterable(data_get($t, 'items', [])) ? data_get($t, 'items', []) : [];
                        @endphp
                        <tr data-status-riwayat="{{ $statusNorm }}" class="row-riwayat-pesanan border-t border-stone-100 align-middle">
                            <td class="px-5 py-3.5"><span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-stone-800">{{ data_get($t, 'kode', '-') }}</span></td>
                            <td class="px-5 py-3.5 font-bold text-stone-900">{{ data_get($t, 'toko', 'Mitra Toko') }}</td>
                            <td class="px-5 py-3.5 text-stone-700">
                                @foreach ($itemsRow as $it)
                                    <span class="block">{{ data_get($it, 'nama', 'Paket') }} × {{ data_get($it, 'qty', 1) }}</span>
                                @endforeach
                            </td>
                            <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp((int) data_get($t, 'total', 0)) }}</td>
                            <td class="px-5 py-3.5 text-stone-500">{{ $dibuatCarbon ? $dibuatCarbon->translatedFormat('d M Y, H:i') : '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span style="{{ $styleStatus }}" class="inline-flex items-center gap-1 rounded-full px-3 py-0.5 text-xs font-bold">
                                    @if ($statusNorm === 'selesai')
                                        <span>✓</span>
                                    @endif
                                    <span>{{ $teksStatus }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-stone-500">Belum ada riwayat pesanan. @guest <a href="{{ route('login') }}" class="font-medium text-orange-600">Masuk</a> untuk melihat riwayat Anda. @endguest</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div id="empty-filter-riwayat-pesanan" class="hidden px-6 py-12 text-center">
                <p id="empty-filter-riwayat-judul" class="text-sm font-bold text-stone-800">Tidak ada riwayat pesanan untuk filter ini</p>
                <p class="mt-1 text-xs text-stone-500">Pilih filter status lain untuk melihat riwayat pesanan.</p>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (() => {
        const els = Array.from(document.querySelectorAll('[data-countdown]'));
        if (!els.length) return;

        const renderCountdown = (el) => {
            const target = Number(el.dataset.countdown || 0);
            if (!target) {
                el.textContent = '—';
                return;
            }
            const diff = target - Date.now();

            if (diff <= 0) {
                el.innerHTML = `<span class="inline-flex items-center rounded-lg bg-red-100 px-2.5 py-1 text-sm font-extrabold text-red-700">00j : 00m : 00d — Toko Tutup</span>`;
                return;
            }

            const totalDetik = Math.floor(diff / 1000);
            const jam = Math.floor(totalDetik / 3600);
            const menit = Math.floor((totalDetik % 3600) / 60);
            const detik = totalDetik % 60;

            const jStr = String(jam).padStart(2, '0');
            const mStr = String(menit).padStart(2, '0');
            const dStr = String(detik).padStart(2, '0');

            el.innerHTML = `
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-baseline gap-1 rounded-lg bg-white px-2.5 py-1 shadow-2xs ring-1 ring-orange-200">
                        <span class="text-xl font-extrabold text-orange-600 sm:text-2xl">${jStr}</span>
                        <span class="text-[11px] font-bold uppercase text-orange-700">j</span>
                    </span>
                    <span class="font-bold text-orange-400">:</span>
                    <span class="inline-flex items-baseline gap-1 rounded-lg bg-white px-2.5 py-1 shadow-2xs ring-1 ring-orange-200">
                        <span class="text-xl font-extrabold text-orange-600 sm:text-2xl">${mStr}</span>
                        <span class="text-[11px] font-bold uppercase text-orange-700">m</span>
                    </span>
                    <span class="font-bold text-orange-400">:</span>
                    <span class="inline-flex items-baseline gap-1 rounded-lg bg-white px-2.5 py-1 shadow-2xs ring-1 ring-orange-200">
                        <span class="text-xl font-extrabold text-orange-600 sm:text-2xl">${dStr}</span>
                        <span class="text-[11px] font-bold uppercase text-orange-700">d</span>
                    </span>
                </div>
            `;
        };

        const tick = () => els.forEach(renderCountdown);
        tick();
        setInterval(tick, 1000);
    })();

    function filterRiwayatPesanan(statusTarget) {
        const mode = (statusTarget || 'semua').toLowerCase().trim();
        const rows = document.querySelectorAll('#tabel-riwayat-pesanan .row-riwayat-pesanan');
        const buttons = document.querySelectorAll('#filter-riwayat-pesanan-group .btn-filter-riwayat');
        const emptyBox = document.getElementById('empty-filter-riwayat-pesanan');
        const emptyTitle = document.getElementById('empty-filter-riwayat-judul');

        let visibleCount = 0;

        rows.forEach((row) => {
            const st = (row.dataset.statusRiwayat || '').toLowerCase().trim();
            const match = mode === 'semua' || st === mode;
            row.classList.toggle('hidden', !match);
            if (match) {
                visibleCount++;
            }
        });

        buttons.forEach((btn) => {
            const btnMode = (btn.dataset.filterRiwayat || '').toLowerCase().trim();
            const isActive = btnMode === mode;

            if (isActive) {
                btn.style.backgroundColor = '#ea580c';
                btn.style.color = '#ffffff';
                btn.style.border = '1px solid #ea580c';
            } else if (btnMode === 'selesai') {
                btn.style.backgroundColor = '#d1fae5';
                btn.style.color = '#065f46';
                btn.style.border = '1px solid #6ee7b7';
            } else if (btnMode === 'kedaluwarsa' || btnMode === 'dibatalkan') {
                btn.style.backgroundColor = '#ffffff';
                btn.style.color = '#991b1b';
                btn.style.border = '1px solid #fecaca';
            } else {
                btn.style.backgroundColor = '#ffffff';
                btn.style.color = '#44403c';
                btn.style.border = '1px solid #d6d3d1';
            }
        });

        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visibleCount > 0);
            if (visibleCount === 0 && emptyTitle) {
                const labelMap = {
                    selesai: 'Belum ada riwayat pesanan berstatus Selesai',
                    kedaluwarsa: 'Belum ada riwayat pesanan berstatus Kedaluwarsa',
                    dibatalkan: 'Belum ada riwayat pesanan berstatus Dibatalkan',
                };
                emptyTitle.textContent = labelMap[mode] || 'Tidak ada riwayat pesanan untuk filter ini';
            }
        }
    }
</script>
@endpush