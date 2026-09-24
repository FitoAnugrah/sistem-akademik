<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\Academic\ValidationResult;
use App\Exceptions\KrsValidationException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Krs\AddKrsItemRequest;
use App\Http\Resources\Krs\KrsAvailableCourseResource;
use App\Http\Resources\Krs\KrsHistoryResource;
use App\Http\Resources\Krs\KrsItemResource;
use App\Http\Resources\Krs\KrsResource;
use App\Models\AcademicPeriod;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\Student;
use App\Services\Academic\KrsWorkflowService;
use App\Services\Academic\PrerequisiteService;
use App\Services\Academic\ScheduleConflictService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KrsController extends Controller
{
    public function __construct(
        protected KrsWorkflowService $workflowService,
        protected PrerequisiteService $prerequisiteService,
        protected ScheduleConflictService $scheduleConflictService
    ) {}

    /**
     * Resolve the authenticated student profile or throw consistent 404 domain error.
     */
    protected function resolveStudent(Request $request): Student
    {
        $student = $request->user()?->student;

        if (!$student) {
            throw new KrsValidationException(
                ValidationResult::fail('STUDENT_NOT_FOUND', 'Profil mahasiswa tidak ditemukan untuk akun ini.')
            );
        }

        return $student;
    }

    /**
     * Get current KRS for the active academic period.
     * Returns 200 OK with null if no KRS exists yet (safe empty state, no DB writes on GET).
     */
    public function current(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $period = AcademicPeriod::active()->first();

        if (!$period) {
            return ApiResponse::success(null, 'Tidak ada periode akademik aktif saat ini.');
        }

        $krs = Krs::with([
            'academicPeriod',
            'student.program',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ])
            ->where('student_id', $student->id)
            ->where('academic_period_id', $period->id)
            ->first();

        if (!$krs) {
            return ApiResponse::success(null, 'Belum ada rencana studi untuk periode akademik aktif.');
        }

        return ApiResponse::success(
            new KrsResource($krs),
            'KRS aktif berhasil diambil.'
        );
    }

    /**
     * Get list of course offerings available for the student's program in the active period.
     * Scoped strictly server-side; annotates each offering with UX indicators.
     */
    public function availableCourses(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $period = AcademicPeriod::active()->first();

        if (!$period || !$period->isEligibleForKrs()) {
            throw new KrsValidationException(
                ValidationResult::fail('PERIOD_NOT_ACTIVE', 'Periode akademik tidak aktif untuk pengisian KRS.')
            );
        }

        // Fetch student's current KRS items in the period to evaluate draft selections
        $currentKrs = Krs::with(['krsItems.courseClass.schedules', 'krsItems.courseClass.course'])
            ->where('student_id', $student->id)
            ->where('academic_period_id', $period->id)
            ->first();

        $selectedClassIds = [];
        $selectedCourseIds = [];
        $draftItems = $currentKrs ? $currentKrs->krsItems : collect();

        foreach ($draftItems as $item) {
            if ($item->courseClass) {
                $selectedClassIds[] = $item->course_class_id;
                $selectedCourseIds[] = $item->courseClass->course_id;
            }
        }

        // Retrieve course offerings strictly scoped to active period and active courses
        $classes = CourseClass::with([
            'course.prerequisites',
            'lecturer.user',
            'schedules.room',
        ])
            ->where('academic_period_id', $period->id)
            ->whereHas('course', function ($q) {
                $q->where('is_active', true);
            })
            ->get();

        foreach ($classes as $class) {
            $isAlreadySelected = in_array($class->id, $selectedClassIds);
            $isDuplicateCourse = !$isAlreadySelected && in_array($class->course_id, $selectedCourseIds);

            // Prerequisite status evaluation
            $prereqStatus = 'not_required';
            if ($class->course && $class->course->prerequisites->isNotEmpty()) {
                $prereqResult = $this->prerequisiteService->evaluate($student, $class->course);
                if ($prereqResult->isValid()) {
                    $prereqStatus = 'satisfied';
                } elseif ($prereqResult->code === 'PREREQUISITE_NOT_MET') {
                    $prereqStatus = 'unavailable';
                } else {
                    $prereqStatus = 'not_satisfied';
                }
            }

            // Schedule conflict evaluation against current draft items
            $hasConflict = false;
            $conflictDetails = null;

            if (!$isAlreadySelected && $draftItems->isNotEmpty() && $class->schedules->isNotEmpty()) {
                $conflictResult = $this->scheduleConflictService->evaluate($class, $draftItems);
                if (!$conflictResult->isValid()) {
                    $hasConflict = true;
                    $conflictDetails = $conflictResult->details;
                }
            }

            $class->additional_flags = [
                'is_already_selected' => $isAlreadySelected,
                'is_duplicate_course' => $isDuplicateCourse,
                'has_schedule_conflict' => $hasConflict,
                'conflict_details' => $conflictDetails,
                'prerequisite_status' => $prereqStatus,
            ];
        }

        return ApiResponse::success(
            KrsAvailableCourseResource::collection($classes),
            'Daftar kelas perkuliahan yang tersedia berhasil diambil.'
        );
    }

    /**
     * Add an item to the student's current draft KRS.
     */
    public function addItem(AddKrsItemRequest $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $courseClass = CourseClass::with('course')->findOrFail($request->validated('course_class_id'));

        $item = $this->workflowService->addItem($student, $courseClass);
        $item->load([
            'courseClass.course',
            'courseClass.lecturer.user',
            'courseClass.schedules.room',
        ]);

        return ApiResponse::created(
            new KrsItemResource($item),
            'Mata kuliah berhasil ditambahkan ke KRS.'
        );
    }

    /**
     * Remove an item from the student's current draft KRS.
     */
    public function removeItem(Request $request, string $id): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $this->workflowService->removeItem($student, $id);

        return ApiResponse::success(
            null,
            'Mata kuliah berhasil dihapus dari KRS.'
        );
    }

    /**
     * Submit current draft KRS for review.
     */
    public function submit(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $krs = $this->workflowService->submit($student);
        $krs->load([
            'academicPeriod',
            'student.program',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        return ApiResponse::success(
            new KrsResource($krs),
            'Rencana studi berhasil diajukan untuk peninjauan DPA/Akademik.'
        );
    }

    /**
     * Cancel a submitted KRS before review commences. Reopens to draft.
     */
    public function cancel(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $krs = $this->workflowService->cancel($student);
        $krs->load([
            'academicPeriod',
            'student.program',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        return ApiResponse::success(
            new KrsResource($krs),
            'Pengajuan KRS berhasil dibatalkan dan kembali ke status draft.'
        );
    }

    /**
     * Reopen a rejected KRS back to draft for student modification.
     */
    public function reopen(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $krs = $this->workflowService->reopen($student);
        $krs->load([
            'academicPeriod',
            'student.program',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        return ApiResponse::success(
            new KrsResource($krs),
            'Draft KRS berhasil dibuka kembali untuk revisi.'
        );
    }

    /**
     * Retrieve historical KRS records for the authenticated student.
     */
    public function history(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $history = Krs::with(['academicPeriod', 'krsItems'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->get();

        return ApiResponse::success(
            KrsHistoryResource::collection($history),
            'Riwayat KRS berhasil diambil.'
        );
    }
}
