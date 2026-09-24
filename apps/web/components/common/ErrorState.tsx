import { AlertTriangle, RefreshCw, WifiOff, ShieldOff } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

interface ErrorStateProps {
  title?: string;
  description?: string;
  onRetry?: () => void;
  variant?: "error" | "network" | "permission";
  className?: string;
}

/**
 * ErrorState — shown when a request fails.
 * Per UX copy rules: avoid "Something went wrong" or "Error 500".
 * Per RULES.md §9: every async interaction needs an error state.
 */
export function ErrorState({
  title,
  description,
  onRetry,
  variant = "error",
  className,
}: ErrorStateProps) {
  const config = {
    error: {
      Icon: AlertTriangle,
      defaultTitle: "Terjadi Kesalahan",
      defaultDescription:
        "Data tidak dapat dimuat. Silakan coba kembali.",
      iconClass: "text-destructive",
      bgClass: "bg-destructive/10",
    },
    network: {
      Icon: WifiOff,
      defaultTitle: "Koneksi Bermasalah",
      defaultDescription:
        "Periksa koneksi internet Anda, lalu coba lagi.",
      iconClass: "text-warning",
      bgClass: "bg-warning/10",
    },
    permission: {
      Icon: ShieldOff,
      defaultTitle: "Akses Ditolak",
      defaultDescription:
        "Anda tidak memiliki izin untuk melihat halaman ini.",
      iconClass: "text-muted-foreground",
      bgClass: "bg-muted",
    },
  }[variant];

  const { Icon, defaultTitle, defaultDescription, iconClass, bgClass } = config;

  return (
    <div
      className={cn(
        "flex min-h-[300px] flex-col items-center justify-center gap-4 rounded-lg border bg-card px-8 py-12 text-center",
        className
      )}
      role="alert"
    >
      <div className={cn("flex h-14 w-14 items-center justify-center rounded-full", bgClass)}>
        <Icon className={cn("h-7 w-7", iconClass)} aria-hidden="true" />
      </div>
      <div className="space-y-1.5">
        <h3 className="text-sm font-semibold text-foreground">
          {title ?? defaultTitle}
        </h3>
        <p className="text-sm text-muted-foreground">
          {description ?? defaultDescription}
        </p>
      </div>
      {onRetry && (
        <Button variant="outline" size="sm" onClick={onRetry}>
          <RefreshCw className="mr-2 h-4 w-4" />
          Coba Lagi
        </Button>
      )}
    </div>
  );
}
