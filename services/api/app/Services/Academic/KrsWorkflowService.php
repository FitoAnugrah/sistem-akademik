<?php

namespace App\Services\Academic;

use App\Contracts\Academic\AdvisorResolutionInterface;
use App\DTOs\Academic\ValidationResult;
use App\Exceptions\KrsStatusConflictException;
use App\Exceptions\KrsValidationException;
use App\Exceptions\UnauthorizedAdvisorException;
use App\Models\AcademicPeriod;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Student;
use App\Models\User;
use App\Policies\KrsCancellationPolicy;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KrsWorkflowService
{
    public function __construct(
        protected KrsValidationService $validationService,
        protected SeatReservationService $seatReservationService,
        protected AdvisorResolutionInterface $advisorResolver,
        protected KrsCancellationPolicy $cancellationPolicy,
        protected AuditService $auditService,
    ) {}

    /**
     * Retrieve or create a draft KRS for the student in the target academic period.
     */
    public function getOrCreateDraft(Student $student, AcademicPeriod $period): Krs
    {
        if (!$period->isEligibleForKrs()) {
            throw new KrsValidationException(
                ValidationResult::fail('PERIOD_NOT_ACTIVE', 'Periode akademik tidak aktif untuk pengisian KRS.')
            );
        }

        return DB::transaction(function () use ($student, $period) {
            $krs = Krs::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $period->id,
                ],
                [
                    'status' => Krs::STATUS_DRAFT,
                ]
            );

            if ($krs->wasRecentlyCreated) {
                $this->auditService->log(
                    action: 'krs.created',
                    entityType: 'krs',
                    entityId: $krs->id,
                    actorUserId: $student->user_id,
                    newValues: ['status' => Krs::STATUS_DRAFT]
                );
            }

            return $krs;
        });
    }

    /**
     * Add a course class to the student's draft KRS after evaluating the validation pipeline.
     */
    public function addItem(Student $student, CourseClass $courseClass): KrsItem
    {
        $period = $courseClass->academicPeriod ?: AcademicPeriod::findOrFail($courseClass->academic_period_id);
        $krs = $this->getOrCreateDraft($student, $period);

        if ($krs->status !== Krs::STATUS_DRAFT) {
            throw new KrsStatusConflictException(
                currentStatus: $krs->status,
                attemptedAction: 'add_item',
                message: $krs->status === Krs::STATUS_REJECTED
                    ? 'KRS berstatus ditolak. Silakan buka kembali draft KRS terlebih dahulu sebelum mengubah mata kuliah.'
                    : 'Tidak dapat menambah mata kuliah karena status KRS bukan draft.'
            );
        }

        // Side-effect free validation evaluation
        $validation = $this->validationService->validateClassAddition(
            user: $student->user ?: User::findOrFail($student->user_id),
            candidateClass: $courseClass,
            krs: $krs,
            advisoryCapacity: true
        );

        if (!$validation->isValid) {
            throw new KrsValidationException($validation);
        }

        return DB::transaction(function () use ($krs, $courseClass, $student) {
            $lockedKrs = Krs::where('id', $krs->id)->lockForUpdate()->firstOrFail();

            $item = KrsItem::create([
                'krs_id' => $lockedKrs->id,
                'course_class_id' => $courseClass->id,
                'credits_snapshot' => (int) $courseClass->course->credits,
            ]);

            $this->auditService->log(
                action: 'krs.item_added',
                entityType: 'krs_items',
                entityId: $item->id,
                actorUserId: $student->user_id,
                newValues: [
                    'krs_id' => $lockedKrs->id,
                    'course_class_id' => $courseClass->id,
                    'credits_snapshot' => $item->credits_snapshot,
                ]
            );

            return $item;
        });
    }

    /**
     * Remove an item from the draft KRS.
     */
    public function removeItem(Student $student, string $krsItemId): void
    {
        DB::transaction(function () use ($student, $krsItemId) {
            $item = KrsItem::with('krs')->where('id', $krsItemId)->firstOrFail();
            $krs = $item->krs;

            if ($krs->student_id !== $student->id) {
                throw new KrsStatusConflictException(
                    currentStatus: $krs->status,
                    attemptedAction: 'remove_item',
                    message: 'Anda tidak memiliki hak akses untuk menghapus mata kuliah dari KRS ini.'
                );
            }

            if ($krs->status !== Krs::STATUS_DRAFT) {
                throw new KrsStatusConflictException(
                    currentStatus: $krs->status,
                    attemptedAction: 'remove_item',
                    message: $krs->status === Krs::STATUS_REJECTED
                        ? 'KRS berstatus ditolak. Silakan buka kembali draft KRS terlebih dahulu sebelum mengubah mata kuliah.'
                        : 'Tidak dapat menghapus mata kuliah karena status KRS bukan draft.'
                );
            }

            $oldValues = [
                'krs_id' => $item->krs_id,
                'course_class_id' => $item->course_class_id,
                'credits_snapshot' => $item->credits_snapshot,
            ];

            $item->delete();

            $this->auditService->log(
                action: 'krs.item_removed',
                entityType: 'krs_items',
                entityId: $krsItemId,
                actorUserId: $student->user_id,
                oldValues: $oldValues
            );
        });
    }

    /**
     * Submit a draft KRS for review.
     * Re-validates every rule authoritatively, locks sorted class IDs, increments reserved_count, and transitions state.
     */
    public function submit(Student $student, ?AcademicPeriod $period = null): Krs
    {
        $targetPeriod = $period ?: AcademicPeriod::active()->first();
        if (!$targetPeriod || !$targetPeriod->isEligibleForKrs()) {
            throw new KrsValidationException(
                ValidationResult::fail('PERIOD_NOT_ACTIVE', 'Periode akademik tidak aktif untuk pengisian KRS.')
            );
        }

        return DB::transaction(function () use ($student, $targetPeriod) {
            // 1. Lock KRS row
            $krs = Krs::where('student_id', $student->id)
                ->where('academic_period_id', $targetPeriod->id)
                ->lockForUpdate()
                ->first();

            if (!$krs) {
                throw new KrsValidationException(
                    ValidationResult::fail('KRS_EMPTY', 'KRS belum dibuat untuk periode aktif.')
                );
            }

            if ($krs->status !== Krs::STATUS_DRAFT && $krs->status !== Krs::STATUS_REJECTED) {
                throw new KrsStatusConflictException(
                    currentStatus: $krs->status,
                    attemptedAction: 'submit',
                    message: "KRS tidak dapat diajukan karena status saat ini adalah '{$krs->status}'."
                );
            }

            // 2. Authoritative blocking re-validation across all items
            $validation = $this->validationService->validateForSubmission($krs);
            if (!$validation->isValid) {
                throw new KrsValidationException($validation);
            }

            // 3. Collect and sort class IDs deterministically to eliminate deadlocks
            $classIds = $krs->krsItems()->pluck('course_class_id')->all();

            // 4. Lock sorted classes and reserve seats
            $this->seatReservationService->lockAndReserve($classIds);

            // 5. Mutate KRS state
            $oldStatus = $krs->status;
            $krs->status = Krs::STATUS_SUBMITTED;
            $krs->submitted_at = now();
            $krs->rejection_reason = null;
            $krs->save();

            // 6. Record audit event
            $this->auditService->log(
                action: 'krs.submitted',
                entityType: 'krs',
                entityId: $krs->id,
                actorUserId: $student->user_id,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => Krs::STATUS_SUBMITTED,
                    'submitted_at' => $krs->submitted_at?->toISOString(),
                    'total_items' => count($classIds),
                ]
            );

            DB::afterCommit(fn () => event(new \App\Events\Krs\KrsSubmittedEvent($krs)));

            return $krs;
        });
    }

    /**
     * Cancel a submitted KRS before review commences. Reopens study plan directly to draft.
     */
    public function cancel(Student $student, ?AcademicPeriod $period = null): Krs
    {
        $targetPeriod = $period ?: AcademicPeriod::active()->first();

        return DB::transaction(function () use ($student, $targetPeriod) {
            $krs = Krs::where('student_id', $student->id)
                ->where('academic_period_id', $targetPeriod?->id)
                ->lockForUpdate()
                ->firstOrFail();

            $user = $student->user ?: User::findOrFail($student->user_id);
            if (!$this->cancellationPolicy->canCancel($user, $krs)) {
                throw new KrsStatusConflictException(
                    currentStatus: $krs->status,
                    attemptedAction: 'cancel',
                    message: 'Pengajuan KRS tidak dapat dibatalkan pada kondisi saat ini.'
                );
            }

            $classIds = $krs->krsItems()->pluck('course_class_id')->all();

            // Release reserved seats
            $this->seatReservationService->releaseReservation($classIds);

            // Revert state to draft
            $oldStatus = $krs->status;
            $krs->status = Krs::STATUS_DRAFT;
            $krs->submitted_at = null;
            $krs->save();

            $this->auditService->log(
                action: 'krs.cancelled',
                entityType: 'krs',
                entityId: $krs->id,
                actorUserId: $student->user_id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => Krs::STATUS_DRAFT]
            );

            return $krs;
        });
    }

    /**
     * Reopen a rejected KRS back to draft for student revision.
     * Authenticated KRS owner only, transactional, no seat reservations, preserves rejection_reason.
     */
    public function reopen(Student $student, ?AcademicPeriod $period = null): Krs
    {
        $targetPeriod = $period ?: AcademicPeriod::active()->first();

        return DB::transaction(function () use ($student, $targetPeriod) {
            $krs = Krs::where('student_id', $student->id)
                ->where('academic_period_id', $targetPeriod?->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($krs->status !== Krs::STATUS_REJECTED) {
                throw new KrsStatusConflictException(
                    currentStatus: $krs->status,
                    attemptedAction: 'reopen',
                    message: "Hanya KRS dengan status 'rejected' yang dapat dibuka kembali ke draft (status saat ini: {$krs->status})."
                );
            }

            $oldStatus = $krs->status;
            $krs->status = Krs::STATUS_DRAFT;
            $krs->submitted_at = null;
            // rejection_reason preserved for student revision context
            $krs->save();

            $this->auditService->log(
                action: 'krs.reopened',
                entityType: 'krs',
                entityId: $krs->id,
                actorUserId: $student->user_id,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => Krs::STATUS_DRAFT,
                    'rejection_reason' => $krs->rejection_reason,
                ]
            );

            return $krs;
        });
    }

    /**
     * Approve a submitted KRS. Converts reserved seats into confirmed enrollments.
     */
    public function approve(User $reviewer, Krs $krs): Krs
    {
        $this->authorizeReviewer($reviewer, $krs);

        return DB::transaction(function () use ($reviewer, $krs) {
            $lockedKrs = Krs::where('id', $krs->id)->lockForUpdate()->firstOrFail();

            if ($lockedKrs->status !== Krs::STATUS_SUBMITTED) {
                throw new KrsStatusConflictException(
                    currentStatus: $lockedKrs->status,
                    attemptedAction: 'approve',
                    message: "Persetujuan gagal karena status KRS bukan 'submitted' (status: {$lockedKrs->status})."
                );
            }

            $classIds = $lockedKrs->krsItems()->pluck('course_class_id')->all();

            // Convert reservations to confirmed enrollments
            $this->seatReservationService->confirmEnrollment($classIds);

            $oldStatus = $lockedKrs->status;
            $lockedKrs->status = Krs::STATUS_APPROVED;
            $lockedKrs->approved_at = now();
            $lockedKrs->approved_by = $reviewer->id;
            $lockedKrs->save();

            $this->auditService->log(
                action: 'krs.approved',
                entityType: 'krs',
                entityId: $lockedKrs->id,
                actorUserId: $reviewer->id,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => Krs::STATUS_APPROVED,
                    'approved_at' => $lockedKrs->approved_at?->toISOString(),
                    'approved_by' => $reviewer->id,
                ]
            );

            DB::afterCommit(fn () => event(new \App\Events\Krs\KrsApprovedEvent($lockedKrs)));

            return $lockedKrs;
        });
    }

    /**
     * Reject a submitted KRS with mandatory feedback reason. Releases reserved seats.
     */
    public function reject(User $reviewer, Krs $krs, string $reason): Krs
    {
        $this->authorizeReviewer($reviewer, $krs);

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5) {
            throw new InvalidArgumentException('Alasan penolakan KRS wajib diisi (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($reviewer, $krs, $trimmedReason) {
            $lockedKrs = Krs::where('id', $krs->id)->lockForUpdate()->firstOrFail();

            if ($lockedKrs->status !== Krs::STATUS_SUBMITTED) {
                throw new KrsStatusConflictException(
                    currentStatus: $lockedKrs->status,
                    attemptedAction: 'reject',
                    message: "Penolakan gagal karena status KRS bukan 'submitted' (status: {$lockedKrs->status})."
                );
            }

            $classIds = $lockedKrs->krsItems()->pluck('course_class_id')->all();

            // Release reserved seats back to pool
            $this->seatReservationService->releaseReservation($classIds);

            $oldStatus = $lockedKrs->status;
            $lockedKrs->status = Krs::STATUS_REJECTED;
            $lockedKrs->rejection_reason = $trimmedReason;
            $lockedKrs->save();

            $this->auditService->log(
                action: 'krs.rejected',
                entityType: 'krs',
                entityId: $lockedKrs->id,
                actorUserId: $reviewer->id,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => Krs::STATUS_REJECTED,
                    'rejection_reason' => $trimmedReason,
                ]
            );

            DB::afterCommit(fn () => event(new \App\Events\Krs\KrsRejectedEvent($lockedKrs, $trimmedReason)));

            return $lockedKrs;
        });
    }

    /**
     * Authorize whether the reviewer has permission to review the student's KRS.
     */
    protected function authorizeReviewer(User $reviewer, Krs $krs): void
    {
        if ($reviewer->hasAnyRole(['academic_admin', 'super_admin'])) {
            return;
        }

        if ($reviewer->hasRole('lecturer')) {
            if ($this->advisorResolver->isAdvisorForStudent($reviewer->id, $krs->student_id)) {
                return;
            }

            throw new UnauthorizedAdvisorException(
                userId: $reviewer->id,
                studentId: $krs->student_id
            );
        }

        throw new UnauthorizedAdvisorException(
            userId: $reviewer->id,
            studentId: $krs->student_id,
            message: 'Akun Anda tidak memiliki wewenang untuk meninjau KRS.'
        );
    }
}
