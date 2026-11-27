"use client";

import React, { useState, useTransition, useCallback } from "react";
import {
  Bell,
  BookOpen,
  GraduationCap,
  CreditCard,
  FileText,
  RotateCw,
  CheckCheck,
  ChevronRight,
  X,
  Settings2,
} from "lucide-react";
import { PageHeader } from "@/components/common/PageHeader";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/common/EmptyState";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { cn } from "@/lib/utils";
import {
  getNotifications,
  markNotificationAsRead,
  markAllNotificationsAsRead,
  getNotificationPreferences,
  updateNotificationPreference,
} from "@/lib/api/notifications";
import type {
  NotificationItem,
  NotificationCategory,
  NotificationFilterParams,
  NotificationPreferenceItem,
} from "@/types/notification";
import { useRouter } from "next/navigation";

// ─── Tab definitions ─────────────────────────────────────────────────────────

type TabKey = "all" | "unread" | NotificationCategory;

const TABS: { key: TabKey; label: string }[] = [
  { key: "all", label: "Semua" },
  { key: "unread", label: "Belum Dibaca" },
  { key: "krs", label: "KRS" },
  { key: "grade", label: "Nilai" },
  { key: "billing", label: "Pembayaran" },
  { key: "document", label: "Dokumen" },
];

// ─── Category icon helper ─────────────────────────────────────────────────────

function CategoryIcon({ category }: { category: NotificationCategory }) {
  const base = "h-4 w-4";
  if (category === "krs") return <BookOpen className={base} />;
  if (category === "grade") return <GraduationCap className={base} />;
  if (category === "billing") return <CreditCard className={base} />;
  if (category === "document") return <FileText className={base} />;
  return <Bell className={base} />;
}

const CATEGORY_COLORS: Record<string, string> = {
  krs: "bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300",
  grade: "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300",
  billing: "bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300",
  document: "bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300",
  system: "bg-muted text-muted-foreground",
};

// ─── Single notification card ─────────────────────────────────────────────────

function NotificationCard({
  item,
  onMarkRead,
}: {
  item: NotificationItem;
  onMarkRead: (id: string) => void;
}) {
  const router = useRouter();

  return (
    <div
      className={cn(
        "group relative flex cursor-pointer items-start gap-4 rounded-xl border p-4 transition-all hover:shadow-sm",
        !item.is_read
          ? "border-primary/20 bg-primary/5 hover:bg-primary/10"
          : "border-border bg-card hover:bg-muted/30"
      )}
      onClick={() => {
        if (!item.is_read) onMarkRead(item.id);
        if (item.action_url) router.push(item.action_url);
      }}
    >
      {/* Category Icon */}
      <div
        className={cn(
          "mt-0.5 flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl",
          CATEGORY_COLORS[item.category] ?? "bg-muted text-muted-foreground"
        )}
      >
        <CategoryIcon category={item.category} />
      </div>

      {/* Content */}
      <div className="flex-1 min-w-0">
        <div className="flex items-start justify-between gap-2">
          <div className="min-w-0 flex-1">
            <div className="flex items-center gap-2 flex-wrap">
              <h3
                className={cn(
                  "text-sm font-semibold leading-tight",
                  !item.is_read ? "text-foreground" : "text-foreground/90"
                )}
              >
                {item.title}
              </h3>
              <span className="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium border border-current/20 text-muted-foreground">
                {item.category_label}
              </span>
              {!item.is_read && (
                <span className="h-2 w-2 rounded-full bg-primary flex-shrink-0" />
              )}
            </div>
            <p className="mt-1 text-sm text-muted-foreground leading-relaxed line-clamp-2">
              {item.message}
            </p>
            <span className="mt-1.5 block text-xs text-muted-foreground/70">
              {new Date(item.created_at).toLocaleDateString("id-ID", {
                weekday: "short",
                day: "numeric",
                month: "long",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
              })}
            </span>
          </div>

          {/* Mark as read button */}
          {!item.is_read && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onMarkRead(item.id);
              }}
              title="Tandai telah dibaca"
              className="flex-shrink-0 rounded-lg p-1.5 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 hover:bg-primary/10 hover:text-primary"
            >
              <X className="h-3.5 w-3.5" />
            </button>
          )}

          {item.action_url && (
            <ChevronRight className="h-4 w-4 flex-shrink-0 text-muted-foreground/50 mt-0.5" />
          )}
        </div>
      </div>
    </div>
  );
}

// ─── Preference toggle card ───────────────────────────────────────────────────

const PREF_CATEGORIES = [
  {
    category: "krs" as NotificationCategory,
    label: "KRS",
    description: "Penerimaan, persetujuan, dan penolakan pengajuan KRS",
    Icon: BookOpen,
    color: "text-blue-600",
  },
  {
    category: "grade" as NotificationCategory,
    label: "Nilai",
    description: "Publikasi hasil nilai mata kuliah",
    Icon: GraduationCap,
    color: "text-emerald-600",
  },
  {
    category: "billing" as NotificationCategory,
    label: "Pembayaran",
    description: "Tagihan baru, konfirmasi pembayaran, dan status pembayaran",
    Icon: CreditCard,
    color: "text-amber-600",
  },
  {
    category: "document" as NotificationCategory,
    label: "Dokumen",
    description: "Dokumen akademik dan keuangan baru tersedia",
    Icon: FileText,
    color: "text-purple-600",
  },
];

function PreferencesPanel({
  preferences,
  loading,
  onToggle,
}: {
  preferences: NotificationPreferenceItem[];
  loading: boolean;
  onToggle: (category: NotificationCategory, isEnabled: boolean) => void;
}) {
  const getEnabled = (cat: NotificationCategory) => {
    const pref = preferences.find((p) => p.category === cat && p.channel === "in_app");
    return pref ? pref.is_enabled : true; // default to enabled
  };

  return (
    <div className="rounded-xl border bg-card p-5">
      <div className="mb-4 flex items-center gap-2">
        <Settings2 className="h-4 w-4 text-muted-foreground" />
        <h2 className="text-sm font-semibold text-foreground">Preferensi Notifikasi</h2>
      </div>
      <p className="mb-4 text-xs text-muted-foreground">
        Kelola jenis notifikasi yang ingin Anda terima di aplikasi ini.
      </p>

      <div className="space-y-3">
        {PREF_CATEGORIES.map(({ category, label, description, Icon, color }) => {
          const enabled = getEnabled(category);
          return (
            <div
              key={category}
              className="flex items-center justify-between gap-4 rounded-lg border bg-background p-3"
            >
              <div className="flex items-center gap-3 min-w-0">
                <Icon className={cn("h-4 w-4 flex-shrink-0", color)} />
                <div className="min-w-0">
                  <p className="text-sm font-medium text-foreground">{label}</p>
                  <p className="text-xs text-muted-foreground line-clamp-1">{description}</p>
                </div>
              </div>
              <button
                disabled={loading}
                onClick={() => onToggle(category, !enabled)}
                role="switch"
                aria-checked={enabled}
                aria-label={`${enabled ? "Nonaktifkan" : "Aktifkan"} notifikasi ${label}`}
                className={cn(
                  "relative h-6 w-11 flex-shrink-0 rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50",
                  enabled ? "bg-primary" : "bg-muted-foreground/30"
                )}
              >
                <span
                  className={cn(
                    "absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform",
                    enabled ? "translate-x-5" : "translate-x-0"
                  )}
                />
              </button>
            </div>
          );
        })}
      </div>
    </div>
  );
}

// ─── Main page ────────────────────────────────────────────────────────────────

export default function NotificationsPage() {
  const [activeTab, setActiveTab] = useState<TabKey>("all");
  const [notifications, setNotifications] = useState<NotificationItem[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [preferences, setPreferences] = useState<NotificationPreferenceItem[]>([]);
  const [prefLoading, setPrefLoading] = useState(true);
  const [, startTransition] = useTransition();

  const fetchNotifications = useCallback(async (tab: TabKey) => {
    setIsLoading(true);
    try {
      const params: NotificationFilterParams = {
        per_page: 50,
      };

      if (tab === "unread") {
        params.status = "unread";
      } else if (tab !== "all") {
        params.category = tab as NotificationCategory;
      }

      const res = await getNotifications(params);
      setNotifications(res.items);
      setUnreadCount(res.unread_count);
    } catch (err) {
      console.error(err);
    } finally {
      setIsLoading(false);
    }
  }, []);

  // Initial data load
  React.useEffect(() => {
    let cancelled = false;
    const params: NotificationFilterParams = { per_page: 50 };
    if (activeTab === "unread") {
      params.status = "unread";
    } else if (activeTab !== "all") {
      params.category = activeTab as NotificationCategory;
    }

    getNotifications(params)
      .then((res) => {
        if (!cancelled) {
          setNotifications(res.items);
          setUnreadCount(res.unread_count);
        }
      })
      .catch((err) => {
        console.error(err);
      })
      .finally(() => {
        if (!cancelled) {
          setIsLoading(false);
        }
      });

    return () => {
      cancelled = true;
    };
  }, [activeTab]);

  React.useEffect(() => {
    let cancelled = false;
    getNotificationPreferences()
      .then((prefs) => {
        if (!cancelled) {
          setPreferences(prefs);
        }
      })
      .catch((err) => {
        console.error(err);
      })
      .finally(() => {
        if (!cancelled) {
          setPrefLoading(false);
        }
      });

    return () => {
      cancelled = true;
    };
  }, []);

  const handleMarkRead = async (id: string) => {
    try {
      await markNotificationAsRead(id);
      setNotifications((prev) =>
        prev.map((n) =>
          n.id === id ? { ...n, is_read: true, read_at: new Date().toISOString() } : n
        )
      );
      setUnreadCount((prev) => Math.max(0, prev - 1));
    } catch (err) {
      console.error(err);
    }
  };

  const handleMarkAllRead = async () => {
    try {
      await markAllNotificationsAsRead();
      setNotifications((prev) =>
        prev.map((n) => ({ ...n, is_read: true, read_at: new Date().toISOString() }))
      );
      setUnreadCount(0);
    } catch (err) {
      console.error(err);
    }
  };

  const handleTogglePref = async (category: NotificationCategory, isEnabled: boolean) => {
    setPrefLoading(true);
    try {
      const updated = await updateNotificationPreference({
        category,
        is_enabled: isEnabled,
        channel: "in_app",
      });
      setPreferences(updated);
    } catch (err) {
      console.error(err);
    } finally {
      setPrefLoading(false);
    }
  };

  const handleTabChange = (tab: TabKey) => {
    startTransition(() => {
      setActiveTab(tab);
    });
  };

  return (
    <div className="space-y-6">
      {/* Page header */}
      <PageHeader
        title="Notifikasi"
        description="Pantau semua aktivitas akademik, keuangan, dan dokumen Anda."
        badge={
          unreadCount > 0 ? (
            <span className="rounded-full bg-destructive px-2 py-0.5 text-xs font-bold text-destructive-foreground">
              {unreadCount}
            </span>
          ) : undefined
        }
        actions={
          <div className="flex items-center gap-2">
            {unreadCount > 0 && (
              <Button
                variant="outline"
                size="sm"
                onClick={handleMarkAllRead}
                className="gap-2"
              >
                <CheckCheck className="h-4 w-4" />
                Tandai Semua Dibaca
              </Button>
            )}
            <Button
              variant="outline"
              size="sm"
              onClick={() => fetchNotifications(activeTab)}
              disabled={isLoading}
              className="gap-2"
            >
              <RotateCw className={cn("h-4 w-4", isLoading && "animate-spin")} />
              Perbarui
            </Button>
          </div>
        }
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Main notification list — 2/3 width on desktop */}
        <div className="lg:col-span-2 space-y-4">
          {/* Filter Tabs */}
          <div className="border-b border-border">
            <nav
              className="flex gap-1 overflow-x-auto pb-px scrollbar-hide"
              aria-label="Filter notifikasi"
            >
              {TABS.map((tab) => {
                const isActive = activeTab === tab.key;
                return (
                  <button
                    key={tab.key}
                    onClick={() => handleTabChange(tab.key)}
                    className={cn(
                      "whitespace-nowrap rounded-t-md px-3 py-2.5 text-sm font-medium transition-colors border-b-2",
                      isActive
                        ? "border-primary text-primary"
                        : "border-transparent text-muted-foreground hover:text-foreground hover:border-border"
                    )}
                  >
                    {tab.label}
                    {tab.key === "unread" && unreadCount > 0 && (
                      <span className="ml-1.5 rounded-full bg-primary/15 px-1.5 py-px text-[10px] font-bold text-primary">
                        {unreadCount}
                      </span>
                    )}
                  </button>
                );
              })}
            </nav>
          </div>

          {/* List content */}
          {isLoading ? (
            <div className="space-y-3">
              {[...Array(5)].map((_, i) => (
                <Skeleton key={i} className="h-24 w-full rounded-xl" />
              ))}
            </div>
          ) : notifications.length === 0 ? (
            <EmptyState
              icon={Bell}
              title="Tidak Ada Notifikasi"
              description={
                activeTab === "unread"
                  ? "Semua notifikasi sudah dibaca."
                  : "Belum ada notifikasi pada kategori ini."
              }
            />
          ) : (
            <div className="space-y-2">
              {notifications.map((item) => (
                <NotificationCard
                  key={item.id}
                  item={item}
                  onMarkRead={handleMarkRead}
                />
              ))}
            </div>
          )}
        </div>

        {/* Preferences sidebar — 1/3 width on desktop */}
        <div className="space-y-4">
          <PreferencesPanel
            preferences={preferences}
            loading={prefLoading}
            onToggle={handleTogglePref}
          />
        </div>
      </div>
    </div>
  );
}
