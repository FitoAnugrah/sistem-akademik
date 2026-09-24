<?php

namespace App\Services\Academic;

use App\Exceptions\GradeStatusConflictException;
use App\Exceptions\GradeValidationException;
use App\Exceptions\UnauthorizedLecturerException;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AuditService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GradeEntryService
{
    public function __construct(
        protected GradeScaleService $scaleService,
        protected AuditService $auditService
    ) {}

    /**
     * Authorize that the actor is either the assigned lecturer for the class or an administrator.
     */
    public function authorizeLecturerOrAdmin(User $user, CourseClass $courseClass): void
    {
        if ($user->hasAnyRole(['academic_admin', 'super_admin'])) {
            return;
        }

        if ($user->hasRole('lecturer')) {
            $lecturer = Lecturer::where('user_id', $user->id)->first();
            if ($lecturer && $courseClass->lecturer_id === $lecturer->id) {
                return;
            }
        }

        throw new UnauthorizedLecturerException(
            userId: (string) $user->id,
            courseClassId: (string) $courseClass->id,
            message: 'Hanya dosen pengampu kelas atau administrator yang berwenang mengelola nilai kelas ini.'
        );
    }

    /**
     * Save draft scores for students enrolled in the specified course class.
     *
     * @param User $actor
     * @param CourseClass $courseClass
     * @param array<int, array{
     *     student_id: string,
     *     numeric_value?: float|int|null,
     *     letter_value?: string|null
     * }> $entries
     * @return Collection<int, Grade>
     */
    public function saveDraftGrades(User $actor, CourseClass $courseClass, array $entries): Collection
    {
        $this->authorizeLecturerOrAdmin($actor, $courseClass);

        return DB::transaction(function () use ($actor, $courseClass, $entries) {
            $savedGrades = collect();

            foreach ($entries as $entry) {
                $studentId = $entry['student_id'] ?? null;
                if (!$studentId) {
                    continue;
                }

                $student = Student::find($studentId);
                if (!$student) {
                    throw new GradeValidationException(
                        errorCode: 'STUDENT_NOT_FOUND',
                        message: "Mahasiswa dengan ID '{$studentId}' tidak ditemukan.",
                        details: ['student_id' => $studentId]
                    );
                }

                // Verify approved KRS enrollment in this specific class
                $isEnrolled = KrsItem::query()
                    ->where('course_class_id', $courseClass->id)
                    ->whereHas('krs', function ($q) use ($studentId) {
                        $q->where('student_id', $studentId)
                            ->where('status', Krs::STATUS_APPROVED);
                    })
                    ->exists();

                if (!$isEnrolled) {
                    throw new GradeValidationException(
                        errorCode: 'STUDENT_NOT_ENROLLED_IN_CLASS',
                        message: "Mahasiswa {$student->full_name} ({$student->nim}) tidak memiliki status KRS yang disetujui pada kelas ini.",
                        details: [
                            'student_id' => $studentId,
                            'course_class_id' => $courseClass->id,
                        ]
                    );
                }

                // Check existing grade
                $existing = Grade::where('student_id', $studentId)
                    ->where('course_class_id', $courseClass->id)
                    ->first();

                if ($existing && $existing->status === Grade::STATUS_PUBLISHED && !$actor->hasAnyRole(['academic_admin', 'super_admin'])) {
                    throw new GradeStatusConflictException(
                        currentStatus: $existing->status,
                        attemptedAction: 'update_draft_grade',
                        message: "Nilai untuk mahasiswa {$student->nim} telah berstatus dipublikasikan dan tidak dapat diubah sebagai draft."
                    );
                }

                // Resolve grade point and letter grade
                $numeric = isset($entry['numeric_value']) && $entry['numeric_value'] !== null
                    ? (float) $entry['numeric_value']
                    : null;
                $letter = isset($entry['letter_value']) && $entry['letter_value'] !== null
                    ? trim($entry['letter_value'])
                    : null;

                if ($numeric !== null) {
                    $resolved = $this->scaleService->resolveFromNumeric($numeric);
                } elseif ($letter !== null) {
                    $resolved = $this->scaleService->resolveFromLetter($letter);
                } else {
                    throw new GradeValidationException(
                        errorCode: 'EMPTY_GRADE_VALUE',
                        message: "Nilai angka atau nilai huruf harus diisi untuk mahasiswa {$student->nim}."
                    );
                }

                $grade = Grade::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'course_class_id' => $courseClass->id,
                    ],
                    [
                        'numeric_value' => $numeric,
                        'letter_value' => $resolved['letter_value'],
                        'grade_point' => $resolved['grade_point'],
                        'status' => Grade::STATUS_DRAFT,
                    ]
                );

                $this->auditService->log(
                    action: 'grade.saved_draft',
                    entityType: 'grades',
                    entityId: $grade->id,
                    actorUserId: $actor->id,
                    newValues: [
                        'student_id' => $studentId,
                        'course_class_id' => $courseClass->id,
                        'numeric_value' => $numeric,
                        'letter_value' => $resolved['letter_value'],
                        'grade_point' => $resolved['grade_point'],
                        'status' => Grade::STATUS_DRAFT,
                    ]
                );

                $savedGrades->push($grade);
            }

            return $savedGrades;
        });
    }

    /**
     * Publish all draft grades recorded for a course class.
     *
     * @param User $actor
     * @param CourseClass $courseClass
     * @return Collection<int, Grade>
     */
    public function publishGrades(User $actor, CourseClass $courseClass): Collection
    {
        $this->authorizeLecturerOrAdmin($actor, $courseClass);

        return DB::transaction(function () use ($actor, $courseClass) {
            $draftGrades = Grade::where('course_class_id', $courseClass->id)
                ->where('status', Grade::STATUS_DRAFT)
                ->lockForUpdate()
                ->get();

            if ($draftGrades->isEmpty()) {
                throw new GradeValidationException(
                    errorCode: 'NO_GRADES_TO_PUBLISH',
                    message: 'Tidak ada nilai draft yang dapat dipublikasikan untuk kelas ini.'
                );
            }

            $now = now();
            foreach ($draftGrades as $grade) {
                $grade->update([
                    'status' => Grade::STATUS_PUBLISHED,
                    'published_at' => $now,
                    'published_by' => $actor->id,
                ]);

                $this->auditService->log(
                    action: 'grade.published',
                    entityType: 'grades',
                    entityId: $grade->id,
                    actorUserId: $actor->id,
                    newValues: [
                        'status' => Grade::STATUS_PUBLISHED,
                        'published_at' => $now->toDateTimeString(),
                        'published_by' => $actor->id,
                    ]
                );
            }

            $studentIds = $draftGrades->pluck('student_id')->unique();
            $studentUserIds = \App\Models\Student::whereIn('id', $studentIds)->pluck('user_id')->filter();

            DB::afterCommit(fn () => event(new \App\Events\Grade\GradesPublishedEvent($courseClass, $studentUserIds)));

            return $draftGrades;
        });
    }

    /**
     * Administrative override / correction of a published grade with mandatory audit explanation.
     */
    public function overrideGrade(User $actor, Grade $grade, array $data, string $reason): Grade
    {
        if (!$actor->hasAnyRole(['academic_admin', 'super_admin'])) {
            throw new UnauthorizedLecturerException(
                userId: (string) $actor->id,
                courseClassId: (string) $grade->course_class_id,
                message: 'Hanya administrator akademik yang berwenang melakukan revisi nilai resmi.'
            );
        }

        return DB::transaction(function () use ($actor, $grade, $data, $reason) {
            $lockedGrade = Grade::where('id', $grade->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'numeric_value' => $lockedGrade->numeric_value,
                'letter_value' => $lockedGrade->letter_value,
                'grade_point' => $lockedGrade->grade_point,
                'status' => $lockedGrade->status,
            ];

            $numeric = isset($data['numeric_value']) ? (float) $data['numeric_value'] : null;
            $letter = isset($data['letter_value']) ? trim($data['letter_value']) : null;

            if ($numeric !== null) {
                $resolved = $this->scaleService->resolveFromNumeric($numeric);
            } elseif ($letter !== null) {
                $resolved = $this->scaleService->resolveFromLetter($letter);
            } else {
                throw new GradeValidationException(
                    errorCode: 'EMPTY_GRADE_VALUE',
                    message: 'Nilai angka atau nilai huruf harus diisi untuk revisi nilai.'
                );
            }

            $lockedGrade->update([
                'numeric_value' => $numeric,
                'letter_value' => $resolved['letter_value'],
                'grade_point' => $resolved['grade_point'],
                'published_at' => now(),
                'published_by' => $actor->id,
            ]);

            $this->auditService->log(
                action: 'grade.revised',
                entityType: 'grades',
                entityId: $lockedGrade->id,
                actorUserId: $actor->id,
                oldValues: $oldValues,
                newValues: [
                    'numeric_value' => $numeric,
                    'letter_value' => $resolved['letter_value'],
                    'grade_point' => $resolved['grade_point'],
                    'reason' => $reason,
                ]
            );

            return $lockedGrade;
        });
    }
}
