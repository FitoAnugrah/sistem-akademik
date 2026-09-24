<?php

namespace App\Listeners\Notification;

use App\DTOs\Notification\NotificationPayload;
use App\Events\Document\DocumentAvailableEvent;
use App\Models\Notification;
use App\Services\Notification\NotificationDispatcherService;
use Illuminate\Support\Facades\Log;

class SendDocumentNotificationListener
{
    public function __construct(
        protected NotificationDispatcherService $dispatcher
    ) {}

    public function handle(DocumentAvailableEvent $event): void
    {
        try {
            $document = $event->document;
            $document->loadMissing(['student.user']);

            $user = $document->student?->user;
            if (!$user) {
                return;
            }

            $idempotencyKey = "doc_available_{$document->id}_{$user->id}";

            $payload = NotificationPayload::create(
                category: Notification::CATEGORY_DOCUMENT,
                type: 'document.available',
                title: 'Dokumen Baru Tersedia',
                message: "Berkas \"{$document->title}\" ({$document->category_label}) telah diunggah ke arsip dokumen Anda.",
                data: [
                    'document_id' => $document->id,
                    'category'    => $document->category,
                ],
                actionUrl: "/documents/{$document->id}",
                idempotencyKey: $idempotencyKey
            );

            $this->dispatcher->dispatch($user, $payload);
        } catch (\Throwable $e) {
            Log::error("Failed to send document available notification: " . $e->getMessage(), [
                'document_id' => $event->document->id ?? null,
                'exception' => $e,
            ]);
        }
    }
}
