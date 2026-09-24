<?php

namespace App\Services\Academic;

use App\Contracts\Academic\CreditLimitServiceInterface;
use App\DTOs\Academic\ValidationResult;
use App\Models\AcademicPeriod;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Student;
use App\Models\User;

class KrsValidationService
{
    public function __construct(
        protected PrerequisiteService $prerequisiteService,
        protected CreditLimitServiceInterface $creditLimitService,
        protected ScheduleConflictService $scheduleConflictService,
        protected SeatReservationService $seatReservationService,
    ) {}

    /**
     * Validate adding a candidate course class into a student's draft KRS.
     * Evaluates all 10 cascading gates deterministically without side effects.
     *
     * @param User $user
     * @param CourseClass $candidateClass
     * @param Krs $krs
     * @param bool $advisoryCapacity If true, full capacity is returned as advisory rather than blocking
     * @return ValidationResult
     */
    public function validateClassAddition(
        User $user,
        CourseClass $candidateClass,
        Krs $krs,
        bool $advisoryCapacity = false
    ): ValidationResult {
        // Gate 01: Authenticated Student Profile Exists
        $student = $user->student;
        if (!$student) {
            return ValidationResult::fail(
                code: 'STUDENT_NOT_FOUND',
                message: 'Profil mahasiswa tidak ditemukan untuk akun ini.',
                details: ['user_id' => $user->id]
            );
        }

        // Gate 02: Student Status Active
        if ($student->academic_status !== Student::STATUS_ACTIVE) {
            return ValidationResult::fail(
                code: 'STUDENT_STATUS_INACTIVE',
                message: "Status akademik Anda ({$student->academic_status}) tidak mengizinkan pengisian KRS.",
                details: ['academic_status' => $student->academic_status]
            );
        }

        // Gate 03: Active Academic Period & Date Window
        $period = $krs->academicPeriod ?: AcademicPeriod::find($krs->academic_period_id);
        if (!$period || !$period->isEligibleForKrs()) {
            return ValidationResult::fail(
                code: 'PERIOD_NOT_ACTIVE',
                message: 'Periode akademik tidak aktif untuk pengisian KRS.',
                details: [
                    'academic_period_id' => $krs->academic_period_id,
                    'period_status' => $period?->status,
                    'starts_at' => $period?->starts_at?->toDateString(),
                    'ends_at' => $period?->ends_at?->toDateString(),
                ]
            );
        }

        // Gate 04: Course Class Exists & Subject Active
        $course = $candidateClass->course;
        if (!$course || !$course->is_active) {
            return ValidationResult::fail(
                code: 'CLASS_NOT_AVAILABLE',
                message: 'Kelas perkuliahan tidak tersedia atau mata kuliah tidak aktif.',
                details: [
                    'course_class_id' => $candidateClass->id,
                    'course_id' => $candidateClass->course_id,
                ]
            );
        }

        // Gate 05: Class Offering Status Open
        if ($candidateClass->status !== 'open') {
            return ValidationResult::fail(
                code: 'CLASS_STATUS_CLOSED',
                message: "Kelas perkuliahan {$candidateClass->class_code} sedang ditutup.",
                details: [
                    'course_class_id' => $candidateClass->id,
                    'class_code' => $candidateClass->class_code,
                    'status' => $candidateClass->status,
                ]
            );
        }

        // Gate 06: Seat Capacity Check
        $capacityResult = $this->seatReservationService->checkAvailability($candidateClass);
        if (!$capacityResult->isValid && !$advisoryCapacity) {
            return $capacityResult;
        }

        // Gate 07: Duplicate Course Subject Check (Subject-level uniqueness across sections)
        $existingItems = $krs->relationLoaded('krsItems')
            ? $krs->krsItems
            : $krs->krsItems()->with(['courseClass.course', 'courseClass.schedules'])->get();

        foreach ($existingItems as $item) {
            $existingClass = $item->courseClass;
            if ($existingClass && $existingClass->course_id === $candidateClass->course_id) {
                return ValidationResult::fail(
                    code: 'DUPLICATE_COURSE_SELECTED',
                    message: "Mata kuliah {$course->name} sudah terdaftar pada KRS Anda di kelas {$existingClass->class_code}.",
                    details: [
                        'course_id' => $course->id,
                        'course_name' => $course->name,
                        'existing_class_id' => $existingClass->id,
                        'existing_class_code' => $existingClass->class_code,
                        'candidate_class_id' => $candidateClass->id,
                        'candidate_class_code' => $candidateClass->class_code,
                    ]
                );
            }
        }

        // Gate 08: Prerequisites Verification
        $prereqResult = $this->prerequisiteService->evaluate($student, $course);
        if (!$prereqResult->isValid) {
            return $prereqResult;
        }

        // Gate 09: Credit Limit (SKS) Quota
        $currentCredits = (int) $existingItems->sum('credits_snapshot');
        $candidateCredits = (int) $course->credits;
        $maxCredits = $this->creditLimitService->getMaxCredits($student, $period);
        $creditResult = $this->creditLimitService->evaluate($currentCredits, $candidateCredits, $maxCredits);
        if (!$creditResult->isValid) {
            return $creditResult;
        }

        // Gate 10: Schedule Timetable Conflict
        $conflictResult = $this->scheduleConflictService->evaluate($candidateClass, $existingItems);
        if (!$conflictResult->isValid) {
            return $conflictResult;
        }

        return ValidationResult::pass([
            'course_class_id' => $candidateClass->id,
            'course_code' => $course->code,
            'credits' => $candidateCredits,
            'capacity_advisory' => $capacityResult->isValid ? null : $capacityResult->details,
        ]);
    }

    /**
     * Authoritatively re-validate all items and invariants prior to final KRS submission.
     * All checks are strictly blocking inside the transaction.
     *
     * @param Krs $krs
     * @return ValidationResult
     */
    public function validateForSubmission(Krs $krs): ValidationResult
    {
        $student = $krs->student;
        if (!$student) {
            return ValidationResult::fail('STUDENT_NOT_FOUND', 'Profil mahasiswa tidak ditemukan.');
        }

        if ($student->academic_status !== Student::STATUS_ACTIVE) {
            return ValidationResult::fail(
                'STUDENT_STATUS_INACTIVE',
                "Status akademik Anda ({$student->academic_status}) tidak mengizinkan pengisian KRS."
            );
        }

        $period = $krs->academicPeriod;
        if (!$period || !$period->isEligibleForKrs()) {
            return ValidationResult::fail('PERIOD_NOT_ACTIVE', 'Periode akademik tidak aktif untuk pengisian KRS.');
        }

        $items = $krs->krsItems()->with(['courseClass.course.prerequisites', 'courseClass.schedules'])->get();

        if ($items->isEmpty()) {
            return ValidationResult::fail('KRS_EMPTY', 'KRS tidak memiliki mata kuliah yang dipilih.');
        }

        // 1. Check duplicate courses within submission
        $seenCourseIds = [];
        foreach ($items as $item) {
            $courseId = $item->courseClass?->course_id;
            if (!$courseId) {
                continue;
            }
            if (isset($seenCourseIds[$courseId])) {
                return ValidationResult::fail(
                    'DUPLICATE_COURSE_SELECTED',
                    "Mata kuliah {$item->courseClass->course->name} terdaftar lebih dari satu kali dalam KRS."
                );
            }
            $seenCourseIds[$courseId] = true;
        }

        // 2. Check total SKS
        $totalCredits = (int) $items->sum('credits_snapshot');
        $maxCredits = $this->creditLimitService->getMaxCredits($student, $period);
        if ($totalCredits > $maxCredits) {
            return ValidationResult::fail(
                'CREDIT_LIMIT_EXCEEDED',
                "Rencana studi melebihi batas SKS maksimum ({$totalCredits}/{$maxCredits} SKS).",
                ['total_credits' => $totalCredits, 'max_credits' => $maxCredits]
            );
        }

        // 3. Check prerequisites for all courses
        foreach ($items as $item) {
            $course = $item->courseClass?->course;
            if ($course) {
                $prereqResult = $this->prerequisiteService->evaluate($student, $course);
                if (!$prereqResult->isValid) {
                    return $prereqResult;
                }
            }
        }

        // 4. Check capacity for all classes
        foreach ($items as $item) {
            $class = $item->courseClass;
            if ($class) {
                $capResult = $this->seatReservationService->checkAvailability($class);
                if (!$capResult->isValid) {
                    return $capResult;
                }
            }
        }

        // 5. Check timetable conflicts among all selected items
        $itemsList = $items->all();
        $count = count($itemsList);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $classA = $itemsList[$i]->courseClass;
                $classB = $itemsList[$j]->courseClass;
                if (!$classA || !$classB) {
                    continue;
                }

                $conflictResult = $this->scheduleConflictService->evaluate($classA, [$itemsList[$j]]);
                if (!$conflictResult->isValid) {
                    return $conflictResult;
                }
            }
        }

        return ValidationResult::pass(['total_items' => $items->count(), 'total_credits' => $totalCredits]);
    }
}
