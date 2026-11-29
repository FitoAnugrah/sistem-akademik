"use client";

import React, { useState } from "react";
import { usePathname, useRouter } from "next/navigation";
import { useAuth } from "@/lib/auth/session";
import { canAccessPath, extractRoleSlugs } from "@/lib/auth/roles";
import { Sidebar } from "./Sidebar";
import { Topbar } from "./Topbar";
import { PageLoading } from "@/components/common/LoadingSkeleton";
import { cn } from "@/lib/utils";

const SIDEBAR_COLLAPSED_WIDTH = 64;  // 16 * 4 = 64px (w-16)
const SIDEBAR_EXPANDED_WIDTH = 240;  // 60 * 4 = 240px (w-60)

interface AppShellProps {
  children: React.ReactNode;
}

/**
 * AppShell — the persistent application frame.
 *
 * Layout:
 *   Desktop: Fixed sidebar (collapsible) + Fixed topbar + Scrollable main content
 *   Mobile:  Compact topbar + Drawer sidebar (Phase 4 — currently sidebar is hidden)
 *
 * Per UI-UX-BRIEF.md §4.
 * Never uses h-screen — uses min-h-[100dvh] instead.
 */
export function AppShell({ children }: AppShellProps) {
  const { status, user } = useAuth();
  const router = useRouter();
  const pathname = usePathname();
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);

  const roleSlugs = extractRoleSlugs(user);
  const isAuthorized = status === "authenticated" && canAccessPath(roleSlugs, pathname);

  // Auth & Role guard — never redirect while auth is still loading
  React.useEffect(() => {
    if (status === "unauthenticated") {
      router.replace("/login");
      return;
    }

    if (status === "authenticated" && !canAccessPath(roleSlugs, pathname)) {
      router.replace("/unauthorized");
    }
  }, [status, roleSlugs, pathname, router]);

  // Auth loading state
  if (status === "loading") {
    return (
      <div className="flex min-h-[100dvh] items-center justify-center">
        <PageLoading label="Memverifikasi sesi..." />
      </div>
    );
  }

  // Redirecting state when unauthenticated (replaces blank screen null)
  if (status === "unauthenticated") {
    return (
      <div className="flex min-h-[100dvh] items-center justify-center">
        <PageLoading label="Sesi berakhir. Mengalihkan ke halaman login..." />
      </div>
    );
  }

  // Redirecting state when authenticated user lacks role permission for current route
  if (!isAuthorized) {
    return (
      <div className="flex min-h-[100dvh] items-center justify-center">
        <PageLoading label="Memeriksa hak akses halaman..." />
      </div>
    );
  }

  const sidebarWidth = sidebarCollapsed
    ? SIDEBAR_COLLAPSED_WIDTH
    : SIDEBAR_EXPANDED_WIDTH;

  return (
    <div className="relative min-h-[100dvh] bg-background">
      {/* Sidebar — desktop only */}
      <div className="hidden lg:block">
        <Sidebar
          collapsed={sidebarCollapsed}
          onToggle={() => setSidebarCollapsed((c) => !c)}
        />
      </div>

      {/* Topbar */}
      <Topbar sidebarWidth={sidebarWidth} />

      {/* Main content area */}
      <main
        className={cn(
          "flex flex-col min-h-[100dvh] pt-14 transition-all duration-300",
          "lg:pl-[var(--sidebar-width)]"
        )}
        style={
          {
            "--sidebar-width": `${sidebarWidth}px`,
          } as React.CSSProperties
        }
        id="main-content"
      >
        <div className="flex-1 p-6 lg:p-8">{children}</div>
      </main>
    </div>
  );
}
