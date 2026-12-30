<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    private const PAYMENT_MAP = [
        'qris'       => ['qris'],
        'gopay'      => ['gopay'],
        'dana'       => ['dana', 'shopeepay'],
        'va-bca'     => ['bca_va'],
        'va-bri'     => ['bri_va'],
        'va-mandiri' => ['echannel'],
    ];

    public function buatSnapToken(
        Order $order,
        array $itemDetails = [],
        ?string $metodeDipilih = null,
        ?string $overrideOrderId = null,
        bool $allowAllPayments = false
    ): string {
        $serverKey = trim((string) config('midtrans.server_key'));
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi pada file .env.');
        }

        $isProduction = filter_var(config('midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        $snapUrl = (string) (config('midtrans.snap_url')
            ?: ($isProduction
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions'));

        $grossAmount = max(1, (int) round((float) $order->total_amount));
        $orderId = trim((string) ($overrideOrderId ?: $order->order_id));

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name ?: 'Pelanggan',
                'email'      => $order->customer_email ?: 'pelanggan@bungkusin.test',
                'phone'      => $order->customer_phone ?: '081234567890',
            ],
        ];

        if (! empty($itemDetails)) {
            $totalItems = 0;
            foreach ($itemDetails as $item) {
                $totalItems += ((int) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
            }

            if ($totalItems === $grossAmount) {
                $payload['item_details'] = $itemDetails;
            }
        }

        $metodeKey = $metodeDipilih ? strtolower(trim($metodeDipilih)) : null;

        if (! $allowAllPayments && $metodeKey && isset(self::PAYMENT_MAP[$metodeKey])) {
            $payload['enabled_payments'] = self::PAYMENT_MAP[$metodeKey];
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(20)
            ->post($snapUrl, $payload);

        if ($response->failed() || empty($response->json('token'))) {
            $pesan = $response->json('error_messages.0') ?? $response->body();

            // Jika channel spesifik ditolak oleh konfigurasi merchant Midtrans, coba ulang tanpa membatasi enabled_payments
            if (! $allowAllPayments && isset($payload['enabled_payments'])) {
                unset($payload['enabled_payments']);

                $retry = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(20)
                    ->post($snapUrl, $payload);

                if ($retry->successful() && ! empty($retry->json('token'))) {
                    return (string) $retry->json('token');
                }

                $pesan = $retry->json('error_messages.0') ?? $retry->body() ?: $pesan;
            }

            throw new RuntimeException('Gagal membuat transaksi Midtrans Snap: '.$pesan);
        }

        return (string) $response->json('token');
    }

    public function cekStatusTransaksi(string $orderId): array
    {
        $serverKey = trim((string) config('midtrans.server_key'));
        $cleanOrderId = trim($orderId);

        if ($serverKey === '' || $cleanOrderId === '') {
            return [];
        }

        $isProduction = filter_var(config('midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        $apiBaseUrl = (string) (config('midtrans.api_base_url')
            ?: ($isProduction
                ? 'https://api.midtrans.com/v2'
                : 'https://api.sandbox.midtrans.com/v2'));

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get(rtrim($apiBaseUrl, '/').'/'.$cleanOrderId.'/status');

        if ($response->failed()) {
            return [];
        }

        return $response->json() ?? [];
    }

    public function validasiSignature(array $notif): bool
    {
        $serverKey   = trim((string) config('midtrans.server_key'));
        $orderId     = (string) ($notif['order_id'] ?? '');
        $statusCode  = (string) ($notif['status_code'] ?? '');
        $grossAmount = (string) ($notif['gross_amount'] ?? '');
        $signature   = (string) ($notif['signature_key'] ?? '');

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }

    public function pemetaanStatus(string $transactionStatus, ?string $fraudStatus = null): string
    {
        return match (strtolower(trim($transactionStatus))) {
            'capture'                       => ($fraudStatus === 'challenge') ? 'pending' : 'lunas',
            'settlement', 'success', 'lunas',
            'aktif', 'paid'                 => 'lunas',
            'pending'                       => 'pending',
            'expire', 'expired',
            'kedaluwarsa'                   => 'kedaluwarsa',
            'cancel', 'deny', 'failure',
            'dibatalkan'                    => 'dibatalkan',
            default                         => 'pending',
        };
    }
}