<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CancelInvoiceRequest;
use App\Http\Requests\Billing\RecordManualPaymentRequest;
use App\Http\Requests\Billing\StoreInvoiceRequest;
use App\Http\Requests\Billing\UpdateInvoiceRequest;
use App\Http\Resources\Billing\InvoiceResource;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use App\Http\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AdminInvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Aggregated financial summary across all invoices in the institution.
     * Uses database-level aggregation for accuracy regardless of pagination.
     */
    public function summary(): JsonResponse
    {
        $totalInvoices = Invoice::count();
        $paidCount = Invoice::where('status', Invoice::STATUS_PAID)->count();
        $unpaidCount = Invoice::whereIn('status', [
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_PARTIALLY_PAID,
            Invoice::STATUS_OVERDUE,
        ])
            ->whereRaw('total > paid_total')
            ->count();
        $overdueCount = Invoice::whereNotIn('status', [
            Invoice::STATUS_PAID,
            Invoice::STATUS_CANCELLED,
            Invoice::STATUS_DRAFT,
        ])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
        $draftCount = Invoice::where('status', Invoice::STATUS_DRAFT)->count();
        $cancelledCount = Invoice::where('status', Invoice::STATUS_CANCELLED)->count();

        $officialStatuses = [
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_PARTIALLY_PAID,
            Invoice::STATUS_PAID,
            Invoice::STATUS_OVERDUE,
        ];

        $totalBilledAmount = (float) Invoice::whereIn('status', $officialStatuses)->sum('total');
        $totalPaidAmount = (float) Invoice::whereIn('status', $officialStatuses)->sum('paid_total');
        $totalRemainingBalance = (float) Invoice::whereIn('status', [
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_PARTIALLY_PAID,
            Invoice::STATUS_OVERDUE,
        ])
            ->selectRaw('COALESCE(SUM(CASE WHEN total > paid_total THEN total - paid_total ELSE 0 END), 0) as balance')
            ->value('balance');

        return ApiResponse::success([
            'total_invoices' => $totalInvoices,
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount,
            'overdue_count' => $overdueCount,
            'draft_count' => $draftCount,
            'cancelled_count' => $cancelledCount,
            'total_billed_amount' => round($totalBilledAmount, 2),
            'total_paid_amount' => round($totalPaidAmount, 2),
            'total_remaining_balance' => round($totalRemainingBalance, 2),
        ], 'Ringkasan invoice administratif berhasil diambil.');
    }

    /**
     * List all invoices across the institution.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with(['items', 'academicPeriod', 'student.program'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->status($request->query('status'));
        }

        if ($request->filled('student_id')) {
            $query->forStudent($request->query('student_id'));
        }

        if ($request->filled('academic_period_id')) {
            $query->academicPeriod($request->query('academic_period_id'));
        }

        if ($request->filled('q')) {
            $search = '%' . trim($request->query('q')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', $search)
                  ->orWhereHas('student', function ($sq) use ($search) {
                      $sq->where('nim', 'like', $search)
                         ->orWhere('full_name', 'like', $search);
                  });
            });
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));
        $invoices = $query->paginate($perPage);

        $resourceCollection = InvoiceResource::collection($invoices)->response()->getData(true);

        return ApiResponse::success(
            $resourceCollection['data'],
            'Daftar invoice administratif berhasil diambil.',
            \Symfony\Component\HttpFoundation\Response::HTTP_OK,
            $resourceCollection['meta'] ?? []
        );
    }

    /**
     * View detailed invoice.
     */
    public function show(string $id): JsonResponse
    {
        $invoice = Invoice::with(['items', 'academicPeriod', 'student.program', 'creator'])->find($id);

        if (!$invoice) {
            return ApiResponse::error('Invoice tidak ditemukan.', 404);
        }

        return ApiResponse::success(new InvoiceResource($invoice), 'Detail invoice berhasil diambil.');
    }

    /**
     * Create a new invoice with items.
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->createInvoice(
                data: $request->validated(),
                items: $request->validated('items'),
                creator: $request->user()
            );

            return ApiResponse::created(
                new InvoiceResource($invoice),
                'Invoice berhasil dibuat dan diterbitkan.'
            );
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }

    /**
     * Update an invoice and optionally replace its line items.
     */
    public function update(UpdateInvoiceRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::error('Invoice tidak ditemukan.', 404);
        }

        try {
            $updated = $this->invoiceService->updateInvoice(
                invoice: $invoice,
                data: $request->validated(),
                items: $request->validated('items'),
                updater: $request->user()
            );

            return ApiResponse::success(new InvoiceResource($updated), 'Invoice berhasil diperbarui.');
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }

    /**
     * Cancel an invoice with reason.
     */
    public function cancel(CancelInvoiceRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::error('Invoice tidak ditemukan.', 404);
        }

        try {
            $cancelled = $this->invoiceService->cancelInvoice(
                invoice: $invoice,
                reason: $request->validated('reason'),
                canceller: $request->user()
            );

            return ApiResponse::success(new InvoiceResource($cancelled), 'Invoice berhasil dibatalkan.');
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }

    /**
     * Record a manual payment / settlement verification by Finance.
     */
    public function recordPayment(RecordManualPaymentRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::error('Invoice tidak ditemukan.', 404);
        }

        try {
            $paid = $this->invoiceService->recordManualPayment(
                invoice: $invoice,
                amount: (float) $request->validated('amount'),
                note: $request->validated('note'),
                financeUser: $request->user()
            );

            return ApiResponse::success(new InvoiceResource($paid), 'Pembayaran manual berhasil dicatat.');
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }
    }
}
