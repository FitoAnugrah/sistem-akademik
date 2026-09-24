<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGatewayInterface;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentGatewayInterface $paymentGateway,
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Handle incoming payment gateway webhooks.
     * Enforces HMAC signature verification, replay protection, and idempotency.
     */
    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $headers = $request->headers->all();

        // 1. Verify Cryptographic Signature
        if (!$this->paymentGateway->verifyWebhook($headers, $rawBody)) {
            Log::warning('Payment webhook rejected: invalid signature', [
                'headers' => $headers,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid signature.',
            ], 401);
        }

        // 2. Parse Normalized Event Data
        $eventData = $this->paymentGateway->parseWebhook($headers, $rawBody);
        $transactionId = $eventData['transaction_id'] ?? null;
        $billCode = $eventData['bill_code'] ?? null;
        $amount = (float) ($eventData['amount'] ?? 0.0);
        $status = strtoupper((string) ($eventData['status'] ?? 'PENDING'));
        $paymentMethod = $eventData['payment_method'] ?? 'Online Gateway';

        if (!$billCode) {
            return response()->json([
                'success' => false,
                'message' => 'Missing bill_code (invoice reference) in webhook payload.',
            ], 422);
        }

        // 3. Idempotency Check via PaymentEvent
        $eventId = $request->header('X-Event-Id') ?: ($transactionId ? "{$transactionId}_{$status}" : md5($rawBody));

        $existingEvent = PaymentEvent::where('event_id', $eventId)->first();
        if ($existingEvent && $existingEvent->status === PaymentEvent::STATUS_PROCESSED) {
            return response()->json([
                'success' => true,
                'message' => 'Event already processed (idempotent response).',
                'transaction_id' => $transactionId,
            ], 200);
        }

        // 4. Resolve Invoice
        $invoice = Invoice::where('invoice_number', $billCode)->first();
        if (!$invoice) {
            Log::warning("Payment webhook received for non-existent invoice: {$billCode}");

            return response()->json([
                'success' => false,
                'message' => "Invoice with reference '{$billCode}' not found.",
            ], 404);
        }

        // 5. If invoice is already paid, record event and respond OK
        if ($invoice->status === Invoice::STATUS_PAID) {
            PaymentEvent::updateOrCreate(
                ['event_id' => $eventId],
                [
                    'external_transaction_id' => $transactionId,
                    'event_type' => 'payment.' . strtolower($status),
                    'payload' => $eventData['raw'],
                    'status' => PaymentEvent::STATUS_PROCESSED,
                    'processed_at' => now(),
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Invoice is already settled.',
                'invoice_number' => $invoice->invoice_number,
            ], 200);
        }

        // 6. Handle Payment Status
        if ($status === 'SUCCESS') {
            // Strict amount verification against invoice remaining balance
            $expectedAmount = (float) $invoice->remaining_balance;
            if (abs($amount - $expectedAmount) > 0.01) {
                Log::warning("Payment webhook amount mismatch for invoice {$invoice->invoice_number}", [
                    'received' => $amount,
                    'expected' => $expectedAmount,
                ]);

                PaymentEvent::updateOrCreate(
                    ['event_id' => $eventId],
                    [
                        'external_transaction_id' => $transactionId,
                        'event_type' => 'payment.mismatch',
                        'payload' => $eventData['raw'],
                        'status' => PaymentEvent::STATUS_FAILED,
                        'processed_at' => now(),
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' => "Amount mismatch: received {$amount}, expected {$expectedAmount}.",
                ], 422);
            }

            // Settle invoice via authoritative InvoiceService
            $note = "Settled via VM3 Gateway (Trx ID: {$transactionId}, Method: {$paymentMethod})";
            $this->invoiceService->recordManualPayment($invoice, $amount, $note, null);

            // Update local PaymentTransaction reference
            PaymentTransaction::where('invoice_id', $invoice->id)
                ->where(function ($q) use ($transactionId) {
                    $q->where('external_transaction_id', $transactionId)
                      ->orWhereNull('external_transaction_id');
                })
                ->latest()
                ->first()
                ?->update([
                    'status' => PaymentTransaction::STATUS_PAID,
                    'payment_method' => $paymentMethod,
                    'external_transaction_id' => $transactionId,
                    'paid_at' => now(),
                ]);

            // Mark event as processed
            PaymentEvent::updateOrCreate(
                ['event_id' => $eventId],
                [
                    'external_transaction_id' => $transactionId,
                    'event_type' => 'payment.settled',
                    'payload' => $eventData['raw'],
                    'status' => PaymentEvent::STATUS_PROCESSED,
                    'processed_at' => now(),
                ]
            );

            event(new \App\Events\Billing\PaymentSettledEvent($invoice, $transactionId, $amount, $paymentMethod));

            return response()->json([
                'success' => true,
                'message' => 'Payment verified and invoice settled successfully.',
                'invoice_number' => $invoice->invoice_number,
                'transaction_id' => $transactionId,
            ], 200);
        }

        // For FAILED, CANCELLED, or EXPIRED statuses
        PaymentTransaction::where('invoice_id', $invoice->id)
            ->where('external_transaction_id', $transactionId)
            ->update(['status' => PaymentTransaction::STATUS_FAILED]);

        PaymentEvent::updateOrCreate(
            ['event_id' => $eventId],
            [
                'external_transaction_id' => $transactionId,
                'event_type' => 'payment.' . strtolower($status),
                'payload' => $eventData['raw'],
                'status' => PaymentEvent::STATUS_PROCESSED,
                'processed_at' => now(),
            ]
        );

        event(new \App\Events\Billing\PaymentFailedEvent($invoice, $transactionId, "Gateway status: {$status}"));

        return response()->json([
            'success' => true,
            'message' => "Payment failure recorded with status '{$status}'.",
            'transaction_id' => $transactionId,
        ], 200);
    }
}
