<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackClient
{
    protected string $baseUrl;
    protected string $secretKey;

    public function __construct()
    {
        $this->baseUrl = config('payments.paystack.base_url');
        $this->secretKey = config('payments.paystack.secret_key');
    }

    public function ensureConfigured(): void
    {
        abort_if(trim($this->secretKey) === '', 503, 'Paystack non configuré.');
        if (!app()->environment('testing')) {
            $prefix = config('payments.paystack.test_mode') ? 'sk_test_' : 'sk_live_';
            abort_unless(str_starts_with($this->secretKey, $prefix)
                && $this->baseUrl === 'https://api.paystack.co', 503, 'Configuration Paystack invalide.');
        }
    }

    public function refund(string $reference): void
    {
        $response = Http::withToken($this->secretKey)->timeout(15)
            ->post($this->baseUrl.'/refund', ['transaction' => $reference]);
        if (!$response->successful() || $response->json('status') !== true) {
            throw new \RuntimeException('Refund requires reconciliation');
        }
    }

    public function initializeTransaction(array $payload): array
    {
        $response = Http::withToken($this->secretKey)->timeout(15)
            ->post($this->baseUrl . '/transaction/initialize', $payload);
        if (!$response->successful()) {
            throw new \RuntimeException('Failed to initialize Paystack transaction');
        }
        return $response->json('data');
    }

    public function verifyTransaction(string $reference): array
    {
        $response = Http::withToken($this->secretKey)->timeout(15)
            ->get($this->baseUrl . '/transaction/verify/' . $reference);
        if (!$response->successful()) {
            throw new \RuntimeException('Failed to verify Paystack transaction');
        }
        return $response->json('data');
    }

    public static function verifySignature(string $payload, ?string $signature): bool
    {
        if (!$signature || !trim((string) config('payments.paystack.secret_key'))) return false;
        $computed = hash_hmac('sha512', $payload, config('payments.paystack.secret_key'));
        return hash_equals($computed, $signature);
    }
}
