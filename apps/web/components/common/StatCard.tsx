import React from "react";
import type { LucideIcon } from "lucide-react";
import { cn } from "@/lib/utils";

interface StatCardProps {
  title: string;
  value: string | number | null;
  icon: LucideIcon;
  subtitle?: string;
  isAvailable?: boolean;
  note?: string;
  className?: string;
}

export function StatCard({
  title,
  value,
  icon: Icon,
  subtitle,
  isAvailable = true,
  note,
  className,
}: StatCardProps) {
  return (
    <div
      className={cn(
        "relative overflow-hidden rounded-xl border bg-card p-5 shadow-sm transition-all duration-200 hover:shadow-md",
        !isAvailable && "bg-muted/20 border-dashed border-border/80",
        className
      )}
    >
      <div className="flex items-center justify-between">
        <span className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
          {title}
        </span>
        <div
          className={cn(
            "flex size-9 items-center justify-center rounded-lg border",
            isAvailable
              ? "bg-primary/10 border-primary/20 text-primary"
              : "bg-muted border-border text-muted-foreground"
          )}
        >
          <Icon className="size-4.5" />
        </div>
      </div>

      <div className="mt-3">
        {isAvailable && value !== null ? (
          <div className="text-2xl font-bold tracking-tight text-foreground sm:text-3xl">
            {value}
          </div>
        ) : (
          <div className="flex items-center gap-2">
            <span className="text-2xl font-semibold text-muted-foreground/60">—</span>
            <span className="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
              Belum tersedia
            </span>
          </div>
        )}

        {(subtitle || note) && (
          <p className="mt-1.5 text-xs text-muted-foreground">
            {isAvailable ? subtitle : note ?? "Fitur belum diimplementasikan."}
          </p>
        )}
      </div>
    </div>
  );
}
