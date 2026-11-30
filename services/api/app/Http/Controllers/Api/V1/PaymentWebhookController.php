<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGatewayInterface;
use App\Events\Billing\PaymentFailedEvent;
use App\Events\Billing\PaymentSettledEvent;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentGatewayInterface $paymentGateway,
        protected InvoiceService $invoiceService
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $headers = $request->headers->all();

        if (!$this->paymentGateway->verifyWebhook($headers, $rawBody)) {
            Log::warning('Payment webhook rejected: invalid signature', [
                'header_names' => array_keys($headers),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid signature.',
            ], 401);
        }

        $eventData = $this->paymentGateway->parseWebhook($headers, $rawBody);

        $transactionId = trim((string) ($eventData['transaction_id'] ?? ''));
        $billCode = trim((string) ($eventData['bill_code'] ?? ''));
        $amount = (float) ($eventData['amount'] ?? 0);
        $status = strtoupper(trim((string) ($eventData['status'] ?? '')));
        $paymentMethod = trim((string) ($eventData['payment_method'] ?? 'Online Gateway'));

        $allowedStatuses = ['SUCCESS', 'FAILED', 'CANCELLED', 'EXPIRED'];

        if (
            $transactionId === '' ||
            $billCode === '' ||
            !is_finite($amount) ||
            $amount <= 0 ||
            !in_array($status, $allowedStatuses, true)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or incomplete payment webhook payload.',
            ], 422);
        }

        // Derive the event ID from the signed body, not an unsigned header.
        $eventId = hash('sha256', $rawBody);

        return DB::transaction(function () use (
            $eventId,
            $transactionId,
            $billCode,
            $amount,
            $status,
            $paymentMethod,
            $eventData
        ): JsonResponse {
            $existingEvent = PaymentEvent::where('event_id', $eventId)
                ->lockForUpdate()
                ->first();

            if ($existingEvent && $existingEvent->status === PaymentEvent::STATUS_PROCESSED) {
                return response()->json([
                    'success' => true,
                    'message' => 'Event already processed.',
                    'transaction_id' => $transactionId,
                ], 200);
            }

            // A webhook must reference a transaction created by our own API.
            $transaction = PaymentTransaction::where(
                'external_transaction_id',
                $transactionId
            )->lockForUpdate()->first();

            if (!$transaction) {
                Log::warning('Payment webhook references unknown transaction', [
                    'transaction_id' => $transactionId,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment transaction not found.',
                ], 404);
            }

            $invoice = Invoice::whereKey($transaction->invoice_id)
                ->lockForUpdate()
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice for this transaction was not found.',
                ], 404);
            }

            // The bill code must belong to the exact local transaction.
            if ((string) $invoice->invoice_number !== $billCode) {
                Log::warning('Payment webhook invoice reference mismatch', [
                    'transaction_id' => $transactionId,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Invoice reference does not match transaction.',
                ], 422);
            }

            // The gateway amount must match the locally recorded transaction.
            if (abs((float) $transaction->amount - $amount) > 0.01) {
                Log::warning('Payment webhook transaction amount mismatch', [
                    'transaction_id' => $transactionId,
                    'received' => $amount,
                    'expected' => (float) $transaction->amount,
                ]);

                PaymentEvent::updateOrCreate(
                    ['event_id' => $eventId],
                    [
                        'external_transaction_id' => $transactionId,
                        'event_type' => 'payment.amount_mismatch',
                        'payload' => $eventData['raw'] ?? [],
                        'status' => PaymentEvent::STATUS_FAILED,
                        'processed_at' => now(),
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount does not match local transaction.',
                ], 422);
            }

            // Never downgrade or reapply a transaction already marked as paid.
            if ($transaction->status === PaymentTransaction::STATUS_PAID) {
                if ($invoice->status === Invoice::STATUS_PAID) {
                    PaymentEvent::updateOrCreate(
                        ['event_id' => $eventId],
                        [
                            'external_transaction_id' => $transactionId,
                            'event_type' => 'payment.duplicate',
                            'payload' => $eventData['raw'] ?? [],
                            'status' => PaymentEvent::STATUS_DUPLICATE,
                            'processed_at' => now(),
                        ]
                    );

                    return response()->json([
                        'success' => true,
                        'message' => 'Transaction has already been settled.',
                        'transaction_id' => $transactionId,
                    ], 200);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Transaction state requires manual reconciliation.',
                ], 409);
            }

            if (in_array($transaction->status, [
                PaymentTransaction::STATUS_FAILED,
                PaymentTransaction::STATUS_CANCELLED,
            ], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction is already closed and cannot be settled.',
                ], 409);
            }

            // Do not apply another payment to an invoice already settled elsewhere.
            if ($invoice->status === Invoice::STATUS_PAID) {
                PaymentEvent::updateOrCreate(
                    ['event_id' => $eventId],
                    [
                        'external_transaction_id' => $transactionId,
                        'event_type' => 'payment.duplicate',
                        'payload' => $eventData['raw'] ?? [],
                        'status' => PaymentEvent::STATUS_DUPLICATE,
                        'processed_at' => now(),
                    ]
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Invoice is already settled; this transaction was not applied.',
                    'invoice_number' => $invoice->invoice_number,
                ], 409);
            }

            if ($status === 'SUCCESS') {
                // The successful gateway amount must also equal the current invoice balance.
                $expectedBalance = (float) $invoice->remaining_balance;

                if (
                    $expectedBalance <= 0 ||
                    abs($amount - $expectedBalance) > 0.01
                ) {
                    Log::warning('Payment webhook invoice balance mismatch', [
                        'transaction_id' => $transactionId,
                        'received' => $amount,
                        'expected' => $expectedBalance,
                    ]);

                    PaymentEvent::updateOrCreate(
                        ['event_id' => $eventId],
                        [
                            'external_transaction_id' => $transactionId,
                            'event_type' => 'payment.balance_mismatch',
                            'payload' => $eventData['raw'] ?? [],
                            'status' => PaymentEvent::STATUS_FAILED,
                            'processed_at' => now(),
                        ]
                    );

                    return response()->json([
                        'success' => false,
                        'message' => 'Payment amount does not match invoice balance.',
                    ], 422);
                }

                $note = "Settled via VM3 Gateway (Trx ID: {$transactionId}, Method: {$paymentMethod})";

                $this->invoiceService->recordManualPayment(
                    $invoice,
                    $amount,
                    $note,
                    null
                );

                $transaction->update([
                    'status' => PaymentTransaction::STATUS_PAID,
                    'payment_method' => $paymentMethod,
                    'paid_at' => now(),
                ]);

                PaymentEvent::updateOrCreate(
                    ['event_id' => $eventId],
                    [
                        'external_transaction_id' => $transactionId,
                        'event_type' => 'payment.settled',
                        'payload' => $eventData['raw'] ?? [],
                        'status' => PaymentEvent::STATUS_PROCESSED,
                        'processed_at' => now(),
                    ]
                );

                event(new PaymentSettledEvent(
                    $invoice,
                    $transactionId,
                    $amount,
                    $paymentMethod
                ));

                return response()->json([
                    'success' => true,
                    'message' => 'Payment verified and invoice settled successfully.',
                    'invoice_number' => $invoice->invoice_number,
                    'transaction_id' => $transactionId,
                ], 200);
            }

            $newTransactionStatus = $status === 'FAILED'
                ? PaymentTransaction::STATUS_FAILED
                : PaymentTransaction::STATUS_CANCELLED;

            $transaction->update([
                'status' => $newTransactionStatus,
            ]);

            PaymentEvent::updateOrCreate(
                ['event_id' => $eventId],
                [
                    'external_transaction_id' => $transactionId,
                    'event_type' => 'payment.' . strtolower($status),
                    'payload' => $eventData['raw'] ?? [],
                    'status' => PaymentEvent::STATUS_PROCESSED,
                    'processed_at' => now(),
                ]
            );

            event(new PaymentFailedEvent(
                $invoice,
                $transactionId,
                "Gateway status: {$status}"
            ));

            return response()->json([
                'success' => true,
                'message' => "Payment failure recorded with status '{$status}'.",
                'transaction_id' => $transactionId,
            ], 200);
        });
    }
}
