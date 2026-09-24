import apiClient from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type {
  NotificationItem,
  NotificationPreferenceItem,
  NotificationFilterParams,
  NotificationsListResponse,
  UnreadCountResponse,
  UpdatePreferencePayload,
} from "@/types/notification";

/**
 * Fetch paginated list of notifications for the current user.
 */
export async function getNotifications(
  params?: NotificationFilterParams
): Promise<NotificationsListResponse> {
  const response = await apiClient.get<ApiResponse<NotificationItem[]>>("/notifications", {
    params: {
      category: params?.category && params.category !== "all" ? params.category : undefined,
      status: params?.status && params.status !== "all" ? params.status : undefined,
      page: params?.page,
      per_page: params?.per_page ?? 15,
    },
  });

  const rawMeta = response.data.meta as {
    unread_count?: number;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
  } | undefined;

  return {
    items: response.data.data ?? [],
    unread_count: rawMeta?.unread_count ?? 0,
    meta: {
      current_page: rawMeta?.current_page,
      last_page: rawMeta?.last_page,
      per_page: rawMeta?.per_page,
      total: rawMeta?.total,
    },
  };
}

/**
 * Fetch lightweight unread notification count.
 */
export async function getUnreadCount(): Promise<number> {
  const response = await apiClient.get<ApiResponse<UnreadCountResponse>>(
    "/notifications/unread-count"
  );
  return response.data.data?.unread_count ?? 0;
}

/**
 * Mark a single notification as read.
 */
export async function markNotificationAsRead(id: string): Promise<NotificationItem> {
  const response = await apiClient.patch<ApiResponse<NotificationItem>>(
    `/notifications/${id}/read`
  );
  return response.data.data;
}

/**
 * Mark all notifications belonging to the current user as read.
 */
export async function markAllNotificationsAsRead(): Promise<number> {
  const response = await apiClient.post<ApiResponse<{ updated_count: number }>>(
    "/notifications/mark-all-read"
  );
  return response.data.data?.updated_count ?? 0;
}

/**
 * Get category notification preferences for current user.
 */
export async function getNotificationPreferences(): Promise<NotificationPreferenceItem[]> {
  const response = await apiClient.get<ApiResponse<NotificationPreferenceItem[]>>(
    "/notifications/preferences"
  );
  return response.data.data ?? [];
}

/**
 * Update a category notification preference for current user.
 */
export async function updateNotificationPreference(
  payload: UpdatePreferencePayload
): Promise<NotificationPreferenceItem[]> {
  const response = await apiClient.patch<ApiResponse<NotificationPreferenceItem[]>>(
    "/notifications/preferences",
    payload
  );
  return response.data.data ?? [];
}
