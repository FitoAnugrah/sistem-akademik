<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\StudentScheduleResource;
use App\Models\AcademicPeriod;
use App\Models\Krs;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentScheduleController extends Controller
{
    /**
     * Get the authenticated student's weekly schedule.
     */
    public function index(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return ApiResponse::notFound('Profil mahasiswa tidak ditemukan untuk akun ini.');
        }

        $request->validate([
            'academic_period_id' => 'sometimes|uuid|exists:academic_periods,id',
            'day_of_week' => 'sometimes|integer|min:1|max:7',
        ]);

        // Determine target period: query parameter or currently active period
        $periodId = $request->query('academic_period_id');
        if (!$periodId) {
            $activePeriod = AcademicPeriod::active()->first();
            $periodId = $activePeriod?->id;
        }

        if (!$periodId) {
            return ApiResponse::success(
                [],
                'Tidak ada periode akademik aktif saat ini.'
            );
        }

        // KRS-DOMAIN-DESIGN.md Section 14: Transition: KRS -> Student Official Schedule
        $approvedKrs = Krs::with('krsItems')
            ->where('student_id', $student->id)
            ->where('academic_period_id', $periodId)
            ->where('status', Krs::STATUS_APPROVED)
            ->first();

        // If a student has no approved KRS yet: schedule is not yet available
        if (!$approvedKrs || $approvedKrs->krsItems->isEmpty()) {
            return ApiResponse::success(
                [],
                'Jadwal resmi belum tersedia. Silakan lengkapi dan tunggu persetujuan KRS untuk periode aktif.'
            );
        }

        // Official schedule: Student -> Approved KRS -> KRS Items -> CourseClasses -> Schedules
        $approvedClassIds = $approvedKrs->krsItems->pluck('course_class_id')->filter()->all();

        $query = Schedule::with([
            'courseClass.course',
            'courseClass.lecturer',
            'courseClass.academicPeriod',
            'room',
        ])
        ->whereIn('course_class_id', $approvedClassIds)
        ->orderBy('day_of_week')
        ->orderBy('starts_at');

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', (int) $request->query('day_of_week'));
        }

        $schedules = $query->get();

        return ApiResponse::success(
            StudentScheduleResource::collection($schedules),
            'Jadwal perkuliahan mahasiswa berhasil diambil.'
        );
    }
}
