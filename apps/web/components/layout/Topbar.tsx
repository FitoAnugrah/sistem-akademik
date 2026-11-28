"use client";

import {
  Bell,
  Search,
  ChevronDown,
  LogOut,
  User,
  Settings,
  CheckCheck,
  ArrowRight,
  BookOpen,
  GraduationCap,
  CreditCard,
  FileText,
} from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useAuth, useHasRole } from "@/lib/auth/session";
import { getInitials } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { toast } from "@/hooks/useToast";
import * as DropdownMenu from "@radix-ui/react-dropdown-menu";
import { useNotifications } from "@/hooks/useNotifications";

interface TopbarProps {
  sidebarWidth: number;
}

export function Topbar({ sidebarWidth }: TopbarProps) {
  const { user, logout } = useAuth();
  const isStudent = useHasRole("student");
  const router = useRouter();
  const { notifications, unreadCount, markAsRead, markAllAsRead } = useNotifications({
    limit: 5,
    pollingIntervalMs: 45000,
  });

  const handleLogout = async () => {
    await logout();
    router.push("/login");
    toast({
      title: "Berhasil keluar",
      description: "Sampai jumpa!",
    });
  };

  return (
    <header
      className="fixed inset-x-0 top-0 z-20 flex h-14 items-center border-b bg-background/95 backdrop-blur"
      style={{ left: sidebarWidth }}
      aria-label="Topbar"
    >
      <div className="flex flex-1 items-center gap-4 px-4">
        {/* Search */}
        <div className="relative hidden max-w-sm flex-1 md:flex">
          <Search
            className="absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
          />
          <input
            type="search"
            placeholder="Cari..."
            className="h-9 w-full rounded-md border bg-muted/40 pl-8 pr-4 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-ring"
            aria-label="Cari halaman atau fitur"
          />
        </div>

        <div className="ml-auto flex items-center gap-2">
          {/* Notifications Popover */}
          <DropdownMenu.Root>
            <DropdownMenu.Trigger asChild>
              <Button
                variant="ghost"
                size="icon"
                aria-label={`Notifikasi${unreadCount > 0 ? ` (${unreadCount} belum dibaca)` : ""}`}
                className="relative text-foreground hover:bg-accent"
              >
                <Bell className="h-4 w-4" />
                {unreadCount > 0 && (
                  <span
                    className="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-bold text-destructive-foreground animate-in fade-in"
                    aria-label={`${unreadCount} notifikasi belum dibaca`}
                  >
                    {unreadCount > 99 ? "99+" : unreadCount}
                  </span>
                )}
              </Button>
            </DropdownMenu.Trigger>

            <DropdownMenu.Portal>
              <DropdownMenu.Content
                align="end"
                sideOffset={8}
                className="z-50 w-80 sm:w-96 rounded-xl border bg-popover p-0 shadow-lg text-popover-foreground"
              >
                <div className="flex items-center justify-between border-b px-4 py-3 bg-muted/30">
                  <div className="flex items-center gap-2">
                    <h4 className="text-sm font-semibold">Notifikasi</h4>
                    {unreadCount > 0 && (
                      <span className="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                        {unreadCount} Baru
                      </span>
                    )}
                  </div>
                  {unreadCount > 0 && (
                    <button
                      onClick={() => markAllAsRead()}
                      className="text-xs text-muted-foreground hover:text-primary transition-colors flex items-center gap-1"
                    >
                      <CheckCheck className="h-3.5 w-3.5" />
                      Tandai dibaca
                    </button>
                  )}
                </div>

                <div className="max-h-[360px] overflow-y-auto divide-y divide-border">
                  {notifications.length === 0 ? (
                    <div className="py-8 text-center text-sm text-muted-foreground">
                      <Bell className="mx-auto h-8 w-8 opacity-20 mb-2" />
                      Tidak ada notifikasi baru
                    </div>
                  ) : (
                    notifications.map((item) => (
                      <div
                        key={item.id}
                        onClick={() => {
                          if (!item.is_read) {
                            markAsRead(item.id);
                          }
                          if (item.action_url) {
                            router.push(item.action_url);
                          }
                        }}
                        className={`group relative flex cursor-pointer items-start gap-3 p-3.5 transition-colors hover:bg-muted/50 ${
                          !item.is_read ? "bg-primary/5" : ""
                        }`}
                      >
                        <div
                          className={`mt-0.5 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg text-xs ${
                            item.category === "krs"
                              ? "bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300"
                              : item.category === "grade"
                              ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300"
                              : item.category === "billing"
                              ? "bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300"
                              : item.category === "document"
                              ? "bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300"
                              : "bg-muted text-muted-foreground"
                          }`}
                        >
                          {item.category === "krs" ? (
                            <BookOpen className="h-3.5 w-3.5" />
                          ) : item.category === "grade" ? (
                            <GraduationCap className="h-3.5 w-3.5" />
                          ) : item.category === "billing" ? (
                            <CreditCard className="h-3.5 w-3.5" />
                          ) : item.category === "document" ? (
                            <FileText className="h-3.5 w-3.5" />
                          ) : (
                            <Bell className="h-3.5 w-3.5" />
                          )}
                        </div>

                        <div className="flex-1 min-w-0">
                          <div className="flex items-center justify-between gap-1">
                            <span className="text-xs font-semibold truncate text-foreground">
                              {item.title}
                            </span>
                            {!item.is_read && (
                              <span className="h-2 w-2 rounded-full bg-primary flex-shrink-0" />
                            )}
                          </div>
                          <p className="text-xs text-muted-foreground line-clamp-2 mt-0.5 leading-relaxed">
                            {item.message}
                          </p>
                          <span className="text-[10px] text-muted-foreground/70 mt-1 block">
                            {new Date(item.created_at).toLocaleDateString("id-ID", {
                              day: "numeric",
                              month: "short",
                              hour: "2-digit",
                              minute: "2-digit",
                            })}
                          </span>
                        </div>
                      </div>
                    ))
                  )}
                </div>

                <div className="border-t p-2 bg-muted/20">
                  <Link
                    href="/notifications"
                    className="flex w-full items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-medium text-primary hover:bg-primary/10 transition-colors"
                  >
                    Lihat Semua Notifikasi
                    <ArrowRight className="h-3 w-3" />
                  </Link>
                </div>
              </DropdownMenu.Content>
            </DropdownMenu.Portal>
          </DropdownMenu.Root>

          {/* User menu */}
          <DropdownMenu.Root>
            <DropdownMenu.Trigger asChild>
              <button
                className="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm font-medium transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                aria-label="Menu pengguna"
              >
                <div
                  className="flex h-7 w-7 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                  aria-hidden="true"
                >
                  {user ? getInitials(user.name) : "?"}
                </div>
                <span className="hidden max-w-[120px] truncate md:block">
                  {user?.name ?? ""}
                </span>
                <ChevronDown className="h-3.5 w-3.5 text-muted-foreground" aria-hidden="true" />
              </button>
            </DropdownMenu.Trigger>

            <DropdownMenu.Portal>
              <DropdownMenu.Content
                align="end"
                sideOffset={8}
                className="z-50 min-w-[180px] rounded-md border bg-popover p-1 shadow-md"
              >
                <div className="px-2 py-1.5">
                  <p className="text-xs font-medium text-foreground">
                    {user?.name}
                  </p>
                  <p className="text-xs text-muted-foreground">{user?.email}</p>
                </div>
                <DropdownMenu.Separator className="my-1 h-px bg-border" />
                {isStudent && (
                  <DropdownMenu.Item asChild>
                    <Link
                      href="/profile"
                      className="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-foreground outline-none hover:bg-accent"
                    >
                      <User className="h-4 w-4" aria-hidden="true" />
                      Profil Saya
                    </Link>
                  </DropdownMenu.Item>
                )}
                <DropdownMenu.Item asChild>
                  <Link
                    href="/notifications"
                    className="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-foreground outline-none hover:bg-accent"
                  >
                    <Settings className="h-4 w-4" aria-hidden="true" />
                    Preferensi Notifikasi
                  </Link>
                </DropdownMenu.Item>
                <DropdownMenu.Separator className="my-1 h-px bg-border" />
                <DropdownMenu.Item
                  onSelect={handleLogout}
                  className="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-destructive outline-none hover:bg-destructive/10"
                >
                  <LogOut className="h-4 w-4" aria-hidden="true" />
                  Keluar
                </DropdownMenu.Item>
              </DropdownMenu.Content>
            </DropdownMenu.Portal>
          </DropdownMenu.Root>
        </div>
      </div>
    </header>
  );
}
