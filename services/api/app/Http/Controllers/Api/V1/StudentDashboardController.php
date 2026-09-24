<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\AcademicPeriodResource;
use App\Http\Resources\Api\V1\StudentScheduleResource;
use App\Models\AcademicPeriod;
use App\Models\Krs;
use App\Models\Schedule;
use App\Services\Academic\GpaCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function __construct(
        protected GpaCalculationService $gpaService
    ) {}

    /**
     * Get the student dashboard summary.
     */
    public function summary(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return ApiResponse::notFound('Profil mahasiswa tidak ditemukan untuk akun ini.');
        }

        $student->load(['program.faculty', 'user']);

        // Current active academic period
        $activePeriod = AcademicPeriod::active()->first();

        // Next upcoming schedule in current period (prioritizes approved KRS classes if available)
        $nextSchedule = null;
        if ($activePeriod) {
            $currentDayOfWeek = (int) date('N'); // 1 (Monday) - 7 (Sunday)
            $currentTime = date('H:i:s');

            $approvedKrs = Krs::with('krsItems')
                ->where('student_id', $student->id)
                ->where('academic_period_id', $activePeriod->id)
                ->where('status', Krs::STATUS_APPROVED)
                ->first();

            $baseScheduleQuery = Schedule::with([
                'courseClass.course',
                'courseClass.lecturer',
                'courseClass.academicPeriod',
                'room',
            ]);

            if ($approvedKrs && $approvedKrs->krsItems->isNotEmpty()) {
                $approvedClassIds = $approvedKrs->krsItems->pluck('course_class_id')->filter()->all();
                $baseScheduleQuery->whereIn('course_class_id', $approvedClassIds);
            } else {
                $baseScheduleQuery->whereHas('courseClass', function ($q) use ($activePeriod) {
                    $q->where('academic_period_id', $activePeriod->id);
                });
            }

            // Find next schedule today after current time, or earliest schedule in upcoming days
            $nextSchedule = (clone $baseScheduleQuery)
                ->where(function ($q) use ($currentDayOfWeek, $currentTime) {
                    $q->where(function ($sub) use ($currentDayOfWeek, $currentTime) {
                        $sub->where('day_of_week', $currentDayOfWeek)
                            ->where('starts_at', '>=', $currentTime);
                    })
                    ->orWhere('day_of_week', '>', $currentDayOfWeek);
                })
                ->orderBy('day_of_week')
                ->orderBy('starts_at')
                ->first();

            // Wrap-around: if none found for remainder of the week, grab earliest in the week
            if (!$nextSchedule) {
                $nextSchedule = (clone $baseScheduleQuery)
                    ->orderBy('day_of_week')
                    ->orderBy('starts_at')
                    ->first();
            }
        }

        // Live GPA / IPK calculation via existing GpaCalculationService
        $ipkData = $this->gpaService->calculateIpk($student);
        $hasPublishedGrades = $ipkData['total_credits_attempted'] > 0;

        $gpaKpi = [
            'value' => $hasPublishedGrades ? number_format($ipkData['ipk'], 2, '.', '') : null,
            'label' => $hasPublishedGrades ? number_format($ipkData['ipk'], 2, '.', '') : 'Belum tersedia',
            'is_available' => $hasPublishedGrades,
            'note' => $hasPublishedGrades ? null : 'Belum ada nilai yang dipublikasikan.',
        ];

        $totalCreditsKpi = [
            'value' => $hasPublishedGrades ? $ipkData['total_credits_passed'] : null,
            'label' => $hasPublishedGrades ? $ipkData['total_credits_passed'] . ' SKS' : 'Belum tersedia',
            'is_available' => $hasPublishedGrades,
            'note' => $hasPublishedGrades ? null : 'Belum ada SKS yang diselesaikan.',
        ];

        // Live KRS status for current active period
        $currentKrs = $activePeriod
            ? Krs::where('student_id', $student->id)
                ->where('academic_period_id', $activePeriod->id)
                ->first()
            : null;

        if ($currentKrs) {
            $krsLabels = [
                Krs::STATUS_DRAFT => 'Draft (Belum Diajukan)',
                Krs::STATUS_SUBMITTED => 'Menunggu Persetujuan',
                Krs::STATUS_APPROVED => 'KRS Disetujui',
                Krs::STATUS_REJECTED => 'KRS Ditolak',
            ];
            $krsPayload = [
                'status' => $currentKrs->status,
                'label' => $krsLabels[$currentKrs->status] ?? ucfirst($currentKrs->status),
                'is_available' => true,
            ];
        } else {
            $krsPayload = [
                'status' => 'unavailable',
                'label' => ($activePeriod && $activePeriod->isEligibleForKrs())
                    ? 'Belum Mengisi KRS'
                    : 'KRS Belum Dibuka / Belum Tersedia',
                'is_available' => false,
            ];
        }

        // Live billing status for active period or overall outstanding
        $allStudentInvoices = \App\Models\Invoice::forStudent($student->id)->visibleToStudent()->get();
        $outstandingInvoices = $allStudentInvoices->filter(fn ($inv) => $inv->isPayable());
        $totalOutstanding = $outstandingInvoices->sum(fn ($inv) => $inv->remaining_balance);

        if ($allStudentInvoices->isNotEmpty()) {
            if ($totalOutstanding > 0) {
                $hasOverdue = $outstandingInvoices->contains(fn ($inv) => $inv->isOverdue());
                $formattedOutstanding = 'Rp ' . number_format($totalOutstanding, 0, ',', '.');
                $billingStatus = $hasOverdue ? 'overdue' : 'issued';

                $billingKpi = [
                    'value' => $formattedOutstanding,
                    'label' => $formattedOutstanding,
                    'is_available' => true,
                    'note' => $hasOverdue ? 'Terdapat tagihan yang melewati batas tempo.' : 'Total kewajiban tagihan belum dibayar.',
                ];

                $billingPayload = [
                    'status' => $billingStatus,
                    'label' => $hasOverdue ? 'Tagihan Jatuh Tempo' : 'Belum Dibayar (' . $formattedOutstanding . ')',
                    'is_available' => true,
                ];
            } else {
                $billingKpi = [
                    'value' => 'Lunas',
                    'label' => 'Semua Tagihan Lunas',
                    'is_available' => true,
                    'note' => 'Tidak ada kewajiban tagihan tertunggak.',
                ];

                $billingPayload = [
                    'status' => 'paid',
                    'label' => 'Lunas',
                    'is_available' => true,
                ];
            }
        } else {
            $billingKpi = [
                'value' => null,
                'label' => 'Belum tersedia',
                'is_available' => false,
                'note' => 'Belum ada tagihan yang diterbitkan.',
            ];

            $billingPayload = [
                'status' => 'unavailable',
                'label' => 'Informasi Tagihan Belum Tersedia',
                'is_available' => false,
            ];
        }

        $recentNotifications = \App\Models\Notification::where('user_id', $student->user_id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $payload = [
            'student' => [
                'id' => $student->id,
                'nim' => $student->nim,
                'full_name' => $student->full_name,
                'entry_year' => $student->entry_year,
                'current_semester' => $student->current_semester,
                'academic_status' => $student->academic_status,
                'program' => [
                    'id' => $student->program?->id,
                    'code' => $student->program?->code,
                    'name' => $student->program?->name,
                    'degree' => $student->program?->degree,
                    'faculty_name' => $student->program?->faculty?->name,
                ],
            ],
            'academic_period' => $activePeriod ? new AcademicPeriodResource($activePeriod) : null,
            'kpi' => [
                'semester' => [
                    'value' => $student->current_semester,
                    'label' => 'Semester ' . $student->current_semester,
                    'is_available' => true,
                ],
                'academic_status' => [
                    'value' => $student->academic_status,
                    'label' => ucfirst($student->academic_status),
                    'is_available' => true,
                ],
                'gpa' => $gpaKpi,
                'total_credits' => $totalCreditsKpi,
                'active_billing' => $billingKpi,
            ],
            'next_schedule' => $nextSchedule ? new StudentScheduleResource($nextSchedule) : null,
            'krs' => $krsPayload,
            'billing' => $billingPayload,
            'recent_documents' => [],
            'recent_notifications' => \App\Http\Resources\Notification\NotificationResource::collection($recentNotifications),
        ];

        return ApiResponse::success($payload, 'Ringkasan dashboard berhasil diambil.');
    }
}
