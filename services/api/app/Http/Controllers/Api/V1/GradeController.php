<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Grades\GradeSummaryResource;
use App\Http\Resources\Grades\KhsResource;
use App\Models\AcademicPeriod;
use App\Services\Academic\GpaCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GradeController extends Controller
{
    public function __construct(
        protected GpaCalculationService $gpaService
    ) {}

    /**
     * Resolve the authenticated student profile or throw consistent 404 domain error.
     */
    protected function resolveStudent(Request $request): \App\Models\Student
    {
        $student = $request->user()?->student;
        if (!$student) {
            throw new \App\Exceptions\GradeValidationException(
                errorCode: 'STUDENT_NOT_FOUND',
                message: 'Profil mahasiswa tidak ditemukan untuk akun ini.',
                details: [],
                statusCode: 404
            );
        }

        return $student;
    }

    /**
     * Get student's published grades (KHS) for a specific academic period.
     */
    public function index(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $periodId = $request->query('academic_period_id');
        $period = $periodId
            ? AcademicPeriod::findOrFail($periodId)
            : AcademicPeriod::where('status', 'active')->first() ?? AcademicPeriod::orderByDesc('year')->orderByDesc('term')->first();

        if (!$period) {
            return ApiResponse::error('Periode akademik tidak ditemukan.', 404, 'PERIOD_NOT_FOUND');
        }

        $khsData = $this->gpaService->calculateIps($student, $period);

        return ApiResponse::success(
            new KhsResource($khsData),
            'Data Kartu Hasil Studi (KHS) berhasil diambil.'
        );
    }

    /**
     * Get student's cumulative academic performance summary (IPK, SKS, and IPS history).
     */
    public function summary(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $summaryData = $this->gpaService->calculateIpk($student);

        return ApiResponse::success(
            new GradeSummaryResource($summaryData),
            'Ringkasan akademik kumulatif berhasil diambil.'
        );
    }

    /**
     * Stream or download printable PDF KHS for the student.
     */
    public function downloadKhs(Request $request, string $periodId): Response
    {
        $student = $this->resolveStudent($request);

        $student->load(['program.faculty']);
        $period = AcademicPeriod::findOrFail($periodId);

        $ipsData = $this->gpaService->calculateIps($student, $period);
        $ipkData = $this->gpaService->calculateIpk($student);

        $pdf = Pdf::loadView('pdf.khs', [
            'student' => $student,
            'period' => $period,
            'grades' => $ipsData['grades'],
            'ipsData' => $ipsData,
            'ipkData' => $ipkData,
        ])->setPaper('a4', 'portrait');

        $fileName = "KHS-{$student->nim}-{$period->code}.pdf";

        return $pdf->download($fileName);
    }
}
