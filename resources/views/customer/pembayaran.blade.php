@extends('layouts.app')
@section('title', 'Pembayaran Pesanan')

@section('content')
    @php
        $tickets = is_array($order->tickets_payload)
            ? $order->tickets_payload
            : (json_decode((string) ($order->tickets_payload ?? '[]'), true) ?: []);

        $statusOrder = strtolower((string) ($order->status ?? 'pending'));
        $midtransStatus = strtolower((string) ($order->midtrans_status ?? 'pending'));
        $sudahLunas = in_array($statusOrder, ['lunas', 'aktif', 'paid', 'settlement', 'capture', 'selesai'], true)
            || in_array($midtransStatus, ['settlement', 'capture'], true);

        $snapClientKey = config('midtrans.client_key')
            ?? config('services.midtrans.client_key')
            ?? env('MIDTRANS_CLIENT_KEY', '');
        $snapIsProduction = filter_var(
            config('midtrans.is_production')
                ?? config('services.midtrans.is_production')
                ?? env('MIDTRANS_IS_PRODUCTION', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $snapScriptUrl = $snapIsProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
        $snapRedirectUrl = !empty($order->snap_token)
            ? ($snapIsProduction
                ? 'https://app.midtrans.com/snap/v2/vtweb/'.$order->snap_token
                : 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'.$order->snap_token)
            : null;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-stone-900">Pembayaran Pesanan</h1>
                <p class="mt-0.5 text-sm text-stone-600">
                    Order ID: <span class="font-mono font-bold text-stone-900">{{ $order->order_id }}</span>
                </p>
            </div>
            <a href="{{ route('tiket.index') }}"
               class="rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:border-orange-300 hover:text-orange-600">
                Lihat Tiket Saya
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Status Pembayaran</p>
                            <p class="mt-1 text-base font-bold text-stone-900">
                                @if ($sudahLunas)
                                    <span class="text-emerald-700">Lunas / Aktif</span>
                                @elseif (in_array($statusOrder, ['kedaluwarsa', 'expire', 'expired'], true))
                                    <span class="text-stone-600">Kedaluwarsa</span>
                                @elseif (in_array($statusOrder, ['dibatalkan', 'cancel', 'canceled', 'deny', 'failure'], true))
                                    <span class="text-red-700">Dibatalkan</span>
                                @else
                                    <span class="text-amber-700">Menunggu Pembayaran ({{ strtoupper($midtransStatus ?: 'pending') }})</span>
                                @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-stone-500">Metode</p>
                            <p class="text-sm font-bold text-stone-800">{{ $order->payment_method ?? 'Midtrans' }}</p>
                        </div>
                    </div>

                    @if (! $sudahLunas && ! $snapIsProduction)
                        <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900">
                            <p class="font-bold">Catatan Mode Sandbox (TEST)</p>
                            <p class="mt-0.5">
                                Jika di popup Snap muncul <strong>Failed to Load QR</strong>, klik <strong>Tampilkan Semua Metode (Snap Baru)</strong> untuk membuka daftar channel lain (misalnya VA), atau buka Snap di tab baru.
                            </p>
                        </div>
                    @endif

                    <div class="mt-4 space-y-4">
                        @forelse ($tickets as $tiket)
                            <div class="rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-stone-900">{{ $tiket['toko'] ?? 'Mitra Toko' }}</p>
                                        @if (!empty($tiket['alamat']))
                                            <p class="text-xs text-stone-500">{{ $tiket['alamat'] }}</p>
                                        @endif
                                    </div>
                                    <span class="rounded-xl border border-dashed border-stone-300 bg-white px-2.5 py-1 font-mono text-xs font-bold text-stone-800">
                                        {{ $tiket['kode'] ?? '-' }}
                                    </span>
                                </div>

                                @if (!empty($tiket['items']) && is_array($tiket['items']))
                                    <ul class="mt-3 divide-y divide-stone-200/60 text-sm">
                                        @foreach ($tiket['items'] as $item)
                                            <li class="flex items-center justify-between py-1.5">
                                                <span class="text-stone-700">{{ $item['nama'] ?? 'Paket' }}</span>
                                                <span class="font-semibold text-stone-900">x{{ (int) ($item['qty'] ?? 1) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-stone-500">Detail tiket belum tersedia.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-bold text-stone-900">Rincian Biaya</h2>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between text-stone-600">
                            <dt>Subtotal</dt>
                            <dd class="font-medium text-stone-900">{{ $rp($order->subtotal ?? 0) }}</dd>
                        </div>
                        @if ((int) ($order->discount_amount ?? 0) > 0)
                            <div class="flex justify-between text-emerald-700">
                                <dt>Diskon Voucher</dt>
                                <dd class="font-semibold">-{{ $rp($order->discount_amount) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-stone-100 pt-3 text-base font-bold text-stone-900">
                            <dt>Total Bayar</dt>
                            <dd class="text-orange-600">{{ $rp($order->total_amount ?? 0) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2.5">
                        @if (! $sudahLunas && !empty($order->snap_token) && !empty($snapClientKey))
                            <button type="button" id="btn-bayar-snap"
                                    class="w-full rounded-2xl bg-orange-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                                Bayar Sekarang (Midtrans)
                            </button>

                            @if ($snapRedirectUrl)
                                <a href="{{ $snapRedirectUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="block w-full rounded-2xl border border-orange-200 bg-orange-50 px-4 py-2.5 text-center text-xs font-bold text-orange-700 transition hover:bg-orange-100">
                                    Buka Snap di Tab Baru
                                </a>
                            @endif
                        @elseif (! $sudahLunas && empty($order->snap_token))
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                Snap token belum terbit. Klik tombol di bawah untuk membuat sesi pembayaran baru.
                            </div>
                        @endif

                        @if (! $sudahLunas && \Illuminate\Support\Facades\Route::has('pembayaran.ganti-metode'))
                            <form method="POST" action="{{ route('pembayaran.ganti-metode', $order->order_id) }}">
                                @csrf
                                <input type="hidden" name="metode" value="all">
                                <button type="submit"
                                        class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-bold text-stone-800 transition hover:border-orange-400 hover:text-orange-600">
                                    Tampilkan Semua Metode (Snap Baru)
                                </button>
                            </form>
                        @endif

                        <form id="form-sinkron-pembayaran" method="POST" action="{{ route('pembayaran.sinkron', $order->order_id) }}">
                            @csrf
                            <input type="hidden" name="status_midtrans" id="sinkron-status-midtrans" value="">
                            <input type="hidden" name="transaction_id" id="sinkron-transaction-id" value="">
                            <button type="submit"
                                    class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-bold text-stone-700 transition hover:border-orange-300 hover:text-orange-600">
                                {{ $sudahLunas ? 'Sinkronkan & Buka Tiket' : 'Cek / Sinkronkan Status' }}
                            </button>
                        </form>
                    </div>
                </section>
            </aside>
        </div>
    </div>

    @if (! $sudahLunas && !empty($order->snap_token) && !empty($snapClientKey))
        @push('scripts')
            <script src="{{ $snapScriptUrl }}" data-client-key="{{ $snapClientKey }}"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const btn = document.getElementById('btn-bayar-snap');
                    const form = document.getElementById('form-sinkron-pembayaran');
                    const statusInput = document.getElementById('sinkron-status-midtrans');
                    const txInput = document.getElementById('sinkron-transaction-id');
                    const snapToken = @json($order->snap_token);
                    let sudahAutoBuka = false;

                    function kirimSinkron(result) {
                        if (result && result.transaction_status) {
                            statusInput.value = result.transaction_status;
                        }
                        if (result && result.transaction_id) {
                            txInput.value = result.transaction_id;
                        }
                        form.submit();
                    }

                    function bukaSnap() {
                        if (typeof window.snap === 'undefined') return;
                        window.snap.pay(snapToken, {
                            onSuccess: function (result) { kirimSinkron(result); },
                            onPending: function (result) { kirimSinkron(result); },
                            onError: function () {},
                            onClose: function () {}
                        });
                    }

                    if (btn) {
                        btn.addEventListener('click', bukaSnap);
                    }

                    setTimeout(function () {
                        if (!sudahAutoBuka) {
                            sudahAutoBuka = true;
                            bukaSnap();
                        }
                    }, 300);
                });
            </script>
        @endpush
    @endif
@endsection