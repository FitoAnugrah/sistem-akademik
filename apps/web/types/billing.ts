/**
 * Billing & Invoicing TypeScript Definitions.
 *
 * Established in Phase 7 for Student Billing, Invoice Breakdown, and Payment Portal.
 */

export type InvoiceStatus =
  | 'draft'
  | 'issued'
  | 'partially_paid'
  | 'paid'
  | 'overdue'
  | 'cancelled';

export interface InvoiceItem {
  id: string;
  code: string;
  description: string;
  quantity: number;
  unit_price: number;
  total: number;
  formatted_unit_price: string;
  formatted_total: string;
}

export interface InvoiceStudentSummary {
  id: string;
  nim: string;
  full_name: string;
  program_name?: string;
}

export interface InvoicePeriodSummary {
  id: string;
  code: string;
  name: string;
  year: string;
  term: string;
}

export interface Invoice {
  id: string;
  invoice_number: string;
  student_id: string;
  student?: InvoiceStudentSummary;
  academic_period_id?: string | null;
  academic_period?: InvoicePeriodSummary | null;
  status: InvoiceStatus;
  status_label: string;
  subtotal: number;
  discount: number;
  total: number;
  paid_total: number;
  remaining_balance: number;
  formatted_subtotal: string;
  formatted_discount: string;
  formatted_total: string;
  formatted_paid_total: string;
  formatted_remaining_balance: string;
  currency: string;
  notes?: string | null;
  issued_at: string;
  due_at: string;
  paid_at?: string | null;
  cancelled_at?: string | null;
  cancellation_reason?: string | null;
  is_overdue: boolean;
  is_payable: boolean;
  items?: InvoiceItem[];
  items_count?: number;
  created_at: string;
}

export interface BillingSummaryMeta {
  total_unpaid: number;
  total_paid: number;
  formatted_total_unpaid: string;
  formatted_total_paid: string;
  overdue_count: number;
  current_page?: number;
  per_page?: number;
  total?: number;
}

export interface BillingFilterParams {
  status?: string;
  academic_period_id?: string;
  page?: number;
  per_page?: number;
}
