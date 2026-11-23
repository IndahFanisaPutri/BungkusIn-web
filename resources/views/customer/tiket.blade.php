@extends('layouts.app')
@section('title', 'Tiket Saya')

@section('content')
    @php
        $toneStatus  = ['aktif' => 'emerald', 'selesai' => 'stone', 'kedaluwarsa' => 'red'];
        $labelStatus = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'kedaluwarsa' => 'Kedaluwarsa'];
    @endphp

    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold text-stone-900 sm:text-3xl">Tiket Saya</h1>
        <p class="text-sm text-stone-500">Tunjukkan kode tiket ke kasir toko untuk mengambil pesanan Anda.</p>
    </div>

    <div class="mt-4 flex gap-2" role="tablist">
        @foreach (['aktif' => 'Tiket Aktif ('.$aktif->count().')', 'riwayat' => 'Riwayat Pesanan ('.$riwayat->count().')'] as $key => $label)
            <a href="{{ route('tiket.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
               class="inline-flex min-h-9 items-center rounded-full border px-4 py-1.5 text-xs font-medium shadow-sm transition sm:text-sm
                      {{ $tab === $key ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-orange-300 hover:text-orange-600' }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- ====== TIKET AKTIF (1 KARTU QR PER TOKO) ====== --}}
    @if ($tab === 'aktif')
        @forelse ($aktif as $t)
            <article class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                <div class="grid md:grid-cols-5">
                    {{-- Kiri: QR besar + kode unik per toko --}}
                    <div class="flex flex-col items-center justify-center gap-3 bg-[#FAF3E8] p-6 text-center md:col-span-2 md:border-r md:border-dashed md:border-stone-300">
                        <div class="flex h-48 w-48 items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-white p-2.5 shadow-xs sm:h-52 sm:w-52 [&_svg]:h-full [&_svg]:w-full [&_img]:h-full [&_img]:w-full [&_img]:object-contain">
                            <x-qr-simulasi :kode="$t->qr_payload ?? $t->kode" />
                        </div>
                        <div>
                            <p class="text-[11px] font-medium uppercase tracking-widest text-stone-500">Kode Tiket</p>
                            <p class="font-mono text-2xl font-bold tracking-wider text-stone-900">{{ $t->kode }}</p>
                        </div>
                        <x-badge tone="emerald">Pembayaran lunas</x-badge>
                    </div>

                    {{-- Kanan: nama toko besar + garis oranye di kiri + alamat kecil, produk + foto asli, countdown, harga pas --}}
                    <div class="flex flex-col justify-between space-y-4 p-5 md:col-span-3">
                        <div class="space-y-3">
                            <div class="border-b border-stone-100 pb-2.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="h-6 w-1.5 shrink-0 rounded-full bg-orange-600" aria-hidden="true"></span>
                                    <h2 class="text-2xl font-black tracking-tight text-stone-950 sm:text-3xl">{{ $t->toko }}</h2>
                                </div>
                                @if (!empty($t->alamat))
                                    <p class="mt-1 pl-4 text-xs leading-snug text-stone-500">{{ $t->alamat }}</p>
                                @endif
                                <p class="mt-0.5 pl-4 text-[11px] text-stone-400">Order {{ $t->order_id }} · {{ $t->metode }}</p>
                            </div>

                            <ul class="space-y-2 text-xs text-stone-700 sm:text-sm">
                                @foreach ($t->items as $it)
                                    @php
                                        $fotoItem = $it['foto'] ?? null;
                                        $ikonItem = $it['ikon'] ?? '🍽️';
                                    @endphp
                                    <li class="flex items-center gap-2.5">
                                        @if (!empty($fotoItem))
                                            <img src="{{ $fotoItem }}"
                                                 alt="{{ $it['nama'] }}"
                                                 loading="lazy"
                                                 class="h-8 w-8 shrink-0 rounded-lg border border-stone-200 bg-stone-100 object-cover shadow-2xs"
                                                 onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden'); this.nextElementSibling?.classList.add('inline-flex');">
                                            <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                        @else
                                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-orange-200/70 bg-orange-50 text-sm" aria-hidden="true">{{ $ikonItem }}</span>
                                        @endif
                                        <span class="font-medium text-stone-800">{{ $it['nama'] }}</span>
                                        <span class="text-xs text-stone-400">× {{ $it['qty'] }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="rounded-xl border border-orange-200/80 bg-orange-50 px-3.5 py-3">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-orange-800">
                                    Ambil sebelum {{ $t->batas_ambil->format('H:i') }} WIB (jam tutup toko) — sisa waktu
                                </p>
                                <div class="mt-1.5 font-mono text-xl font-extrabold tracking-wide text-orange-600 tabular-nums sm:text-2xl"
                                     data-countdown="{{ $t->batas_ambil->timestamp * 1000 }}">
                                    —
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-stone-200 pt-3">
                            <span class="text-xs font-bold text-stone-700 sm:text-sm">Total Pesanan Toko</span>
                            <span class="text-xl font-extrabold tracking-tight text-orange-600 tabular-nums sm:text-2xl">{{ $rp($t->total) }}</span>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="mt-4 rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <p class="text-4xl" aria-hidden="true">🎟️</p>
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
        <div class="mt-4 overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-sm">
            <table class="w-full min-w-[720px] text-left text-sm">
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
                    @forelse ($riwayat as $t)
                        <tr class="border-t border-stone-100 align-middle">
                            <td class="px-5 py-3.5"><span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-stone-800">{{ $t->kode }}</span></td>
                            <td class="px-5 py-3.5 font-bold text-stone-900">{{ $t->toko }}</td>
                            <td class="px-5 py-3.5 text-stone-700">
                                @foreach ($t->items as $it) <span class="block">{{ $it['nama'] }} × {{ $it['qty'] }}</span> @endforeach
                            </td>
                            <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp($t->total) }}</td>
                            <td class="px-5 py-3.5 text-stone-500">{{ $t->dibuat->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-3.5"><x-badge :tone="$toneStatus[$t->status]">{{ $labelStatus[$t->status] }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-stone-500">Belum ada riwayat pesanan. @guest <a href="{{ route('login') }}" class="font-medium text-orange-600">Masuk</a> untuk melihat riwayat Anda. @endguest</td></tr>
                    @endforelse
                </tbody>
            </table>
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
</script>
@endpush