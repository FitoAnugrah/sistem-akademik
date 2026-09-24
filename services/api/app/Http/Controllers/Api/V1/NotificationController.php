<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Notification\UpdateNotificationPreferenceRequest;
use App\Http\Resources\Notification\NotificationPreferenceResource;
use App\Http\Resources\Notification\NotificationResource;
use App\Models\Notification;
use App\Services\Notification\NotificationPreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationPreferenceService $preferenceService
    ) {}

    /**
     * List paginated notifications for the authenticated user.
     * Supports filtering by category and status (unread, read, all).
     *
     * GET /api/v1/notifications
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $status = $request->query('status', 'all');
        if ($status === 'unread') {
            $query->unread();
        } elseif ($status === 'read') {
            $query->read();
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $notifications = $query->paginate($perPage);

        $unreadCount = Notification::where('user_id', $user->id)->unread()->count();

        $resourceCollection = NotificationResource::collection($notifications)->response()->getData(true);

        return ApiResponse::success(
            $resourceCollection['data'],
            'Daftar notifikasi berhasil diambil.',
            200,
            array_merge($resourceCollection['meta'] ?? [], [
                'unread_count' => $unreadCount,
            ])
        );
    }

    /**
     * Lightweight endpoint returning current unread count for badges.
     *
     * GET /api/v1/notifications/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $unreadCount = Notification::where('user_id', $request->user()->id)->unread()->count();

        return ApiResponse::success([
            'unread_count' => $unreadCount,
        ], 'Jumlah notifikasi belum dibaca berhasil diambil.');
    }

    /**
     * Mark a single notification as read.
     *
     * PATCH /api/v1/notifications/{id}/read
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return ApiResponse::error('Notifikasi tidak ditemukan.', 404);
        }

        // Strict server-side IDOR prevention
        if ($notification->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses ke notifikasi ini.', 403);
        }

        Gate::authorize('update', $notification);

        $notification->markAsRead();

        return ApiResponse::success(
            new NotificationResource($notification),
            'Notifikasi berhasil ditandai telah dibaca.'
        );
    }

    /**
     * Mark all unread notifications belonging to the user as read.
     *
     * POST /api/v1/notifications/mark-all-read
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();

        $updatedCount = Notification::where('user_id', $user->id)
            ->unread()
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return ApiResponse::success([
            'updated_count' => $updatedCount,
        ], "Berhasil menandai {$updatedCount} notifikasi sebagai telah dibaca.");
    }

    /**
     * Get user category notification preferences.
     *
     * GET /api/v1/notifications/preferences
     */
    public function preferences(Request $request): JsonResponse
    {
        $preferences = $this->preferenceService->getPreferencesForUser($request->user());

        return ApiResponse::success(
            NotificationPreferenceResource::collection($preferences),
            'Preferensi notifikasi berhasil diambil.'
        );
    }

    /**
     * Update user category notification preference.
     *
     * PATCH /api/v1/notifications/preferences
     */
    public function updatePreference(UpdateNotificationPreferenceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $preference = $this->preferenceService->setPreference(
            user: $request->user(),
            category: $validated['category'],
            isEnabled: (bool) $validated['is_enabled'],
            channel: $validated['channel'] ?? 'in_app'
        );

        $allPreferences = $this->preferenceService->getPreferencesForUser($request->user());

        return ApiResponse::success(
            NotificationPreferenceResource::collection($allPreferences),
            'Preferensi notifikasi berhasil diperbarui.'
        );
    }
}
