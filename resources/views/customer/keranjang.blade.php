@extends('layouts.app')
@section('title', 'Keranjang & Checkout')

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold text-stone-900">Keranjang Belanja</h1>
        <p class="text-stone-500">Periksa paket Anda, pakai voucher, lalu pilih metode pembayaran.</p>
    </div>

    @if ($items->isEmpty())
        <div class="mt-6 rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-20 text-center">
            <p class="text-5xl" aria-hidden="true"></p>
            <p class="mt-4 text-lg font-bold text-stone-900">Keranjang Anda masih kosong</p>
            <p class="text-sm text-stone-500">Yuk selamatkan makanan lezat dari toko di sekitar Anda.</p>
            <a href="{{ route('katalog.index') }}" class="mt-6 inline-flex rounded-full bg-orange-600 px-7 py-3 font-medium text-white shadow-sm transition hover:bg-orange-700">Lihat Katalog Sisa</a>
        </div>
    @else
        @php
            $adaTidakTersedia = $items->contains(fn ($item) => ! ($item->tersedia ?? true));
            $potonganVoucher = (int) ($ringkas->potongan ?? 0);
            $potonganHemat = (int) ($ringkas->hemat_harga ?? 0);
            $subtotalDiskonAwal = max(1, (int) ($ringkas->subtotal ?? 0));
            $metodeTerpilih = old('metode', array_key_first($metode ?? []) ?? 'qris');
            $dataMetodeTerpilih = $metode[$metodeTerpilih] ?? (reset($metode) ?: ['ikon' => '💳', 'nama' => 'QRIS', 'info' => 'Semua e-wallet & mobile banking']);
            $storageKeyCentang = 'bungkusin_keranjang_terpilih_' . (auth()->id() ?? 'guest');
            $itemsPerToko = $items->groupBy(fn ($item) => (string) ($item->produk->toko_id ?? ($item->produk->toko->nama ?? 'toko')));
        @endphp

        <div class="mt-6 grid gap-6 lg:grid-cols-3">

            {{-- ====== KIRI: DAFTAR ITEM TERPISAH PER TOKO ====== --}}
            <div class="space-y-6 lg:col-span-2">

                <section class="rounded-3xl border border-stone-200 bg-white shadow-sm">
                    {{-- HEADER ATAS: JUDUL DI KIRI & PILIH SEMUA + HAPUS DI UJUNG KANAN --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-stone-900">Paket Pilihan ({{ $ringkas->jumlah_item }} porsi)</h2>
                            @if ($adaTidakTersedia)
                                <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-bold text-red-700">
                                    Ada produk tidak tersedia
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-stone-200 bg-[#FAF8F5] px-3.5 py-1.5 text-xs font-bold text-stone-700 transition hover:border-orange-300 hover:text-orange-600">
                                <input type="checkbox"
                                       id="checkbox-pilih-semua"
                                       class="h-[16px] w-[16px] rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                                <span>Pilih Semua</span>
                            </label>

                            <button type="button" id="btn-buka-konfirmasi-hapus"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3.5 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-600 hover:text-white">
                                <span>Hapus</span>
                                <span id="badge-jumlah-terpilih" class="hidden rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-extrabold text-white">0</span>
                            </button>
                        </div>
                    </div>

                    {{-- FORM HAPUS PRODUK TERCENTANG --}}
                    <form id="form-hapus-terpilih"
                          method="POST"
                          action="{{ \Illuminate\Support\Facades\Route::has('keranjang.hapus-terpilih') ? route('keranjang.hapus-terpilih') : route('keranjang.hapus') }}">
                        @csrf
                        <input type="hidden" name="mode" value="semua">

                        <div>
                            @foreach ($itemsPerToko as $idxToko => $grupToko)
                                @php
                                    $tokoGrup = $grupToko->first()->produk->toko ?? (object) ['nama' => 'Mitra Toko', 'alamat' => ''];
                                    $namaTokoGrup = $tokoGrup->nama ?? 'Mitra Toko';
                                    $idGrupToko = 'grup-toko-' . \Illuminate\Support\Str::slug((string) $idxToko . '-' . $namaTokoGrup);
                                @endphp

                                <div class="bg-white">
                                    {{-- PEMBATAS NAMA TOKO --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2 bg-[#FAF6F0]/70 px-6 pt-3.5 pb-1.5">
                                        <span class="text-sm font-bold text-stone-900">{{ $namaTokoGrup }}</span>
                                        @if (!empty($tokoGrup->alamat))
                                            <span class="line-clamp-1 text-xs text-stone-500">{{ $tokoGrup->alamat }}</span>
                                        @endif
                                    </div>

                                    <ul class="divide-y divide-stone-100">
                                        @foreach ($grupToko as $i)
                                            @php
                                                $p = $i->produk;
                                                $tersedia = (bool) ($i->tersedia ?? true);
                                                $alasan = $i->alasan_tidak_tersedia ?? 'Produk tidak tersedia';
                                                $qtyItem = (int) ($i->qty ?? 0);
                                                $hargaDiskon = (int) ($p->harga_diskon ?? 0);
                                                $hargaNormal = (int) ($p->harga_normal ?? $hargaDiskon);
                                                $hargaDicoret = max($hargaNormal, $hargaDiskon);
                                                $subtotalDicoretItem = $tersedia ? ($hargaDicoret * $qtyItem) : 0;
                                                $subtotalDiskonItem = $tersedia ? ($hargaDiskon * $qtyItem) : 0;
                                                $hematItem = $tersedia ? (max(0, $hargaDicoret - $hargaDiskon) * $qtyItem) : 0;
                                            @endphp
                                            <li @class([
                                                'flex flex-col gap-4 px-6 py-5 transition sm:flex-row sm:items-center sm:justify-between',
                                                'bg-red-50/70' => ! $tersedia,
                                            ])>
                                                {{-- SISI KIRI: KOTAK CENTANG + JARAK + FOTO + JARAK + DETAIL PRODUK --}}
                                                <div class="flex min-w-0 flex-1 items-center gap-6">
                                                    <label class="inline-flex shrink-0 cursor-pointer items-center justify-center p-1.5"
                                                           title="Pilih {{ $p->nama }}">
                                                        <input type="checkbox"
                                                               name="produk_ids[]"
                                                               value="{{ $p->id }}"
                                                               data-group-member="{{ $idGrupToko }}"
                                                               data-item-nama="{{ $p->nama }}"
                                                               data-qty="{{ $qtyItem }}"
                                                               data-subtotal-dicoret="{{ $subtotalDicoretItem }}"
                                                               data-subtotal-diskon="{{ $subtotalDiskonItem }}"
                                                               data-hemat="{{ $hematItem }}"
                                                               data-tersedia="{{ $tersedia ? '1' : '0' }}"
                                                               class="checkbox-hapus-produk h-[18px] w-[18px] rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                                                    </label>

                                                    @if (!empty($p->slug))
                                                        <a href="{{ route('produk.show', $p->slug) }}"
                                                           @class([
                                                               'relative grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-2xl text-5xl',
                                                               'bg-orange-50' => !empty($p->foto) && $tersedia,
                                                               $p->latar => empty($p->foto) && $tersedia,
                                                               'border border-red-200 bg-red-100/80 grayscale opacity-75' => ! $tersedia,
                                                           ])>
                                                            @if (!empty($p->foto))
                                                                <img src="{{ $p->foto }}" alt="{{ $p->nama }}" loading="lazy"
                                                                     class="h-full w-full object-cover"
                                                                     onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');">
                                                                <span class="hidden" aria-hidden="true">{{ $p->ikon }}</span>
                                                            @else
                                                                <span aria-hidden="true">{{ $p->ikon }}</span>
                                                            @endif
                                                        </a>
                                                    @else
                                                        <div class="relative grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-2xl border border-red-200 bg-red-100/80 text-5xl opacity-75 grayscale">
                                                            <span aria-hidden="true">{{ $p->ikon }}</span>
                                                        </div>
                                                    @endif

                                                    <div class="min-w-0 flex-1 space-y-1">
                                                        @if (!empty($p->slug))
                                                            <a href="{{ route('produk.show', $p->slug) }}"
                                                               @class([
                                                                   'line-clamp-1 text-lg font-bold',
                                                                   'text-stone-900 hover:text-orange-600' => $tersedia,
                                                                   'text-red-900/80 line-through' => ! $tersedia,
                                                               ])>{{ $p->nama }}</a>
                                                        @else
                                                            <span class="line-clamp-1 text-lg font-bold text-red-900/80 line-through">{{ $p->nama }}</span>
                                                        @endif

                                                        <p @class([
                                                            'text-base',
                                                            'text-stone-500' => $tersedia,
                                                            'text-red-700/80' => ! $tersedia,
                                                        ])>
                                                            {{ $namaTokoGrup }}
                                                            @if (!empty($p->batas_ambil))
                                                                · ambil sebelum {{ $p->batas_ambil->format('H:i') }}
                                                            @endif
                                                        </p>

                                                        @if ($tersedia)
                                                            <p class="pt-0.5 text-base">
                                                                <span class="font-bold text-orange-600">{{ $rp($p->harga_diskon) }}</span>
                                                                <span class="text-sm text-stone-400 line-through">{{ $rp($hargaDicoret) }}</span>
                                                            </p>
                                                        @else
                                                            <div class="mt-1.5 inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-100 px-3 py-0.5 text-xs font-bold text-red-700">
                                                                <span aria-hidden="true">✕</span>
                                                                <span>{{ $alasan }}</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                {{-- SISI KANAN: KONTROL JUMLAH --}}
                                                <div class="flex shrink-0 items-center justify-end self-end sm:self-center">
                                                    <div @class([
                                                        'inline-flex h-9 items-center gap-1 rounded-full border px-1.5',
                                                        'border-stone-200 bg-[#FAF8F5]' => $tersedia,
                                                        'border-red-200 bg-red-100/60' => ! $tersedia,
                                                    ])>
                                                        <button type="submit"
                                                                form="form-kurangi-{{ $p->id }}"
                                                                aria-label="Kurangi {{ $p->nama }}"
                                                                class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white text-stone-700 shadow-2xs transition hover:text-orange-600">
                                                            <x-ikon nama="minus" class="h-3.5 w-3.5" />
                                                        </button>

                                                        <span @class([
                                                            'min-w-7 px-1.5 text-center text-sm font-bold tabular-nums',
                                                            'text-stone-900' => $tersedia,
                                                            'text-red-800' => ! $tersedia,
                                                        ])>{{ $i->qty }}</span>

                                                        <button type="submit"
                                                                form="form-tambah-{{ $p->id }}"
                                                                @disabled(! $tersedia)
                                                                aria-label="Tambah {{ $p->nama }}"
                                                                @class([
                                                                    'grid h-7 w-7 shrink-0 place-items-center rounded-full shadow-2xs transition',
                                                                    'bg-orange-600 text-white hover:bg-orange-700' => $tersedia,
                                                                    'cursor-not-allowed bg-stone-300 text-stone-500' => ! $tersedia,
                                                                ])>
                                                            <x-ikon nama="plus" class="h-3.5 w-3.5" />
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </form>

                    {{-- FORM TERPISAH UNTUK TOMBOL - DAN + AGAR TIDAK BERSARANG --}}
                    @foreach ($items as $i)
                        @php
                            $p = $i->produk;
                            $tersedia = (bool) ($i->tersedia ?? true);
                        @endphp
                        <form id="form-kurangi-{{ $p->id }}" method="POST" action="{{ route('keranjang.hapus') }}" class="form-ubah-qty hidden" data-produk-id="{{ $p->id }}">
                            @csrf
                            <input type="hidden" name="produk_id" value="{{ $p->id }}">
                            <input type="hidden" name="mode" value="satu">
                        </form>
                        @if ($tersedia)
                            <form id="form-tambah-{{ $p->id }}" method="POST" action="{{ route('keranjang.tambah') }}" class="form-ubah-qty hidden" data-produk-id="{{ $p->id }}">
                                @csrf
                                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                            </form>
                        @endif
                    @endforeach
                </section>
            </div>

            {{-- ====== KANAN: RINGKASAN PESANAN ====== --}}
            <aside class="lg:col-span-1"
                   id="ringkasan-pesanan-panel"
                   data-storage-key="{{ $storageKeyCentang }}"
                   data-voucher-aktif="{{ ($ringkas->voucher_kode && $potonganVoucher > 0) ? '1' : '0' }}"
                   data-voucher-potongan="{{ $potonganVoucher }}"
                   data-voucher-kode="{{ $ringkas->voucher_kode ?? '' }}"
                   data-subtotal-diskon-awal="{{ $subtotalDiskonAwal }}">
                <div class="sticky top-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-stone-900">Ringkasan Pesanan</h2>

                    {{-- 1. KOLOM METODE PEMBAYARAN --}}
                    <form method="POST" action="{{ route('checkout.proses') }}" id="form-bayar" class="mt-4 border-t border-stone-100 pt-4">
                        @csrf
                        <div class="flex items-center justify-between gap-2">
                            <label for="btn-toggle-metode" class="text-xs font-bold uppercase tracking-wider text-stone-600">Metode Pembayaran</label>
                            <x-badge tone="sky">Midtrans Snap</x-badge>
                        </div>

                        <div id="picker-metode-pembayaran" class="relative mt-2">
                            <button type="button"
                                    id="btn-toggle-metode"
                                    aria-expanded="false"
                                    aria-controls="panel-opsi-metode"
                                    class="flex w-full items-center justify-between gap-3 rounded-2xl border-2 border-stone-200 bg-white px-4 py-3 text-left transition hover:border-orange-300 focus:border-orange-500 focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span id="ikon-metode-aktif" class="text-xl" aria-hidden="true">{{ $dataMetodeTerpilih['ikon'] }}</span>
                                    <span class="min-w-0">
                                        <span id="nama-metode-aktif" class="block truncate text-sm font-bold text-stone-900">{{ $dataMetodeTerpilih['nama'] }}</span>
                                        <span id="info-metode-aktif" class="block truncate text-xs text-stone-500">{{ $dataMetodeTerpilih['info'] }}</span>
                                    </span>
                                </span>
                                <span id="panah-metode" class="shrink-0 text-xs font-bold text-stone-500 transition-transform duration-200" aria-hidden="true">▾</span>
                            </button>

                            <div id="panel-opsi-metode"
                                 role="listbox"
                                 aria-label="Opsi metode pembayaran"
                                 class="mt-2 hidden space-y-1.5 rounded-2xl border border-stone-200 bg-stone-50/80 p-2">
                                @foreach ($metode as $kode => $m)
                                    <label class="block cursor-pointer">
                                        <input type="radio"
                                               name="metode"
                                               value="{{ $kode }}"
                                               data-ikon="{{ $m['ikon'] }}"
                                               data-nama="{{ $m['nama'] }}"
                                               data-info="{{ $m['info'] }}"
                                               class="input-opsi-metode peer sr-only"
                                               @checked($metodeTerpilih === $kode)>
                                        <span class="flex items-center gap-3 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 transition hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50">
                                            <span class="text-lg" aria-hidden="true">{{ $m['ikon'] }}</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-bold text-stone-900">{{ $m['nama'] }}</span>
                                                <span class="block text-xs text-stone-500">{{ $m['info'] }}</span>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </form>

                    {{-- 2. KOLOM KODE VOUCHER --}}
                    <div class="mt-4 border-t border-stone-100 pt-4">
                        <label for="kode" class="block text-xs font-bold uppercase tracking-wider text-stone-600">Kode Voucher</label>

                        @if ($ringkas->voucher_kode && $potonganVoucher > 0)
                            <div class="mt-2 flex items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="font-mono text-sm font-bold tracking-wider text-emerald-800">{{ $ringkas->voucher_kode }}</p>
                                    <p class="text-xs text-emerald-700">{{ $ringkas->voucher_label }}</p>
                                </div>
                                <form method="POST" action="{{ route('keranjang.voucher.hapus') }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-700">Lepas</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('keranjang.voucher') }}" id="form-pakai-voucher" class="mt-2 flex items-center gap-2">
                                @csrf
                                <input id="kode"
                                       name="kode"
                                       type="text"
                                       maxlength="20"
                                       placeholder="Contoh: HEMAT50"
                                       value="{{ old('kode') }}"
                                       class="min-w-0 flex-1 rounded-full border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 font-mono text-xs uppercase tracking-wider placeholder:font-sans placeholder:normal-case placeholder:tracking-normal placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15">
                                <button type="submit"
                                        class="shrink-0 rounded-full bg-stone-900 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-orange-600">
                                    Pakai
                                </button>
                            </form>
                            @if ($ringkas->voucher_pesan)
                                <p class="mt-1.5 text-xs text-amber-700">{{ $ringkas->voucher_pesan }}</p>
                            @endif
                        @endif
                    </div>

                    {{-- 3. RINCIAN PESANAN & TOTAL BAYAR (BERDASARKAN ITEM TERCENTANG) --}}
                    <dl class="mt-4 space-y-3 border-t border-stone-100 pt-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Jumlah Pesanan</dt>
                            <dd id="ringkasan-jumlah-pesanan" class="font-semibold text-stone-900">0 porsi</dd>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Subtotal</dt>
                            <dd id="ringkasan-subtotal" class="font-medium text-stone-900">Rp 0</dd>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Potongan Harga Hemat</dt>
                            <dd id="ringkasan-potongan-hemat" class="font-semibold text-stone-500">Rp 0</dd>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">
                                Potongan Harga Voucher
                                @if ($ringkas->voucher_kode)
                                    <span id="ringkasan-label-voucher" class="hidden font-mono text-xs font-bold text-emerald-700">({{ $ringkas->voucher_kode }})</span>
                                @endif
                            </dt>
                            <dd id="ringkasan-potongan-voucher" class="font-semibold text-stone-500">Rp 0</dd>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-stone-100 pt-3 text-base">
                            <dt class="font-bold text-stone-900">Total Bayar</dt>
                            <dd id="ringkasan-total-bayar" class="text-xl font-bold text-orange-600">Rp 0</dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                         Total hemat Anda <strong id="ringkasan-total-hemat">Rp 0</strong> dari harga normal.
                    </div>

                    <p id="info-belum-terpilih" class="mt-4 rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-xs font-medium text-stone-600">
                        Centang kotak pada makanan terlebih dahulu untuk menghitung dan memproses pesanan.
                    </p>

                    @if ($adaTidakTersedia)
                        <p class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                            Hapus produk yang tidak tersedia terlebih dahulu agar bisa melanjutkan ke pembayaran.
                        </p>
                    @endif

                    @auth
                        <button type="submit" form="form-bayar" id="btn-bayar-sekarang" disabled
                                class="mt-5 min-h-12 w-full cursor-not-allowed rounded-full bg-stone-300 py-3 font-bold text-stone-500 shadow-sm transition">
                            Bayar Sekarang
                        </button>
                        <p class="mt-3 text-center text-xs text-stone-500">Pembayaran diproses melalui Midtrans Snap (Sandbox). Tiket pick-up dibuat otomatis.</p>
                    @else
                        <a href="{{ route('login') }}" id="btn-login-bayar" class="mt-5 flex min-h-12 w-full items-center justify-center rounded-full bg-orange-600 py-3 font-bold text-white shadow-sm transition hover:bg-orange-700">Masuk untuk Membayar</a>
                        <p class="mt-3 text-center text-xs text-stone-500">Isi keranjang Anda tetap tersimpan setelah masuk.</p>
                    @endauth
                </div>
            </aside>
        </div>

        {{-- NOTIFIKASI MENGAMBANG (MODAL) KONFIRMASI HAPUS PRODUK --}}
        <div id="modal-konfirmasi-hapus"
             class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-950/45 p-4 backdrop-blur-[2px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="judul-modal-hapus">
            <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-6 shadow-xl">
                <div class="flex items-start gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-red-100 text-lg font-black text-red-600" aria-hidden="true">!</span>
                    <div class="min-w-0 flex-1">
                        <h3 id="judul-modal-hapus" class="text-lg font-bold text-stone-900">Hapus Produk dari Keranjang?</h3>
                        <p id="deskripsi-modal-hapus" class="mt-1 text-sm text-stone-600">
                            Apakah Anda yakin ingin menghapus produk yang dipilih?
                        </p>
                        <ul id="daftar-produk-hapus" class="mt-2.5 max-h-32 list-disc space-y-1 overflow-y-auto pl-5 text-xs font-semibold text-stone-800"></ul>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button type="button"
                            id="btn-batal-hapus"
                            class="rounded-full border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-50">
                        Tidak
                    </button>
                    <button type="button"
                            id="btn-ya-hapus"
                            class="rounded-full bg-red-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-700">
                        Ya
                    </button>
                </div>
            </div>
        </div>

        {{-- NOTIFIKASI MENGAMBANG KECIL JIKA BELUM ADA PRODUK YANG DICENTANG --}}
        <div id="toast-peringatan-centang"
             class="pointer-events-none fixed bottom-6 right-6 z-50 hidden translate-y-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-900 shadow-lg opacity-0 transition duration-200">
            Centang kotak di samping produk terlebih dahulu sebelum menekan tombol Hapus.
        </div>
    @endif
@endsection

@push('scripts')
<script>
    // 1 kolom Metode Pembayaran: klik kolom untuk membuka/menutup opsi pembayaran
    (() => {
        try {
            const picker = document.getElementById('picker-metode-pembayaran');
            const btnToggle = document.getElementById('btn-toggle-metode');
            const panelOpsi = document.getElementById('panel-opsi-metode');
            const panah = document.getElementById('panah-metode');
            const ikonAktif = document.getElementById('ikon-metode-aktif');
            const namaAktif = document.getElementById('nama-metode-aktif');
            const infoAktif = document.getElementById('info-metode-aktif');
            const radios = Array.from(document.querySelectorAll('.input-opsi-metode'));

            if (!btnToggle || !panelOpsi) return;

            const setTerbuka = (buka) => {
                panelOpsi.classList.toggle('hidden', !buka);
                btnToggle.setAttribute('aria-expanded', buka ? 'true' : 'false');
                panah?.classList.toggle('rotate-180', buka);
            };

            const sinkronMetodeAktif = () => {
                const terpilih = radios.find((r) => r.checked);
                if (!terpilih) return;
                if (ikonAktif) ikonAktif.textContent = terpilih.dataset.ikon || '💳';
                if (namaAktif) namaAktif.textContent = terpilih.dataset.nama || terpilih.value;
                if (infoAktif) infoAktif.textContent = terpilih.dataset.info || '';
            };

            btnToggle.addEventListener('click', () => {
                const sedangBuka = !panelOpsi.classList.contains('hidden');
                setTerbuka(!sedangBuka);
            });

            radios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    sinkronMetodeAktif();
                    setTerbuka(false);
                });
            });

            document.addEventListener('click', (e) => {
                if (picker && !picker.contains(e.target)) {
                    setTerbuka(false);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !panelOpsi.classList.contains('hidden')) {
                    setTerbuka(false);
                }
            });

            sinkronMetodeAktif();
        } catch (err) {
            console.error('Error picker metode pembayaran:', err);
        }
    })();

    // Logika centang produk + Pilih Semua di ujung kanan + Subtotal total harga dicoret + hitung otomatis Ringkasan Pesanan
    (() => {
        try {
            const checkboxes = Array.from(document.querySelectorAll('.checkbox-hapus-produk'));
            const pilihSemuaGlobal = document.getElementById('checkbox-pilih-semua');
            const panelRingkasan = document.getElementById('ringkasan-pesanan-panel');
            const elJumlah = document.getElementById('ringkasan-jumlah-pesanan');
            const elSubtotal = document.getElementById('ringkasan-subtotal');
            const elHemat = document.getElementById('ringkasan-potongan-hemat');
            const elVoucher = document.getElementById('ringkasan-potongan-voucher');
            const elLabelVoucher = document.getElementById('ringkasan-label-voucher');
            const elTotalBayar = document.getElementById('ringkasan-total-bayar');
            const elTotalHemat = document.getElementById('ringkasan-total-hemat');
            const elInfoBelumPilih = document.getElementById('info-belum-terpilih');
            const btnBayar = document.getElementById('btn-bayar-sekarang');
            const formBayar = document.getElementById('form-bayar');
            const formVoucher = document.getElementById('form-pakai-voucher');
            const formsUbahQty = Array.from(document.querySelectorAll('.form-ubah-qty'));

            const btnBukaModal = document.getElementById('btn-buka-konfirmasi-hapus');
            const badgeJumlah = document.getElementById('badge-jumlah-terpilih');
            const modal = document.getElementById('modal-konfirmasi-hapus');
            const deskripsiModal = document.getElementById('deskripsi-modal-hapus');
            const daftarProduk = document.getElementById('daftar-produk-hapus');
            const btnTidak = document.getElementById('btn-batal-hapus');
            const btnYa = document.getElementById('btn-ya-hapus');
            const formHapus = document.getElementById('form-hapus-terpilih');
            const toastPeringatan = document.getElementById('toast-peringatan-centang');

            if (!checkboxes.length) return;

            const storageKey = panelRingkasan?.dataset.storageKey || 'bungkusin_keranjang_terpilih';
            const voucherAktif = panelRingkasan?.dataset.voucherAktif === '1';
            const voucherPotonganAsli = Number(panelRingkasan?.dataset.voucherPotongan || 0);
            const subtotalDiskonAwal = Math.max(1, Number(panelRingkasan?.dataset.subtotalDiskonAwal || 1));
            const adaTidakTersediaGlobal = checkboxes.some((cb) => cb.dataset.tersedia === '0');

            const formatRupiah = (angka) => 'Rp ' + Math.max(0, Math.round(angka)).toLocaleString('id-ID');

            const simpanCentangKeStorage = () => {
                try {
                    const idsTerpilih = checkboxes.filter((cb) => cb.checked).map((cb) => String(cb.value));
                    sessionStorage.setItem(storageKey, JSON.stringify(idsTerpilih));
                } catch (_) {}
            };

            const pulihkanCentangDariStorage = () => {
                try {
                    const raw = sessionStorage.getItem(storageKey);
                    if (!raw) return;
                    const tersimpan = JSON.parse(raw);
                    if (!Array.isArray(tersimpan)) return;
                    const setIds = new Set(tersimpan.map(String));
                    checkboxes.forEach((cb) => {
                        if (setIds.has(String(cb.value))) {
                            cb.checked = true;
                        }
                    });
                } catch (_) {}
            };

            const sinkronStatusPilihSemua = () => {
                if (!pilihSemuaGlobal) return;
                const semuaDicentang = checkboxes.length > 0 && checkboxes.every((cb) => cb.checked);
                const sebagianDicentang = checkboxes.some((cb) => cb.checked) && !semuaDicentang;
                pilihSemuaGlobal.checked = semuaDicentang;
                pilihSemuaGlobal.indeterminate = sebagianDicentang;
            };

            let toastTimer = null;
            const tampilkanPeringatan = (pesan) => {
                if (!toastPeringatan) return;
                if (pesan) toastPeringatan.textContent = pesan;
                toastPeringatan.classList.remove('hidden');
                requestAnimationFrame(() => {
                    toastPeringatan.classList.remove('opacity-0', 'translate-y-2');
                });
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => {
                    toastPeringatan.classList.add('opacity-0', 'translate-y-2');
                    setTimeout(() => toastPeringatan.classList.add('hidden'), 200);
                }, 2600);
            };

            const hitungRingkasanTerpilih = () => {
                try {
                    sinkronStatusPilihSemua();
                    const terpilih = checkboxes.filter((cb) => cb.checked);

                    if (badgeJumlah) {
                        if (terpilih.length > 0) {
                            badgeJumlah.textContent = String(terpilih.length);
                            badgeJumlah.classList.remove('hidden');
                        } else {
                            badgeJumlah.classList.add('hidden');
                        }
                    }

                    if (terpilih.length === 0) {
                        if (elJumlah) elJumlah.textContent = '0 porsi';
                        if (elSubtotal) elSubtotal.textContent = 'Rp 0';
                        if (elHemat) {
                            elHemat.textContent = 'Rp 0';
                            elHemat.className = 'font-semibold text-stone-500';
                        }
                        if (elVoucher) {
                            elVoucher.textContent = 'Rp 0';
                            elVoucher.className = 'font-semibold text-stone-500';
                        }
                        if (elLabelVoucher) elLabelVoucher.classList.add('hidden');
                        if (elTotalBayar) elTotalBayar.textContent = 'Rp 0';
                        if (elTotalHemat) elTotalHemat.textContent = 'Rp 0';
                        if (elInfoBelumPilih) elInfoBelumPilih.classList.remove('hidden');

                        if (btnBayar) {
                            btnBayar.disabled = true;
                            btnBayar.className = 'mt-5 min-h-12 w-full cursor-not-allowed rounded-full bg-stone-300 py-3 font-bold text-stone-500 shadow-sm transition';
                        }
                        return;
                    }

                    let jumlahPorsi = 0;
                    let subtotalDicoretTerpilih = 0;
                    let subtotalDiskonTerpilih = 0;
                    let hematTerpilih = 0;
                    let adaItemTidakTersediaTerpilih = false;

                    terpilih.forEach((cb) => {
                        jumlahPorsi += Number(cb.dataset.qty || 0);
                        subtotalDicoretTerpilih += Number(cb.dataset.subtotalDicoret || 0);
                        subtotalDiskonTerpilih += Number(cb.dataset.subtotalDiskon || 0);
                        hematTerpilih += Number(cb.dataset.hemat || 0);
                        if (cb.dataset.tersedia === '0') {
                            adaItemTidakTersediaTerpilih = true;
                        }
                    });

                    const potonganVoucherTerpilih = (voucherAktif && subtotalDiskonTerpilih > 0)
                        ? Math.min(subtotalDiskonTerpilih, Math.round((voucherPotonganAsli * subtotalDiskonTerpilih) / subtotalDiskonAwal))
                        : 0;

                    const totalBayar = Math.max(0, subtotalDiskonTerpilih - potonganVoucherTerpilih);
                    const totalHemat = hematTerpilih + potonganVoucherTerpilih;

                    if (elJumlah) elJumlah.textContent = `${jumlahPorsi} porsi`;
                    if (elSubtotal) elSubtotal.textContent = formatRupiah(subtotalDicoretTerpilih);

                    if (elHemat) {
                        elHemat.textContent = hematTerpilih > 0 ? `− ${formatRupiah(hematTerpilih)}` : 'Rp 0';
                        elHemat.className = hematTerpilih > 0 ? 'font-semibold text-emerald-700' : 'font-semibold text-stone-500';
                    }

                    if (elVoucher) {
                        elVoucher.textContent = potonganVoucherTerpilih > 0 ? `− ${formatRupiah(potonganVoucherTerpilih)}` : 'Rp 0';
                        elVoucher.className = potonganVoucherTerpilih > 0 ? 'font-semibold text-emerald-700' : 'font-semibold text-stone-500';
                    }

                    if (elLabelVoucher) {
                        elLabelVoucher.classList.toggle('hidden', potonganVoucherTerpilih <= 0);
                    }

                    if (elTotalBayar) elTotalBayar.textContent = formatRupiah(totalBayar);
                    if (elTotalHemat) elTotalHemat.textContent = formatRupiah(totalHemat);
                    if (elInfoBelumPilih) elInfoBelumPilih.classList.add('hidden');

                    const bolehBayar = !adaItemTidakTersediaTerpilih && !adaTidakTersediaGlobal;
                    if (btnBayar) {
                        btnBayar.disabled = !bolehBayar;
                        btnBayar.className = bolehBayar
                            ? 'mt-5 min-h-12 w-full rounded-full bg-orange-600 py-3 font-bold text-white shadow-sm transition hover:bg-orange-700'
                            : 'mt-5 min-h-12 w-full cursor-not-allowed rounded-full bg-stone-300 py-3 font-bold text-stone-500 shadow-sm transition';
                    }
                } catch (err) {
                    console.error('Gagal menghitung ringkasan terpilih:', err);
                }
            };

            pilihSemuaGlobal?.addEventListener('change', () => {
                const centang = pilihSemuaGlobal.checked;
                checkboxes.forEach((cb) => {
                    cb.checked = centang;
                });
                simpanCentangKeStorage();
                hitungRingkasanTerpilih();
            });

            checkboxes.forEach((cb) => {
                cb.addEventListener('change', () => {
                    simpanCentangKeStorage();
                    hitungRingkasanTerpilih();
                });
            });

            formsUbahQty.forEach((formQty) => {
                formQty.addEventListener('submit', () => {
                    simpanCentangKeStorage();
                });
            });

            const lampirkanIdTerpilihKeForm = (targetForm) => {
                if (!targetForm) return;
                targetForm.querySelectorAll('input[name="produk_ids[]"]').forEach((el) => el.remove());
                checkboxes.filter((cb) => cb.checked).forEach((cb) => {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'produk_ids[]';
                    hidden.value = cb.value;
                    targetForm.appendChild(hidden);
                });
            };

            formBayar?.addEventListener('submit', (e) => {
                const terpilih = checkboxes.filter((cb) => cb.checked);
                if (terpilih.length === 0) {
                    e.preventDefault();
                    tampilkanPeringatan('Centang kotak pada makanan terlebih dahulu sebelum melakukan pembayaran.');
                    return;
                }
                lampirkanIdTerpilihKeForm(formBayar);
            });

            formVoucher?.addEventListener('submit', () => {
                simpanCentangKeStorage();
                lampirkanIdTerpilihKeForm(formVoucher);
            });

            const tutupModal = () => {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            btnBukaModal?.addEventListener('click', () => {
                if (!modal) return;
                const terpilih = checkboxes.filter((cb) => cb.checked);
                if (terpilih.length === 0) {
                    tampilkanPeringatan('Centang kotak di samping produk terlebih dahulu sebelum menekan tombol Hapus.');
                    return;
                }

                if (deskripsiModal) {
                    deskripsiModal.textContent = terpilih.length === 1
                        ? 'Apakah Anda yakin ingin menghapus produk berikut dari keranjang?'
                        : `Apakah Anda yakin ingin menghapus ${terpilih.length} produk berikut dari keranjang?`;
                }

                if (daftarProduk) {
                    daftarProduk.innerHTML = '';
                    terpilih.forEach((cb) => {
                        const li = document.createElement('li');
                        li.textContent = cb.dataset.itemNama || `Produk #${cb.value}`;
                        daftarProduk.appendChild(li);
                    });
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });

            btnTidak?.addEventListener('click', tutupModal);

            modal?.addEventListener('click', (e) => {
                if (e.target === modal) tutupModal();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    tutupModal();
                }
            });

            btnYa?.addEventListener('click', () => {
                if (!formHapus) return;
                const terpilih = checkboxes.filter((cb) => cb.checked);
                if (terpilih.length === 0) {
                    tutupModal();
                    return;
                }

                const setDihapus = new Set(terpilih.map((cb) => String(cb.value)));
                try {
                    const sisaTerpilih = checkboxes
                        .filter((cb) => cb.checked && !setDihapus.has(String(cb.value)))
                        .map((cb) => String(cb.value));
                    sessionStorage.setItem(storageKey, JSON.stringify(sisaTerpilih));
                } catch (_) {}

                formHapus.submit();
            });

            const initRingkasan = () => {
                pulihkanCentangDariStorage();
                hitungRingkasanTerpilih();
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initRingkasan);
            } else {
                initRingkasan();
            }
        } catch (err) {
            console.error('Error logika keranjang:', err);
        }
    })();
</script>
@endpush