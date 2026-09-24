import apiClient from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type {
  Invoice,
  InvoiceItem,
  BillingFilterParams,
  BillingSummaryMeta,
} from "@/types/billing";

/**
 * Fetch list of invoices for the authenticated student.
 */
export async function getStudentInvoices(
  params?: BillingFilterParams
): Promise<{
  invoices: Invoice[];
  meta?: BillingSummaryMeta;
}> {
  const response = await apiClient.get<ApiResponse<Invoice[]>>("/invoices", {
    params: {
      status: params?.status && params.status !== "all" ? params.status : undefined,
      academic_period_id: params?.academic_period_id,
      page: params?.page,
      per_page: params?.per_page ?? 20,
    },
  });

  return {
    invoices: response.data.data ?? [],
    meta: (response.data.meta as unknown as BillingSummaryMeta) ?? undefined,
  };
}

/**
 * Fetch detailed invoice by ID for the authenticated student.
 */
export async function getStudentInvoiceDetail(id: string): Promise<Invoice> {
  const response = await apiClient.get<ApiResponse<Invoice>>(`/invoices/${id}`);
  return response.data.data;
}

/**
 * Fetch line items of a specific invoice.
 */
export async function getInvoiceItems(id: string): Promise<InvoiceItem[]> {
  const response = await apiClient.get<ApiResponse<InvoiceItem[]>>(
    `/invoices/${id}/items`
  );
  return response.data.data ?? [];
}

export interface PaymentInitiationResult {
  transaction_id: string;
  checkout_token: string;
  checkout_url: string;
  invoice_id: string;
  invoice_number: string;
  amount: number;
  formatted_amount: string;
  currency: string;
}

/**
 * Initiate online gateway checkout session for an invoice.
 */
export async function initiateInvoicePayment(
  invoiceId: string
): Promise<PaymentInitiationResult> {
  const response = await apiClient.post<ApiResponse<PaymentInitiationResult>>(
    `/invoices/${invoiceId}/pay`
  );
  return response.data.data;
}

