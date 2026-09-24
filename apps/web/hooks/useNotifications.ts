"use client";

import { useState, useEffect, useCallback, useRef } from "react";
import {
  getNotifications,
  getUnreadCount,
  markNotificationAsRead as apiMarkAsRead,
  markAllNotificationsAsRead as apiMarkAllAsRead,
} from "@/lib/api/notifications";
import type { NotificationItem, NotificationFilterParams } from "@/types/notification";

interface UseNotificationsOptions {
  pollingIntervalMs?: number;
  initialCategory?: NotificationFilterParams["category"];
  limit?: number;
  autoFetch?: boolean;
}

export function useNotifications(options: UseNotificationsOptions = {}) {
  const {
    pollingIntervalMs = 45000, // 45 seconds polling
    initialCategory = "all",
    limit = 5,
    autoFetch = true,
  } = options;

  const [notifications, setNotifications] = useState<NotificationItem[]>([]);
  const [unreadCount, setUnreadCount] = useState<number>(0);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const pollTimerRef = useRef<NodeJS.Timeout | null>(null);

  const fetchSummary = useCallback(async () => {
    try {
      const [listRes, count] = await Promise.all([
        getNotifications({
          category: initialCategory !== "all" ? initialCategory : undefined,
          per_page: limit,
        }),
        getUnreadCount(),
      ]);

      setNotifications(listRes.items);
      setUnreadCount(count);
      setError(null);
    } catch (err: unknown) {
      // Quiet fail on background poll, keep existing state
      if (err instanceof Error) {
        setError(err.message);
      }
    } finally {
      setIsLoading(false);
    }
  }, [initialCategory, limit]);

  useEffect(() => {
    if (!autoFetch) return;

    fetchSummary();

    if (pollingIntervalMs > 0) {
      pollTimerRef.current = setInterval(() => {
        fetchSummary();
      }, pollingIntervalMs);
    }

    return () => {
      if (pollTimerRef.current) {
        clearInterval(pollTimerRef.current);
      }
    };
  }, [autoFetch, fetchSummary, pollingIntervalMs]);

  const markAsRead = async (id: string) => {
    try {
      await apiMarkAsRead(id);
      setNotifications((prev) =>
        prev.map((item) => (item.id === id ? { ...item, is_read: true, read_at: new Date().toISOString() } : item))
      );
      setUnreadCount((prev) => Math.max(0, prev - 1));
    } catch (err: unknown) {
      console.error("Failed to mark notification as read", err);
    }
  };

  const markAllAsRead = async () => {
    try {
      await apiMarkAllAsRead();
      setNotifications((prev) =>
        prev.map((item) => ({ ...item, is_read: true, read_at: new Date().toISOString() }))
      );
      setUnreadCount(0);
    } catch (err: unknown) {
      console.error("Failed to mark all notifications as read", err);
    }
  };

  return {
    notifications,
    unreadCount,
    isLoading,
    error,
    refresh: fetchSummary,
    markAsRead,
    markAllAsRead,
  };
}
