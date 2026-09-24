<?php

namespace App\Jobs\Notification;

use App\DTOs\Notification\NotificationPayload;
use App\Models\AcademicPeriod;
use App\Models\Notification;
use App\Models\Student;
use App\Services\Notification\NotificationDispatcherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DispatchPeriodOpenedNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly AcademicPeriod $period
    ) {}

    /**
     * Execute the job: safe chunked recipient fan-out with per-recipient idempotency keys.
     */
    public function handle(NotificationDispatcherService $dispatcher): void
    {
        $termLabel = ucfirst($this->period->term);
        $yearLabel = $this->period->year . '/' . ($this->period->year + 1);
        $title = 'Periode Pengisian KRS Dibuka';
        $message = "Periode pengisian rencana studi untuk Semester {$termLabel} {$yearLabel} telah dibuka. Segera susun KRS Anda.";

        // Chunk students in batches of 200 to prevent memory exhaustion and execution timeout
        Student::with('user')
            ->where('academic_status', 'active')
            ->chunk(200, function ($students) use ($dispatcher, $title, $message) {
                foreach ($students as $student) {
                    if (!$student->user) {
                        continue;
                    }

                    $idempotencyKey = "krs_period_opened_{$this->period->id}_{$student->user->id}";

                    $payload = NotificationPayload::create(
                        category: Notification::CATEGORY_KRS,
                        type: 'krs.period_opened',
                        title: $title,
                        message: $message,
                        data: ['academic_period_id' => $this->period->id],
                        actionUrl: '/krs',
                        idempotencyKey: $idempotencyKey
                    );

                    $dispatcher->dispatch($student->user, $payload);
                }
            });
    }
}
