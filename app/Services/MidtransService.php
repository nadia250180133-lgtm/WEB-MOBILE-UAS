<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    protected string $serverKey;
    protected bool $isProduction;

    public function __construct()
    {
        $this->serverKey = (string) config('services.midtrans.server_key', '');
        $this->isProduction = (bool) config('services.midtrans.is_production', false);
    }

    public function isConfigured(): bool
    {
        return trim($this->serverKey) !== '';
    }

    public function snapBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';
    }

    public function apiBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /**
     * Buat transaksi Midtrans Snap untuk pembayaran otomatis (Top Up / VA / QRIS).
     */
    public function createSnapTransaction(array $params): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'success' => false,
                'message' => 'MIDTRANS_SERVER_KEY belum dikonfigurasi di .env Laravel.',
            ];
        }

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->snapBaseUrl() . '/transactions', $params);

            $json = $response->json() ?? [];

            if ($response->successful() && !empty($json['token'])) {
                return [
                    'configured' => true,
                    'success' => true,
                    'token' => $json['token'],
                    'redirect_url' => $json['redirect_url'] ?? '',
                    'raw' => $json,
                ];
            }

            Log::warning('Midtrans Snap error', ['status' => $response->status(), 'body' => $json]);

            return [
                'configured' => true,
                'success' => false,
                'message' => $json['error_messages'][0] ?? ($json['status_message'] ?? 'Gagal membuat transaksi Midtrans.'),
                'raw' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap exception: ' . $e->getMessage());
            return [
                'configured' => true,
                'success' => false,
                'message' => 'Koneksi ke Midtrans gagal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cek status transaksi langsung ke Midtrans Core API.
     */
    public function getTransactionStatus(string $orderId): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'success' => false,
                'message' => 'MIDTRANS_SERVER_KEY belum dikonfigurasi.',
            ];
        }

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->timeout(12)
                ->get($this->apiBaseUrl() . '/' . urlencode($orderId) . '/status');

            $json = $response->json() ?? [];

            return [
                'configured' => true,
                'success' => $response->successful(),
                'transaction_status' => $json['transaction_status'] ?? null,
                'fraud_status' => $json['fraud_status'] ?? null,
                'payment_type' => $json['payment_type'] ?? null,
                'raw' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Midtrans status check exception: ' . $e->getMessage());
            return [
                'configured' => true,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verifikasi signature_key webhook Midtrans (SHA-512).
     */
    public function verifyWebhookSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);
        return hash_equals($expected, $signatureKey);
    }
}
