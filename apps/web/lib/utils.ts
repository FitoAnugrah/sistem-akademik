import { type ClassValue, clsx } from "clsx";
import { twMerge } from "tailwind-merge";

/**
 * Merge Tailwind CSS classes with conflict resolution.
 * Use this for all conditional className logic.
 */
export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

/**
 * Format a number as Indonesian Rupiah.
 * Financial amounts are stored as BIGINT minor units (cents).
 * @param amountInMinorUnits — amount in minor currency units (e.g. 5000000 = Rp 50.000)
 */
export function formatRupiah(amountInMinorUnits: number): string {
  const amount = amountInMinorUnits / 100;
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
}

/**
 * Format a date string or Date object to Indonesian locale.
 */
export function formatDate(
  date: string | Date,
  options?: Intl.DateTimeFormatOptions
): string {
  const d = typeof date === "string" ? new Date(date) : date;
  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
    ...options,
  }).format(d);
}

/**
 * Format a datetime string to Indonesian locale with time.
 */
export function formatDateTime(date: string | Date): string {
  return formatDate(date, {
    day: "numeric",
    month: "long",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

/**
 * Get initials from a full name (max 2 chars).
 */
export function getInitials(name: string): string {
  return name
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((n) => n[0].toUpperCase())
    .join("");
}

/**
 * Safe access to NEXT_PUBLIC_API_BASE_URL with environment-aware fallback.
 * In production (behind Nginx reverse proxy), defaults to relative `/api/v1`
 * so the browser never calls `localhost:8000` on the user's own device.
 */
export function getApiBaseUrl(): string {
  const configured = process.env.NEXT_PUBLIC_API_BASE_URL?.trim();
  if (configured) {
    return configured.replace(/\/+$/, "");
  }
  return process.env.NODE_ENV === "production"
    ? "/api/v1"
    : "http://localhost:8000/api/v1";
}
