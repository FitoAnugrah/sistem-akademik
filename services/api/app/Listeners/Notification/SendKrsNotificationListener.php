<?php

namespace App\Listeners\Notification;

use App\DTOs\Notification\NotificationPayload;
use App\Events\Krs\KrsApprovedEvent;
use App\Events\Krs\KrsPeriodOpenedEvent;
use App\Events\Krs\KrsRejectedEvent;
use App\Events\Krs\KrsSubmittedEvent;
use App\Jobs\Notification\DispatchPeriodOpenedNotificationsJob;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\Notification\NotificationDispatcherService;
use Illuminate\Support\Facades\Log;

class SendKrsNotificationListener
{
    public function __construct(
        protected NotificationDispatcherService $dispatcher
    ) {}

    public function handleSubmitted(KrsSubmittedEvent $event): void
    {
        try {
            $krs = $event->krs;
            $krs->loadMissing(['student.user', 'academicPeriod']);

            // Recipient selection rule:
            // Target the academic administrators responsible for KRS review.
            $adminRole = Role::where('name', 'academic_admin')->first();
            if (!$adminRole) {
                return;
            }

            $admins = User::whereHas('roles', fn ($q) => $q->where('roles.id', $adminRole->id))
                ->where('status', 'active')
                ->get();

            $studentName = $krs->student->full_name ?? 'Mahasiswa';
            $nim = $krs->student->nim ?? '-';
            $term = ucfirst($krs->academicPeriod->term ?? '');

            foreach ($admins as $admin) {
                $idempotencyKey = "krs_submitted_{$krs->id}_{$admin->id}";

                $payload = NotificationPayload::create(
                    category: Notification::CATEGORY_KRS,
                    type: 'krs.submitted',
                    title: 'Pengajuan KRS Baru',
                    message: "Mahasiswa {$studentName} ({$nim}) telah mengajukan rencana studi semester {$term} untuk ditinjau.",
                    data: ['krs_id' => $krs->id, 'student_id' => $krs->student_id],
                    actionUrl: "/admin/krs/{$krs->id}",
                    idempotencyKey: $idempotencyKey
                );

                $this->dispatcher->dispatch($admin, $payload);
            }
        } catch (\Throwable $e) {
            Log::error("Failed to send KRS submitted notification: " . $e->getMessage(), [
                'krs_id' => $event->krs->id ?? null,
                'exception' => $e,
            ]);
        }
    }

    public function handleApproved(KrsApprovedEvent $event): void
    {
        try {
            $krs = $event->krs;
            $krs->loadMissing(['student.user', 'academicPeriod']);

            $studentUser = $krs->student?->user;
            if (!$studentUser) {
                return;
            }

            $term = ucfirst($krs->academicPeriod->term ?? '');
            $year = $krs->academicPeriod ? "{$krs->academicPeriod->year}/" . ($krs->academicPeriod->year + 1) : '';
            $idempotencyKey = "krs_approved_{$krs->id}_{$studentUser->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_KRS,
                type: 'krs.approved',
                title: 'KRS Disetujui',
                message: "Rencana studi Anda untuk Semester {$term} {$year} telah disetujui.",
                data: ['krs_id' => $krs->id, 'academic_period_id' => $krs->academic_period_id],
                actionUrl: '/krs',
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($studentUser, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send KRS approved notification: " . $e->getMessage(), [
                'krs_id' => $event->krs->id ?? null,
                'exception' => $e,
            ]);
        }
    }

    public function handleRejected(KrsRejectedEvent $event): void
    {
        try {
            $krs = $event->krs;
            $krs->loadMissing(['student.user', 'academicPeriod']);

            $studentUser = $krs->student?->user;
            if (!$studentUser) {
                return;
            }

            $term = ucfirst($krs->academicPeriod->term ?? '');
            $reason = $event->reason;
            // Timestamp minute allows distinct notification if student resubmits and gets rejected again later
            $timeMinute = date('YmdHi');
            $idempotencyKey = "krs_rejected_{$krs->id}_{$timeMinute}_{$studentUser->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_KRS,
                type: 'krs.rejected',
                title: 'KRS Perlu Revisi',
                message: "Pengajuan KRS semester {$term} ditolak. Catatan: {$reason}",
                data: ['krs_id' => $krs->id, 'reason' => $reason],
                actionUrl: '/krs',
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($studentUser, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send KRS rejected notification: " . $e->getMessage(), [
                'krs_id' => $event->krs->id ?? null,
                'exception' => $e,
            ]);
        }
    }

    public function handlePeriodOpened(KrsPeriodOpenedEvent $event): void
    {
        try {
            // Safe queued fan-out to prevent blocking the transaction
            DispatchPeriodOpenedNotificationsJob::dispatch($event->period);
        } catch (\Throwable $e) {
            Log::error("Failed to dispatch period opened job: " . $e->getMessage(), [
                'period_id' => $event->period->id ?? null,
                'exception' => $e,
            ]);
        }
    }
}
