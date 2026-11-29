"use client";

import React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  User,
  Calendar,
  BookOpen,
  BarChart2,
  CreditCard,
  FileText,
  Bell,
  ClipboardCheck,
  Upload,
  Receipt,
  ChevronLeft,
  GraduationCap,
  Users,
  Database,
  Award,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { useAuth } from "@/lib/auth/session";
import {
  extractRoleSlugs,
  getNavItemsForRoles,
  type NavItemConfig,
} from "@/lib/auth/roles";

const ICON_MAP: Record<NavItemConfig["iconKey"], React.ComponentType<{ className?: string }>> = {
  dashboard: LayoutDashboard,
  profile: User,
  schedule: Calendar,
  krs: BookOpen,
  grades: BarChart2,
  billing: CreditCard,
  documents: FileText,
  notifications: Bell,
  admin_krs: ClipboardCheck,
  admin_invoices: Receipt,
  admin_documents: Upload,
  admin_users: Users,
  admin_master: Database,
  admin_grades: Award,
  lecturer_classes: BarChart2,
};

// ============================================================
// Sidebar
// ============================================================

interface SidebarProps {
  collapsed: boolean;
  onToggle: () => void;
}

export function Sidebar({ collapsed, onToggle }: SidebarProps) {
  const pathname = usePathname();
  const { user } = useAuth();
  const roleSlugs = extractRoleSlugs(user);
  const { main: navItems, bottom: bottomNavItems } = getNavItemsForRoles(roleSlugs);

  const isActive = (href: string) =>
    href === "/dashboard"
      ? pathname === href
      : pathname === href || pathname.startsWith(`${href}/`);

  return (
    <aside
      className={cn(
        "fixed inset-y-0 left-0 z-30 flex flex-col border-r transition-all duration-300",
        "bg-sidebar text-sidebar-foreground",
        collapsed ? "w-16" : "w-60"
      )}
      aria-label="Sidebar navigasi utama"
    >
      {/* Logo / Brand */}
      <div
        className={cn(
          "flex h-14 items-center border-b border-sidebar-border px-3",
          collapsed ? "justify-center" : "justify-between"
        )}
      >
        {!collapsed && (
          <div className="flex items-center gap-2">
            <div className="flex h-7 w-7 items-center justify-center rounded-md bg-primary">
              <GraduationCap className="h-4 w-4 text-primary-foreground" />
            </div>
            <span className="text-sm font-semibold text-white">
              Academic Portal
            </span>
          </div>
        )}
        {collapsed && (
          <div className="flex h-7 w-7 items-center justify-center rounded-md bg-primary">
            <GraduationCap className="h-4 w-4 text-primary-foreground" />
          </div>
        )}
        <button
          onClick={onToggle}
          className={cn(
            "flex h-7 w-7 items-center justify-center rounded-md transition-colors hover:bg-sidebar-hover",
            collapsed && "hidden"
          )}
          aria-label={collapsed ? "Perluas sidebar" : "Perkecil sidebar"}
        >
          <ChevronLeft
            className={cn(
              "h-4 w-4 transition-transform duration-300",
              collapsed && "rotate-180"
            )}
          />
        </button>
      </div>

      {/* Navigation */}
      <nav className="flex flex-1 flex-col gap-1 overflow-y-auto p-2">
        {navItems.map((item) => {
          const active = isActive(item.href);
          const Icon = ICON_MAP[item.iconKey];
          return (
            <Link
              key={item.href}
              href={item.href}
              className={cn(
                "flex h-9 items-center gap-3 rounded-md px-2.5 text-sm font-medium transition-colors",
                active
                  ? "bg-sidebar-active text-sidebar-active-foreground"
                  : "text-sidebar-foreground hover:bg-sidebar-hover hover:text-white",
                collapsed && "justify-center px-2"
              )}
              title={collapsed ? item.label : undefined}
              aria-current={active ? "page" : undefined}
            >
              <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
              {!collapsed && <span>{item.label}</span>}
            </Link>
          );
        })}
      </nav>

      {/* Bottom navigation */}
      <div className="border-t border-sidebar-border p-2">
        {bottomNavItems.map((item) => {
          const active = isActive(item.href);
          const Icon = ICON_MAP[item.iconKey];
          return (
            <Link
              key={item.href}
              href={item.href}
              className={cn(
                "flex h-9 items-center gap-3 rounded-md px-2.5 text-sm font-medium transition-colors",
                active
                  ? "bg-sidebar-active text-sidebar-active-foreground"
                  : "text-sidebar-foreground hover:bg-sidebar-hover hover:text-white",
                collapsed && "justify-center px-2"
              )}
              title={collapsed ? item.label : undefined}
              aria-current={active ? "page" : undefined}
            >
              <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
              {!collapsed && <span>{item.label}</span>}
            </Link>
          );
        })}
      </div>
    </aside>
  );
}
