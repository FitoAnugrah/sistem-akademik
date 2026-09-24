<?php

namespace App\Listeners\Notification;

use App\DTOs\Notification\NotificationPayload;
use App\Events\Grade\GradesPublishedEvent;
use App\Models\Notification;
use App\Models\User;
use App\Services\Notification\NotificationDispatcherService;
use Illuminate\Support\Facades\Log;

class SendGradeNotificationListener
{
    public function __construct(
        protected NotificationDispatcherService $dispatcher
    ) {}

    public function handle(GradesPublishedEvent $event): void
    {
        try {
            $courseClass = $event->courseClass;
            $courseClass->loadMissing(['course']);

            $courseName = $courseClass->course->name ?? 'Mata Kuliah';
            $classCode = $courseClass->class_code ?? 'A';
            $title = 'Nilai Resmi Diumumkan';
            $message = "Nilai resmi untuk mata kuliah {$courseName} (Kelas {$classCode}) telah dipublikasikan oleh dosen pengampu.";

            $users = User::whereIn('id', $event->studentUserIds->all())->get();

            foreach ($users as $user) {
                $idempotencyKey = "grade_pub_{$courseClass->id}_{$user->id}";

                $payload = NotificationPayload::create(
                    category: Notification::CATEGORY_GRADE,
                    type: 'grade.published',
                    title: $title,
                    message: $message,
                    data: [
                        'course_class_id' => $courseClass->id,
                        'course_name'     => $courseName,
                    ],
                    actionUrl: '/grades',
                    idempotencyKey: $idempotencyKey
                );

                $this->dispatcher->dispatch($user, $payload);
            }
        } catch (\Throwable $e) {
            Log::error("Failed to send grade publication notification: " . $e->getMessage(), [
                'course_class_id' => $event->courseClass->id ?? null,
                'exception' => $e,
            ]);
        }
    }
}
