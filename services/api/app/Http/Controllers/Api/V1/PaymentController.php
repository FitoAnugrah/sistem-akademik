<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGatewayInterface;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentGatewayInterface $paymentGateway,
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Initiate an online gateway payment for an invoice.
     * Enforces student ownership and invoice payable status.
     */
    public function initiate(Request $request, string $id): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $invoice = Invoice::with('student')->find($id);

        if (!$invoice) {
            return ApiResponse::error('Tagihan tidak ditemukan.', 404);
        }

        // Strict IDOR protection
        if ($invoice->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk membayar tagihan ini.', 403);
        }

        // Must not be draft
        if ($invoice->status === Invoice::STATUS_DRAFT) {
            return ApiResponse::error('Tagihan belum diterbitkan.', 422);
        }

        // Must be payable
        if (!$invoice->isPayable()) {
            if ($invoice->status === Invoice::STATUS_PAID) {
                return ApiResponse::error('Tagihan ini sudah lunas.', 422);
            }
            if ($invoice->status === Invoice::STATUS_CANCELLED) {
                return ApiResponse::error('Tagihan ini telah dibatalkan.', 422);
            }

            return ApiResponse::error('Tagihan tidak dalam status yang dapat dibayar.', 422);
        }

        // Request payment from VM3 Gateway
        $gatewayResult = $this->paymentGateway->createPayment($invoice);

        // Record local integration reference
        $transaction = PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'external_transaction_id' => $gatewayResult['transaction_id'],
            'checkout_token' => $gatewayResult['checkout_token'] ?? null,
            'amount' => $invoice->remaining_balance,
            'currency' => $invoice->currency,
            'status' => PaymentTransaction::STATUS_PENDING,
            'checkout_url' => $gatewayResult['checkout_url'],
            'payload' => $gatewayResult,
        ]);

        return ApiResponse::success([
            'transaction_id' => $transaction->external_transaction_id,
            'checkout_token' => $transaction->checkout_token,
            'checkout_url' => $transaction->checkout_url,
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'amount' => (float) $invoice->remaining_balance,
            'formatted_amount' => 'Rp ' . number_format($invoice->remaining_balance, 0, ',', '.'),
            'currency' => $invoice->currency,
        ], 'Sesi pembayaran gateway berhasil diinisiasi.');
    }

    /**
     * Query status of a payment transaction.
     * Enforces student ownership check.
     */
    public function status(Request $request, string $transactionId): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $transaction = PaymentTransaction::with('invoice')
            ->where('external_transaction_id', $transactionId)
            ->first();

        if (!$transaction) {
            return ApiResponse::error('Transaksi pembayaran tidak ditemukan.', 404);
        }

        // IDOR check: invoice must belong to student
        if ($transaction->invoice && $transaction->invoice->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk melihat status transaksi ini.', 403);
        }

        // If transaction is still pending, query gateway and settle invoice if paid
        if ($transaction->status === PaymentTransaction::STATUS_PENDING) {
            $gatewayStatus = $this->paymentGateway->getPaymentStatus($transactionId);
            if ($gatewayStatus) {
                $statusStr = strtoupper($gatewayStatus['status'] ?? $gatewayStatus['data']['status'] ?? '');
                if ($statusStr === 'SUCCESS' || $statusStr === 'PAID') {
                    DB::transaction(function () use ($transaction) {
                        $lockedTx = PaymentTransaction::where('id', $transaction->id)->lockForUpdate()->first();
                        if ($lockedTx && $lockedTx->status === PaymentTransaction::STATUS_PENDING) {
                            $lockedTx->update([
                                'status' => PaymentTransaction::STATUS_PAID,
                                'paid_at' => now(),
                            ]);
                        }

                        $invoice = $lockedTx?->invoice()->lockForUpdate()->first();
                        if ($invoice && $invoice->status !== Invoice::STATUS_PAID && (float) $invoice->remaining_balance > 0) {
                            $payAmount = min((float) $lockedTx->amount, (float) $invoice->remaining_balance);
                            $this->invoiceService->recordManualPayment(
                                invoice: $invoice,
                                amount: $payAmount,
                                note: "Pembayaran otomatis via Gateway (Ref: {$lockedTx->external_transaction_id})"
                            );
                        }
                    });
                    $transaction->refresh()->load('invoice');
                }
            }
        }

        return ApiResponse::success([
            'transaction_id' => $transaction->external_transaction_id,
            'status' => $transaction->status,
            'amount' => (float) $transaction->amount,
            'currency' => $transaction->currency,
            'invoice_id' => $transaction->invoice_id,
            'invoice_status' => $transaction->invoice?->status,
            'paid_at' => $transaction->paid_at?->toISOString(),
            'created_at' => $transaction->created_at?->toISOString(),
        ], 'Status transaksi pembayaran berhasil dimuat.');
    }
}
