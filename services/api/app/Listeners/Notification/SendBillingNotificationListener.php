<?php

namespace App\Listeners\Notification;

use App\DTOs\Notification\NotificationPayload;
use App\Events\Billing\InvoiceIssuedEvent;
use App\Events\Billing\PaymentFailedEvent;
use App\Events\Billing\PaymentSettledEvent;
use App\Models\Notification;
use App\Services\Notification\NotificationDispatcherService;
use Illuminate\Support\Facades\Log;

class SendBillingNotificationListener
{
    public function __construct(
        protected NotificationDispatcherService $dispatcher
    ) {}

    public function handleInvoiceIssued(InvoiceIssuedEvent $event): void
    {
        try {
            $invoice = $event->invoice;
            $invoice->loadMissing(['student.user']);

            $user = $invoice->student?->user;
            if (!$user) {
                return;
            }

            $formattedAmount = 'Rp ' . number_format($invoice->total_amount, 0, ',', '.');
            $idempotencyKey = "inv_issued_{$invoice->id}_{$user->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_BILLING,
                type: 'billing.invoice_issued',
                title: 'Tagihan Baru Diterbitkan',
                message: "Tagihan {$invoice->invoice_number} sebesar {$formattedAmount} telah diterbitkan dan menunggu pembayaran.",
                data: [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'amount'         => (float) $invoice->total_amount,
                ],
                actionUrl: "/billing/{$invoice->id}",
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($user, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send invoice issued notification: " . $e->getMessage(), [
                'invoice_id' => $event->invoice->id ?? null,
                'exception' => $e,
            ]);
        }
    }

    public function handlePaymentSettled(PaymentSettledEvent $event): void
    {
        try {
            $invoice = $event->invoice;
            $invoice->loadMissing(['student.user']);

            $user = $invoice->student?->user;
            if (!$user) {
                return;
            }

            $trxId = $event->transactionId ?? $invoice->id;
            $idempotencyKey = "payment_settled_{$trxId}_{$user->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_BILLING,
                type: 'billing.payment_settled',
                title: 'Pembayaran Berhasil',
                message: "Pembayaran tagihan {$invoice->invoice_number} berhasil diverifikasi. Status tagihan kini lunas.",
                data: [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'transaction_id' => $event->transactionId,
                ],
                actionUrl: "/billing/{$invoice->id}",
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($user, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send payment settled notification: " . $e->getMessage(), [
                'invoice_id' => $event->invoice->id ?? null,
                'exception' => $e,
            ]);
        }
    }

    public function handlePaymentFailed(PaymentFailedEvent $event): void
    {
        try {
            $invoice = $event->invoice;
            $invoice->loadMissing(['student.user']);

            $user = $invoice->student?->user;
            if (!$user) {
                return;
            }

            $trxId = $event->transactionId ?? $invoice->id;
            $idempotencyKey = "payment_failed_{$trxId}_{$user->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_BILLING,
                type: 'billing.payment_failed',
                title: 'Pembayaran Gagal / Kedaluwarsa',
                message: "Sesi pembayaran tagihan {$invoice->invoice_number} tidak berhasil atau telah kedaluwarsa. Anda dapat mengulangi proses pembayaran.",
                data: [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'transaction_id' => $event->transactionId,
                ],
                actionUrl: "/billing/{$invoice->id}",
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($user, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send payment failed notification: " . $e->getMessage(), [
                'invoice_id' => $event->invoice->id ?? null,
                'exception' => $e,
            ]);
        }
    }
}
