/**
 * Shared API types for the Academic Portal.
 * All types mirror the Laravel ApiResponse and API Resources.
 */

// ============================================================
// Base API response envelope
// ============================================================

export interface ApiResponse<T = null> {
  success: boolean;
  message: string;
  data: T;
  meta?: Record<string, unknown>;
}

export interface PaginatedResponse<T> {
  success: boolean;
  message: string;
  data: {
    items: T[];
    meta: PaginationMeta;
    links: PaginationLinks;
  };
}

export interface PaginationMeta {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
}

export interface PaginationLinks {
  first: string | null;
  last: string | null;
  prev: string | null;
  next: string | null;
}

export interface ApiValidationError {
  success: false;
  message: string;
  errors: Record<string, string[]>;
}

// ============================================================
// Auth types
// ============================================================

export interface UserResource {
  id: string;
  name: string;
  email: string;
  roles: RoleResource[];
  created_at: string;
  updated_at: string;
}

export interface RoleResource {
  id: string;
  name: string;
  slug: string;
}

export interface LoginCredentials {
  email: string;
  password: string;
  remember?: boolean;
}

export interface LoginResponse {
  user: UserResource;
}

export interface ForgotPasswordPayload {
  email: string;
}

export interface ResetPasswordPayload {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
}

// ============================================================
// Common enums
// ============================================================

export type StudentStatus = "active" | "leave" | "graduated" | "dismissed" | "inactive";

export type KrsStatus = "draft" | "submitted" | "approved" | "rejected";

export type InvoiceStatus =
  | "draft"
  | "issued"
  | "partially_paid"
  | "paid"
  | "overdue"
  | "cancelled";

export type TransactionStatus =
  | "pending"
  | "processing"
  | "paid"
  | "failed"
  | "expired"
  | "cancelled"
  | "refunded";

// ============================================================
// Role slugs
// ============================================================

export type RoleSlug =
  | "student"
  | "lecturer"
  | "academic_admin"
  | "finance"
  | "super_admin";
