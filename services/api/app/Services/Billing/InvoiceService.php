<?php

namespace App\Services\Billing;

use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Generate a unique, human-readable invoice number.
     * Format: INV/{YYYYMM}/{5-DIGIT-SEQUENCE}
     */
    public function generateInvoiceNumber(?Carbon $date = null): string
    {
        $date = $date ?? now();
        $prefix = 'INV/' . $date->format('Ym') . '/';

        $latest = Invoice::where('invoice_number', 'like', "{$prefix}%")
            ->orderBy('invoice_number', 'desc')
            ->value('invoice_number');

        if ($latest) {
            $lastSeq = (int) substr($latest, strrpos($latest, '/') + 1);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new invoice with line items inside an atomic transaction.
     *
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $items
     * @param User|null $creator
     * @return Invoice
     */
    public function createInvoice(array $data, array $items, ?User $creator = null): Invoice
    {
        if (empty($items)) {
            throw new InvalidArgumentException('Invoice harus memiliki minimal 1 item tagihan.');
        }

        return DB::transaction(function () use ($data, $items, $creator) {
            $subtotal = 0.00;
            $preparedItems = [];

            foreach ($items as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = max(0.00, (float) ($item['unit_price'] ?? 0.00));
                $itemTotal = round($qty * $unitPrice, 2);

                $subtotal += $itemTotal;
                $preparedItems[] = [
                    'code' => $item['code'],
                    'description' => $item['description'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total' => $itemTotal,
                ];
            }

            $discount = max(0.00, (float) ($data['discount'] ?? 0.00));
            $total = max(0.00, round($subtotal - $discount, 2));
            $issuedAt = isset($data['issued_at']) ? Carbon::parse($data['issued_at']) : now();
            $dueAt = isset($data['due_at']) ? Carbon::parse($data['due_at']) : $issuedAt->copy()->addDays(30);

            if ($dueAt->lt($issuedAt)) {
                throw new InvalidArgumentException('Batas waktu pembayaran (due date) tidak boleh mendahului tanggal penerbitan.');
            }

            $invoiceNumber = $data['invoice_number'] ?? $this->generateInvoiceNumber($issuedAt);
            $status = $data['status'] ?? Invoice::STATUS_ISSUED;

            $invoice = Invoice::create([
                'student_id' => $data['student_id'],
                'invoice_number' => $invoiceNumber,
                'academic_period_id' => $data['academic_period_id'] ?? null,
                'issued_at' => $issuedAt,
                'due_at' => $dueAt,
                'status' => $status,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid_total' => 0.00,
                'currency' => $data['currency'] ?? 'IDR',
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator?->id,
            ]);

            foreach ($preparedItems as $itemAttributes) {
                $invoice->items()->create($itemAttributes);
            }

            $this->auditService->log(
                action: 'invoice.created',
                entityType: Invoice::class,
                entityId: $invoice->id,
                actorUserId: $creator?->id,
                oldValues: null,
                newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'student_id' => $invoice->student_id,
                    'total' => $invoice->total,
                    'status' => $invoice->status,
                ]
            );

            DB::afterCommit(fn () => event(new \App\Events\Billing\InvoiceIssuedEvent($invoice)));

            return $invoice->load(['items', 'academicPeriod', 'student']);
        });
    }

    /**
     * Update an invoice and optionally replace its line items.
     * Guards: Paid and cancelled invoices are strictly immutable.
     */
    public function updateInvoice(Invoice $invoice, array $data, ?array $items = null, ?User $updater = null): Invoice
    {
        if (in_array($invoice->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true)) {
            throw new InvalidArgumentException("Invoice dengan status '{$invoice->status}' tidak dapat diubah.");
        }

        return DB::transaction(function () use ($invoice, $data, $items, $updater) {
            $oldValues = $invoice->only(['status', 'subtotal', 'discount', 'total', 'due_at', 'notes']);

            if ($items !== null) {
                if (empty($items)) {
                    throw new InvalidArgumentException('Invoice harus memiliki minimal 1 item tagihan.');
                }

                $invoice->items()->delete();
                $subtotal = 0.00;

                foreach ($items as $item) {
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = max(0.00, (float) ($item['unit_price'] ?? 0.00));
                    $itemTotal = round($qty * $unitPrice, 2);

                    $subtotal += $itemTotal;
                    $invoice->items()->create([
                        'code' => $item['code'],
                        'description' => $item['description'],
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'total' => $itemTotal,
                    ]);
                }

                $discount = isset($data['discount']) ? max(0.00, (float) $data['discount']) : (float) $invoice->discount;
                $invoice->subtotal = $subtotal;
                $invoice->discount = $discount;
                $invoice->total = max(0.00, round($subtotal - $discount, 2));
            } elseif (isset($data['discount'])) {
                $discount = max(0.00, (float) $data['discount']);
                $invoice->discount = $discount;
                $invoice->total = max(0.00, round((float) $invoice->subtotal - $discount, 2));
            }

            if (isset($data['due_at'])) {
                $newDueAt = Carbon::parse($data['due_at']);
                if ($newDueAt->lt($invoice->issued_at)) {
                    throw new InvalidArgumentException('Batas waktu pembayaran tidak boleh mendahului tanggal penerbitan.');
                }
                $invoice->due_at = $newDueAt;
            }

            if (isset($data['status'])) {
                $invoice->status = $data['status'];
            }

            if (array_key_exists('notes', $data)) {
                $invoice->notes = $data['notes'];
            }

            $invoice->save();

            $this->auditService->log(
                action: 'invoice.updated',
                entityType: Invoice::class,
                entityId: $invoice->id,
                actorUserId: $updater?->id,
                oldValues: $oldValues,
                newValues: $invoice->only(['status', 'subtotal', 'discount', 'total', 'due_at', 'notes'])
            );

            return $invoice->load(['items', 'academicPeriod', 'student']);
        });
    }

    /**
     * Cancel an invoice with reason.
     * Guards: Paid invoices cannot be cancelled without refund authorization.
     */
    public function cancelInvoice(Invoice $invoice, string $reason, ?User $canceller = null): Invoice
    {
        if ($invoice->status === Invoice::STATUS_PAID) {
            throw new InvalidArgumentException('Invoice yang sudah lunas tidak dapat dibatalkan.');
        }

        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            return $invoice;
        }

        $oldStatus = $invoice->status;

        $invoice->update([
            'status' => Invoice::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        $this->auditService->log(
            action: 'invoice.cancelled',
            entityType: Invoice::class,
            entityId: $invoice->id,
            actorUserId: $canceller?->id,
            oldValues: ['status' => $oldStatus],
            newValues: [
                'status' => Invoice::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'cancelled_at' => now()->toIso8601String(),
            ]
        );

        return $invoice;
    }

    /**
     * Record a manual payment / settlement verification by Finance.
     *
     * @param Invoice $invoice
     * @param float $amount
     * @param string|null $note
     * @param User|null $financeUser
     * @return Invoice
     */
    public function recordManualPayment(Invoice $invoice, float $amount, ?string $note = null, ?User $financeUser = null): Invoice
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Jumlah pembayaran harus lebih besar dari 0.');
        }

        if (in_array($invoice->status, [Invoice::STATUS_CANCELLED, Invoice::STATUS_DRAFT], true)) {
            throw new InvalidArgumentException("Tidak dapat mencatat pembayaran untuk invoice berstatus '{$invoice->status}'.");
        }

        if ($invoice->status === Invoice::STATUS_PAID) {
            throw new InvalidArgumentException('Invoice ini sudah lunas.');
        }

        return DB::transaction(function () use ($invoice, $amount, $note, $financeUser) {
            $oldPaidTotal = (float) $invoice->paid_total;
            $newPaidTotal = round($oldPaidTotal + $amount, 2);

            $isFullyPaid = $newPaidTotal >= (float) $invoice->total;
            $newStatus = $isFullyPaid ? Invoice::STATUS_PAID : Invoice::STATUS_PARTIALLY_PAID;

            $invoice->update([
                'paid_total' => $newPaidTotal,
                'status' => $newStatus,
                'paid_at' => $isFullyPaid ? now() : $invoice->paid_at,
            ]);

            $this->auditService->log(
                action: 'invoice.payment_recorded',
                entityType: Invoice::class,
                entityId: $invoice->id,
                actorUserId: $financeUser?->id,
                oldValues: [
                    'paid_total' => $oldPaidTotal,
                    'status' => $invoice->getOriginal('status'),
                ],
                newValues: [
                    'payment_amount' => $amount,
                    'paid_total' => $newPaidTotal,
                    'status' => $newStatus,
                    'note' => $note,
                ]
            );

            return $invoice->fresh(['items', 'academicPeriod', 'student']);
        });
    }
}
