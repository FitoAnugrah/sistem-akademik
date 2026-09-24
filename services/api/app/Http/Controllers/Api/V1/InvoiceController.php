<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Billing\InvoiceItemResource;
use App\Http\Resources\Billing\InvoiceResource;
use App\Models\AcademicPeriod;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * List authenticated student's invoices.
     * Enforces student ownership: only invoices belonging to the student are returned.
     * Draft invoices are strictly excluded.
     */
    public function index(Request $request): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $query = Invoice::with(['items', 'academicPeriod'])
            ->forStudent($student->id)
            ->visibleToStudent()
            ->orderBy('issued_at', 'desc');

        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === 'overdue') {
                $query->where(function ($q) {
                    $q->where('status', Invoice::STATUS_OVERDUE)
                      ->orWhere(function ($sub) {
                          $sub->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
                              ->where('due_at', '<', now());
                      });
                });
            } else {
                $query->status($status);
            }
        }

        if ($request->filled('academic_period_id')) {
            $query->academicPeriod($request->query('academic_period_id'));
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $invoices = $query->paginate($perPage);

        // Summary calculations for the student
        $allStudentInvoices = Invoice::forStudent($student->id)->visibleToStudent()->get();
        $totalUnpaid = 0.00;
        $totalPaid = 0.00;
        $overdueCount = 0;

        foreach ($allStudentInvoices as $inv) {
            if ($inv->status === Invoice::STATUS_PAID) {
                $totalPaid += (float) $inv->total;
            } elseif ($inv->isPayable()) {
                $totalUnpaid += $inv->remaining_balance;
                if ($inv->isOverdue()) {
                    $overdueCount++;
                }
            }
        }

        $resourceCollection = InvoiceResource::collection($invoices)->response()->getData(true);

        $mergedMeta = array_merge(
            $resourceCollection['meta'] ?? [],
            [
                'total_unpaid' => $totalUnpaid,
                'total_paid' => $totalPaid,
                'formatted_total_unpaid' => 'Rp ' . number_format($totalUnpaid, 0, ',', '.'),
                'formatted_total_paid' => 'Rp ' . number_format($totalPaid, 0, ',', '.'),
                'overdue_count' => $overdueCount,
            ]
        );

        return ApiResponse::success(
            $resourceCollection['data'],
            'Daftar tagihan berhasil diambil.',
            \Symfony\Component\HttpFoundation\Response::HTTP_OK,
            $mergedMeta
        );
    }

    /**
     * Show detailed invoice by ID.
     * Strictly enforces IDOR prevention: returns 403 if invoice belongs to another student.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $invoice = Invoice::with(['items', 'academicPeriod', 'student.program'])->find($id);

        if (!$invoice) {
            return ApiResponse::error('Tagihan tidak ditemukan.', 404);
        }

        // Strict IDOR prevention
        if ($invoice->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk mengakses tagihan ini.', 403);
        }

        // Draft invoices are hidden from students
        if ($invoice->status === Invoice::STATUS_DRAFT) {
            return ApiResponse::error('Tagihan belum diterbitkan.', 403);
        }

        return ApiResponse::success(new InvoiceResource($invoice), 'Detail tagihan berhasil diambil.');
    }

    /**
     * List items of a specific invoice.
     * Strictly enforces IDOR prevention.
     */
    public function items(Request $request, string $id): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $invoice = Invoice::with('items')->find($id);

        if (!$invoice) {
            return ApiResponse::error('Tagihan tidak ditemukan.', 404);
        }

        // Strict IDOR prevention
        if ($invoice->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk mengakses rincian tagihan ini.', 403);
        }

        if ($invoice->status === Invoice::STATUS_DRAFT) {
            return ApiResponse::error('Tagihan belum diterbitkan.', 403);
        }

        return ApiResponse::success(
            InvoiceItemResource::collection($invoice->items),
            'Rincian item tagihan berhasil diambil.'
        );
    }
}
