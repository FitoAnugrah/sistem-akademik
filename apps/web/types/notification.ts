/**
 * Notification system types mirroring Laravel 13 API resources.
 */

export type NotificationCategory = "krs" | "grade" | "billing" | "document" | "system";

export interface NotificationItem {
  id: string;
  category: NotificationCategory;
  category_label: string;
  type: string;
  title: string;
  message: string;
  data: Record<string, unknown> | null;
  action_url: string | null;
  is_read: boolean;
  read_at: string | null;
  created_at: string;
}

export interface NotificationPreferenceItem {
  category: NotificationCategory;
  category_label: string;
  channel: string;
  is_enabled: boolean;
}

export interface NotificationFilterParams {
  category?: NotificationCategory | "all";
  status?: "all" | "unread" | "read";
  page?: number;
  per_page?: number;
}

export interface NotificationsListResponse {
  items: NotificationItem[];
  unread_count: number;
  meta?: {
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
  };
}

export interface UnreadCountResponse {
  unread_count: number;
}

export interface UpdatePreferencePayload {
  category: NotificationCategory;
  is_enabled: boolean;
  channel?: string;
}
