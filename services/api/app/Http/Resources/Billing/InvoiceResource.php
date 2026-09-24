<?php

namespace App\Http\Resources\Billing;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $remainingBalance = (float) $this->remaining_balance;
        $total = (float) $this->total;
        $paidTotal = (float) $this->paid_total;
        $subtotal = (float) $this->subtotal;
        $discount = (float) $this->discount;

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'student_id' => $this->student_id,
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student?->id,
                    'nim' => $this->student?->nim,
                    'full_name' => $this->student?->full_name,
                    'program_name' => $this->student?->program?->name,
                ];
            }),
            'academic_period_id' => $this->academic_period_id,
            'academic_period' => $this->whenLoaded('academicPeriod', function () {
                return $this->academicPeriod ? [
                    'id' => $this->academicPeriod->id,
                    'code' => $this->academicPeriod->code,
                    'name' => $this->academicPeriod->name,
                    'year' => (string) $this->academicPeriod->year,
                    'term' => (string) $this->academicPeriod->term,
                ] : null;
            }),
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'paid_total' => $paidTotal,
            'remaining_balance' => $remainingBalance,
            'formatted_subtotal' => 'Rp ' . number_format($subtotal, 0, ',', '.'),
            'formatted_discount' => 'Rp ' . number_format($discount, 0, ',', '.'),
            'formatted_total' => 'Rp ' . number_format($total, 0, ',', '.'),
            'formatted_paid_total' => 'Rp ' . number_format($paidTotal, 0, ',', '.'),
            'formatted_remaining_balance' => 'Rp ' . number_format($remainingBalance, 0, ',', '.'),
            'currency' => $this->currency ?? 'IDR',
            'notes' => $this->notes,
            'issued_at' => $this->issued_at?->toISOString(),
            'due_at' => $this->due_at?->toISOString(),
            'paid_at' => $this->paid_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancellation_reason' => $this->cancellation_reason,
            'is_overdue' => $this->isOverdue(),
            'is_payable' => $this->isPayable(),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->items_count ?? $this->items?->count(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
