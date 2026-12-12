@extends('layouts.app')
@section('title', 'Pembayaran Midtrans')

@push('scripts')
    @if (!empty(config('midtrans.snap_js_url')) && !empty(config('midtrans.client_key')))
        <script src="{{ config('midtrans.snap_js_url') }}"
                data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $labelStatus = [
            'pending'     => 'Menunggu Pembayaran',
            'lunas'       => 'Lunas (Tiket Aktif)',
            'aktif'       => 'Aktif (Tiket Siap Digunakan)',
            'selesai'     => 'Selesai Diambil',
            'kedaluwarsa' => 'Kedaluwarsa',
            'dibatalkan'  => 'Dibatalkan',
        ];
    @endphp

    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-stone-900 sm:text-3xl">Pembayaran Pesanan</h1>
            <p class="text-sm text-stone-500">Selesaikan pembayaran melalui popup Midtrans Snap untuk mengaktifkan tiket pick-up.</p>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        <div id="snap-status-banner" class="hidden rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"></div>

        <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-stone-400">Order ID</p>
                    <p class="mt-0.5 font-mono text-xl font-bold text-stone-900">{{ $order->order_id }}</p>
                </div>
                <span class="rounded-full bg-orange-50 px-3.5 py-1 text-xs font-bold text-orange-700">
                    {{ $labelStatus[$order->status] ?? ucfirst($order->status) }}
                </span>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm text-stone-700">
                <div class="flex justify-between gap-2">
                    <dt class="text-stone-500">Pelanggan</dt>
                    <dd class="font-semibold text-stone-900">{{ $order->customer_name }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-stone-500">Metode Pilihan</dt>
                    <dd class="font-semibold text-stone-900">{{ $order->payment_method ?: 'Midtrans Snap' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-stone-500">Subtotal</dt>
                    <dd class="font-medium text-stone-900">{{ $rp($order->subtotal) }}</dd>
                </div>
                @if ($order->discount_amount > 0)
                    <div class="flex justify-between gap-2 text-emerald-700">
                        <dt>Potongan Voucher</dt>
                        <dd class="font-semibold">-{{ $rp($order->discount_amount) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-2 border-t border-stone-100 pt-3 text-base font-bold text-stone-900">
                    <dt>Total Pembayaran</dt>
                    <dd class="text-xl text-orange-600 tabular-nums">{{ $rp($order->total_amount) }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if ($order->status === 'pending' && $order->snap_token)
                    <button type="button"
                            id="btn-bayar-snap"
                            class="rounded-full bg-orange-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                        Bayar via Midtrans Snap
                    </button>
                @endif

                <form action="{{ route('pembayaran.sinkron', $order->order_id) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="rounded-full border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-600">
                        Cek / Sinkron Status
                    </button>
                </form>

                @if ($order->status === 'pending')
                    <form action="{{ route('pembayaran.sinkron', $order->order_id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status_midtrans" value="settlement">
                        <button type="submit"
                                class="rounded-full border border-emerald-200 bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100">
                            Konfirmasi Bayar (Aktifkan Tiket)
                        </button>
                    </form>
                @endif

                <a href="{{ route('tiket.index') }}"
                   class="rounded-full border border-stone-200 bg-stone-50 px-5 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-100">
                    Lihat Tiket Saya
                </a>
            </div>
        </div>
    </div>

    @if ($order->status === 'pending' && $order->snap_token)
        <script>
            (() => {
                const snapToken = @json($order->snap_token);
                const sinkronUrl = @json(route('pembayaran.sinkron', $order->order_id));
                const tiketUrl = @json(route('tiket.index'));
                const csrfToken = @json(csrf_token());
                const banner = document.getElementById('snap-status-banner');
                let sedangSinkron = false;

                const tampilBanner = (pesan) => {
                    if (!banner) return;
                    banner.textContent = pesan;
                    banner.classList.remove('hidden');
                };

                const kirimSinkron = async (statusMidtrans, transactionId = null, tujuanUrl = null) => {
                    if (sedangSinkron) return;
                    sedangSinkron = true;
                    tampilBanner('Menyinkronkan status pembayaran dan mengaktifkan tiket...');

                    try {
                        const res = await fetch(sinkronUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                status_midtrans: statusMidtrans,
                                transaction_id: transactionId,
                            }),
                        });

                        if (res.ok) {
                            const data = await res.json();
                            if (data && data.ok) {
                                window.location.href = data.redirect || tiketUrl;
                                return;
                            }
                        }
                    } catch (_) {}

                    window.location.href = tujuanUrl || tiketUrl;
                };

                const bukaSnap = () => {
                    if (typeof window.snap === 'undefined') {
                        tampilBanner('Script Midtrans Snap belum termuat. Anda dapat klik "Konfirmasi Bayar (Aktifkan Tiket)" atau muat ulang halaman.');
                        return;
                    }

                    window.snap.pay(snapToken, {
                        onSuccess: (result) => {
                            const txStatus = (result && result.transaction_status) ? result.transaction_status : 'settlement';
                            const txId = (result && result.transaction_id) ? result.transaction_id : null;
                            kirimSinkron(txStatus, txId, tiketUrl);
                        },
                        onPending: (result) => {
                            const txStatus = (result && result.transaction_status) ? result.transaction_status : 'pending';
                            const txId = (result && result.transaction_id) ? result.transaction_id : null;
                            kirimSinkron(txStatus, txId, window.location.href);
                        },
                        onError: (result) => {
                            const txStatus = (result && result.transaction_status) ? result.transaction_status : 'deny';
                            kirimSinkron(txStatus, null, window.location.href);
                        },
                        onClose: () => {
                            sedangSinkron = false;
                            tampilBanner('Popup pembayaran ditutup. Jika sudah membayar, klik "Cek / Sinkron Status" atau "Konfirmasi Bayar (Aktifkan Tiket)".');
                        },
                    });
                };

                document.getElementById('btn-bayar-snap')?.addEventListener('click', () => {
                    sedangSinkron = false;
                    bukaSnap();
                });

                window.addEventListener('load', () => {
                    setTimeout(bukaSnap, 350);
                });
            })();
        </script>
    @endif
@endsection