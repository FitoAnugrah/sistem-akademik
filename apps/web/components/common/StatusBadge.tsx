import React from "react";
import { cn } from "@/lib/utils";

export type StatusVariant =
  | "active"
  | "leave"
  | "graduated"
  | "dismissed"
  | "inactive"
  | "upcoming"
  | "closed"
  | "open"
  | "cancelled"
  | "unavailable";

interface StatusBadgeProps {
  status: string;
  label?: string;
  className?: string;
}

const statusConfig: Record<
  string,
  { label: string; bg: string; text: string; dot: string }
> = {
  active: {
    label: "Aktif",
    bg: "bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60",
    text: "text-emerald-700 dark:text-emerald-300",
    dot: "bg-emerald-500",
  },
  leave: {
    label: "Cuti",
    bg: "bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60",
    text: "text-amber-700 dark:text-amber-300",
    dot: "bg-amber-500",
  },
  graduated: {
    label: "Lulus",
    bg: "bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/60",
    text: "text-blue-700 dark:text-blue-300",
    dot: "bg-blue-500",
  },
  dismissed: {
    label: "Dikeluarkan",
    bg: "bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60",
    text: "text-red-700 dark:text-red-300",
    dot: "bg-red-500",
  },
  inactive: {
    label: "Nonaktif",
    bg: "bg-zinc-100 dark:bg-zinc-900 border-zinc-200 dark:border-zinc-800",
    text: "text-zinc-600 dark:text-zinc-400",
    dot: "bg-zinc-400",
  },
  upcoming: {
    label: "Mendatang",
    bg: "bg-indigo-50 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-800/60",
    text: "text-indigo-700 dark:text-indigo-300",
    dot: "bg-indigo-500",
  },
  open: {
    label: "Dibuka",
    bg: "bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60",
    text: "text-emerald-700 dark:text-emerald-300",
    dot: "bg-emerald-500",
  },
  closed: {
    label: "Ditutup",
    bg: "bg-zinc-100 dark:bg-zinc-900 border-zinc-200 dark:border-zinc-800",
    text: "text-zinc-600 dark:text-zinc-400",
    dot: "bg-zinc-400",
  },
  cancelled: {
    label: "Dibatalkan",
    bg: "bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60",
    text: "text-red-700 dark:text-red-300",
    dot: "bg-red-500",
  },
  issued: {
    label: "Belum Dibayar",
    bg: "bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60",
    text: "text-amber-700 dark:text-amber-300",
    dot: "bg-amber-500",
  },
  paid: {
    label: "Lunas",
    bg: "bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60",
    text: "text-emerald-700 dark:text-emerald-300",
    dot: "bg-emerald-500",
  },
  partially_paid: {
    label: "Dibayar Sebagian",
    bg: "bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/60",
    text: "text-blue-700 dark:text-blue-300",
    dot: "bg-blue-500",
  },
  overdue: {
    label: "Jatuh Tempo",
    bg: "bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60",
    text: "text-rose-700 dark:text-rose-300",
    dot: "bg-rose-500",
  },
  draft: {
    label: "Draft",
    bg: "bg-zinc-100 dark:bg-zinc-900 border-zinc-200 dark:border-zinc-800",
    text: "text-zinc-600 dark:text-zinc-400",
    dot: "bg-zinc-400",
  },
  unavailable: {
    label: "Belum Tersedia",
    bg: "bg-muted/60 border-border",
    text: "text-muted-foreground",
    dot: "bg-muted-foreground",
  },
};

export function StatusBadge({ status, label, className }: StatusBadgeProps) {
  const normalizedKey = status.toLowerCase();
  const config = statusConfig[normalizedKey] ?? {
    label: label ?? status,
    bg: "bg-muted/50 border-border",
    text: "text-foreground",
    dot: "bg-muted-foreground",
  };

  const displayLabel = label ?? config.label;

  return (
    <span
      className={cn(
        "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors",
        config.bg,
        config.text,
        className
      )}
    >
      <span className={cn("size-1.5 rounded-full", config.dot)} />
      {displayLabel}
    </span>
  );
}
