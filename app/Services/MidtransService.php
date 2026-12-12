<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public function buatSnapToken(Order $order, array $itemDetails = [], ?string $metodeDipilih = null): string
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi pada file .env.');
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $order->order_id,
                'gross_amount' => (int) $order->total_amount,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name ?: 'Pelanggan',
                'email'      => $order->customer_email ?: 'pelanggan@bungkusin.test',
                'phone'      => $order->customer_phone ?: '081234567890',
            ],
        ];

        if (! empty($itemDetails)) {
            $payload['item_details'] = $itemDetails;
        }

        $mapMetode = [
            'qris'       => ['other_qris', 'gopay'],
            'gopay'      => ['gopay'],
            'dana'       => ['dana'],
            'va-bca'     => ['bca_va'],
            'va-bri'     => ['bri_va'],
            'va-mandiri' => ['echannel'],
        ];

        if ($metodeDipilih && isset($mapMetode[$metodeDipilih])) {
            $payload['enabled_payments'] = $mapMetode[$metodeDipilih];
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(20)
            ->post(config('midtrans.snap_url'), $payload);

        if ($response->failed() || empty($response->json('token'))) {
            $pesan = $response->json('error_messages.0') ?? $response->body();
            throw new RuntimeException('Gagal membuat transaksi Midtrans Snap: '.$pesan);
        }

        return (string) $response->json('token');
    }

    public function cekStatusTransaksi(string $orderId): array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            return [];
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get(config('midtrans.api_base_url').'/'.$orderId.'/status');

        if ($response->failed()) {
            return [];
        }

        return $response->json() ?? [];
    }

    public function validasiSignature(array $notif): bool
    {
        $serverKey   = (string) config('midtrans.server_key');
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