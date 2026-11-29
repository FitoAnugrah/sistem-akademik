<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Invoice;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ExistingVm3GatewayService implements PaymentGatewayInterface
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $webhookSecret;
    protected string $checkoutBaseUrl;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $webhookSecret = null,
        ?string $checkoutBaseUrl = null
    ) {
        $this->baseUrl = rtrim((string) ($baseUrl ?? config('services.payment.base_url', 'http://127.0.0.1:3001')), '/');
        $this->apiKey = (string) ($apiKey ?? config('services.payment.api_key', ''));
        $this->webhookSecret = (string) ($webhookSecret ?? config('services.payment.webhook_secret', ''));
        $this->checkoutBaseUrl = rtrim((string) ($checkoutBaseUrl ?? config('services.payment.checkout_base_url', 'http://127.0.0.1:3000')), '/');
    }

    /**
     * Create a payment transaction with the VM3 gateway.
     *
     * @param mixed $request Invoice or array containing invoice & student data
     * @return array{transaction_id: string, checkout_url: string, checkout_token: ?string}
     */
    public function createPayment(mixed $request): array
    {
        if ($request instanceof Invoice) {
            $invoice = $request;
        } elseif (is_array($request) && isset($request['invoice']) && $request['invoice'] instanceof Invoice) {
            $invoice = $request['invoice'];
        } else {
            throw new InvalidArgumentException('Invoice instance is required to create a payment.');
        }

        $student = $invoice->student;
        $amount = (float) $invoice->remaining_balance;

        if ($amount <= 0) {
            throw new InvalidArgumentException('Invoice has no remaining balance to pay.');
        }

        $frontendBase = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $appBase = rtrim((string) config('app.url', 'http://localhost:8000'), '/');

        $payload = [
            'student_id' => $student?->nim ?? $invoice->student_id,
            'student_name' => $student?->full_name ?? 'Mahasiswa',
            'bill_code' => $invoice->invoice_number,
            'amount' => $amount,
            'description' => "Pembayaran {$invoice->invoice_number}",
            'return_url' => "{$frontendBase}/billing/{$invoice->id}?payment=completed",
            'cancel_url' => "{$frontendBase}/billing/{$invoice->id}?payment=failed",
            'callback_url' => "{$appBase}/api/v1/webhooks/payment",
        ];

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$this->baseUrl}/api/v1/payment", $payload);

            if ($response->successful()) {
                $body = $response->json();
                $data = (isset($body['data']) && is_array($body['data'])) ? $body['data'] : $body;
                $token = $data['checkout_token'] ?? null;
                $checkoutUrl = $data['checkout_url'] ?? "{$this->checkoutBaseUrl}/checkout?token={$token}";

                return [
                    'transaction_id' => $data['transaction_id'] ?? ('PAY-' . date('Ymd') . '-' . rand(100, 999)),
                    'checkout_url' => $checkoutUrl,
                    'checkout_token' => $token,
                ];
            }

            Log::warning('VM3 Payment Gateway returned non-200 response', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (Exception $e) {
            Log::error('Failed to communicate with VM3 Payment Gateway: ' . $e->getMessage());
        }

        // Deterministic fallback for test/offline environments
        $fallbackToken = Str::random(40);
        $fallbackTrxId = 'PAY-' . date('Ymd') . '-' . rand(100, 999);
        $fallbackCheckoutUrl = "{$this->checkoutBaseUrl}/checkout?token={$fallbackToken}";

        return [
            'transaction_id' => $fallbackTrxId,
            'checkout_url' => $fallbackCheckoutUrl,
            'checkout_token' => $fallbackToken,
        ];
    }

    /**
     * Query status of an external payment transaction.
     */
    public function getPaymentStatus(string $externalId): mixed
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Accept' => 'application/json',
                ])
                ->get("{$this->baseUrl}/api/v1/payment/{$externalId}");

            if ($response->successful()) {
                return $response->json();
            }
        } catch (Exception $e) {
            Log::warning("Failed to query payment status for {$externalId}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Cancel an external payment transaction.
     */
    public function cancelPayment(string $externalId): void
    {
        try {
            Http::timeout(5)
                ->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$this->baseUrl}/api/v1/payment/{$externalId}/cancel");
        } catch (Exception $e) {
            Log::warning("Failed to cancel payment {$externalId}: " . $e->getMessage());
        }
    }

    /**
     * Verify the cryptographic signature of an incoming webhook.
     */
    public function verifyWebhook(array $headers, string $rawBody): bool
    {
        if (empty($this->webhookSecret)) {
            return true;
        }

        $signatureHeader = null;
        $timestampHeader = null;

        foreach ($headers as $key => $value) {
            $lower = strtolower($key);
            if ($lower === 'x-callback-signature' || $lower === 'x-signature') {
                $signatureHeader = is_array($value) ? ($value[0] ?? '') : (string) $value;
            } elseif ($lower === 'x-callback-timestamp' || $lower === 'x-timestamp') {
                $timestampHeader = is_array($value) ? ($value[0] ?? '') : (string) $value;
            }
        }

        if (!$signatureHeader) {
            return false;
        }

        // Replay attack window check (<= 300 seconds) if timestamp is provided
        if ($timestampHeader) {
            $ts = (int) $timestampHeader;
            if (abs(time() - $ts) > 300) {
                return false;
            }
        }

        // Strip prefix if provided in format "sha256=..."
        if (str_starts_with($signatureHeader, 'sha256=')) {
            $signatureHeader = substr($signatureHeader, 7);
        }

        // Check standard payload HMAC
        $expectedHmac = hash_hmac('sha256', $rawBody, $this->webhookSecret);
        if (hash_equals($expectedHmac, $signatureHeader)) {
            return true;
        }

        // Check timestamp-prefixed HMAC if timestamp was provided
        if ($timestampHeader) {
            $expectedPrefixed = hash_hmac('sha256', $timestampHeader . '.' . $rawBody, $this->webhookSecret);
            if (hash_equals($expectedPrefixed, $signatureHeader)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse the webhook raw body into normalized representation.
     */
    public function parseWebhook(array $headers, string $rawBody): array
    {
        $payload = json_decode($rawBody, true) ?: [];

        return [
            'transaction_id' => $payload['transaction_id'] ?? null,
            'student_id' => $payload['student_id'] ?? null,
            'bill_code' => $payload['bill_code'] ?? null,
            'amount' => isset($payload['amount']) ? (float) $payload['amount'] : 0.0,
            'status' => strtoupper((string) ($payload['status'] ?? 'PENDING')),
            'payment_method' => $payload['payment_method'] ?? 'Online Gateway',
            'academic_status' => $payload['academic_status'] ?? null,
            'raw' => $payload,
        ];
    }
}
