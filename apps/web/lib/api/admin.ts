import apiClient, { initCsrf } from "@/lib/api/client";
import {
  normalizeClassGradesResponse,
  type ClassGradeRow,
} from "./grades-parser";
import type { ApiResponse } from "@/types/api";
import type { DocumentCategory, DocumentItem } from "@/types/document";
import type { Invoice } from "@/types/billing";

export interface AdminKrsSubmission {
  id: string;
  status: "draft" | "submitted" | "approved" | "rejected";
  total_credits: number;
  items_count?: number;
  submitted_at: string | null;
  approved_at: string | null;
  rejection_reason: string | null;
  student: {
    id: string;
    nim: string;
    full_name: string;
    program?: {
      id: string;
      name: string;
      degree: string;
    } | null;
  } | null;
  academic_period: {
    id: string;
    code: string;
    name: string;
    semester?: string;
    academic_year?: string;
  } | null;
}

export interface LecturerClassSummary {
  id: string;
  class_code: string;
  capacity: number;
  status: string;
  enrolled_count: number;
  published_count: number;
  draft_count: number;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  } | null;
  academic_period: {
    id: string;
    code: string;
    name: string;
  } | null;
}

export { normalizeClassGradesResponse, type ClassGradeRow };

export interface StorageHealthResult {
  status: string;
  driver: string;
  latency_ms: number;
  timestamp: string;
}

export async function getAdminKrsList(params?: {
  status?: string;
  per_page?: number;
}): Promise<{ items: AdminKrsSubmission[]; total: number }> {
  const response = await apiClient.get<
    ApiResponse<{ data: AdminKrsSubmission[]; meta?: { total?: number }; total?: number }>
  >("/admin/krs", { params });
  const payload = response.data.data;
  const items = Array.isArray(payload) ? payload : payload?.data ?? [];
  const total = Array.isArray(payload)
    ? payload.length
    : payload?.meta?.total ?? payload?.total ?? items.length;
  return { items, total };
}

export async function approveAdminKrs(krsId: string): Promise<AdminKrsSubmission> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<AdminKrsSubmission>>(
    `/admin/krs/${krsId}/approve`
  );
  return response.data.data;
}

export async function rejectAdminKrs(
  krsId: string,
  reason: string
): Promise<AdminKrsSubmission> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<AdminKrsSubmission>>(
    `/admin/krs/${krsId}/reject`,
    { reason }
  );
  return response.data.data;
}

export interface AdminInvoiceSummary {
  total_invoices: number;
  paid_count: number;
  unpaid_count: number;
  overdue_count: number;
  draft_count: number;
  cancelled_count: number;
  total_billed_amount: number;
  total_paid_amount: number;
  total_remaining_balance: number;
}

export async function getAdminInvoiceSummary(): Promise<AdminInvoiceSummary> {
  const response = await apiClient.get<ApiResponse<AdminInvoiceSummary>>(
    "/admin/invoices/summary"
  );
  return response.data.data;
}

export async function getAdminInvoices(params?: {
  status?: string;
  per_page?: number;
}): Promise<{ invoices: Invoice[]; total: number }> {
  const response = await apiClient.get<ApiResponse<Invoice[]>>("/admin/invoices", {
    params: {
      status: params?.status && params.status !== "all" ? params.status : undefined,
      per_page: params?.per_page ?? 20,
    },
  });
  const invoices = response.data.data ?? [];
  const total =
    (response.data.meta as { total?: number } | undefined)?.total ?? invoices.length;
  return { invoices, total };
}

export async function cancelAdminInvoice(
  invoiceId: string,
  reason?: string
): Promise<Invoice> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<Invoice>>(
    `/admin/invoices/${invoiceId}/cancel`,
    reason ? { reason } : {}
  );
  return response.data.data;
}

export async function uploadAdminDocument(formData: FormData): Promise<DocumentItem> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<DocumentItem>>(
    "/admin/documents",
    formData,
    {
      headers: {
        "Content-Type": "multipart/form-data",
      },
    }
  );
  return response.data.data;
}

export async function getStorageHealth(): Promise<StorageHealthResult> {
  const response = await apiClient.get<ApiResponse<StorageHealthResult>>(
    "/health/storage"
  );
  return response.data.data;
}

export async function getLecturerClasses(params?: {
  academic_period_id?: string;
}): Promise<LecturerClassSummary[]> {
  const response = await apiClient.get<ApiResponse<LecturerClassSummary[]>>(
    "/lecturer/classes",
    { params }
  );
  return response.data.data ?? [];
}

export async function getClassGrades(classId: string): Promise<ClassGradeRow[]> {
  const response = await apiClient.get<ApiResponse<ClassGradeRow[]>>(
    `/lecturer/classes/${classId}/grades`
  );
  return normalizeClassGradesResponse(response.data.data);
}

export async function saveClassGrades(
  classId: string,
  grades: { student_id: string; numeric_value: number }[]
): Promise<void> {
  await initCsrf();
  await apiClient.post(`/lecturer/classes/${classId}/grades`, { grades });
}

export async function publishClassGrades(classId: string): Promise<void> {
  await initCsrf();
  await apiClient.post(`/lecturer/classes/${classId}/grades/publish`);
}

export async function getMasterCounts(): Promise<{
  periodsCount: number;
  coursesCount: number;
  lecturersCount: number;
  classesCount: number;
}> {
  const [periodsRes, coursesRes, lecturersRes, classesRes] = await Promise.all([
    apiClient.get<ApiResponse<unknown[]>>("/academic-periods"),
    apiClient.get<ApiResponse<unknown[]>>("/courses", { params: { per_page: 1 } }),
    apiClient.get<ApiResponse<unknown[]>>("/lecturers", { params: { per_page: 1 } }),
    apiClient.get<ApiResponse<unknown[]>>("/course-classes", { params: { per_page: 1 } }),
  ]);

  const readTotal = (res: { data: ApiResponse<unknown[]> }): number => {
    const metaTotal = (res.data.meta as { total?: unknown } | undefined)?.total;
    if (typeof metaTotal === "number") return metaTotal;
    return Array.isArray(res.data.data) ? res.data.data.length : 0;
  };

  return {
    periodsCount: readTotal(periodsRes),
    coursesCount: readTotal(coursesRes),
    lecturersCount: readTotal(lecturersRes),
    classesCount: readTotal(classesRes),
  };
}

export type { DocumentCategory };

// ============================================================
// Super Admin: User Management
// ============================================================

export interface AdminUserItem {
  id: string;
  name: string;
  email: string;
  status: "active" | "inactive";
  roles: { id: string; name: string; slug: string }[];
  student: {
    id: string;
    nim: string;
    program_id: string;
    program_name: string | null;
    current_semester: number;
    academic_status: string;
  } | null;
  lecturer: {
    id: string;
    lecturer_number: string;
    phone: string | null;
  } | null;
  created_at: string | null;
}

export async function getAdminUsers(params?: {
  role?: string;
  status?: string;
  search?: string;
  per_page?: number;
}): Promise<{ items: AdminUserItem[]; total: number }> {
  const res = await apiClient.get<ApiResponse<AdminUserItem[]>>("/admin/users", { params });
  return {
    items: res.data.data ?? [],
    total: (res.data.meta as { total?: number } | undefined)?.total ?? 0,
  };
}

export async function createAdminUser(payload: Record<string, unknown>): Promise<AdminUserItem> {
  await initCsrf();
  const res = await apiClient.post<ApiResponse<AdminUserItem>>("/admin/users", payload);
  return res.data.data;
}

export async function updateAdminUser(id: string, payload: Record<string, unknown>): Promise<AdminUserItem> {
  await initCsrf();
  const res = await apiClient.patch<ApiResponse<AdminUserItem>>(`/admin/users/${id}`, payload);
  return res.data.data;
}

export async function deleteAdminUser(id: string): Promise<void> {
  await initCsrf();
  await apiClient.delete(`/admin/users/${id}`);
}

// ============================================================
// Super Admin: Master Data CRUD
// ============================================================

export type MasterResourceKey =
  | "faculties"
  | "programs"
  | "academic-periods"
  | "courses"
  | "rooms"
  | "course-classes"
  | "schedules";

export async function getMasterList<T = Record<string, unknown>>(
  resource: MasterResourceKey,
  params?: Record<string, unknown>
): Promise<T[]> {
  const res = await apiClient.get<ApiResponse<T[]>>(`/${resource}`, {
    params: { per_page: 100, ...params },
  });
  return res.data.data ?? [];
}

export async function createMasterRecord<T = Record<string, unknown>>(
  resource: MasterResourceKey,
  payload: Record<string, unknown>
): Promise<T> {
  await initCsrf();
  const res = await apiClient.post<ApiResponse<T>>(`/admin/master/${resource}`, payload);
  return res.data.data;
}

export async function updateMasterRecord<T = Record<string, unknown>>(
  resource: MasterResourceKey,
  id: string,
  payload: Record<string, unknown>
): Promise<T> {
  await initCsrf();
  const res = await apiClient.patch<ApiResponse<T>>(`/admin/master/${resource}/${id}`, payload);
  return res.data.data;
}

export async function deleteMasterRecord(resource: MasterResourceKey, id: string): Promise<void> {
  await initCsrf();
  await apiClient.delete(`/admin/master/${resource}/${id}`);
}

// ============================================================
// Super Admin & Finance: Invoices Create / Record Payment
// ============================================================

export async function createAdminInvoice(payload: {
  student_id: string;
  academic_period_id: string;
  due_at: string;
  notes?: string;
  items: { code: string; description: string; quantity: number; unit_price: number }[];
}): Promise<Invoice> {
  await initCsrf();
  const res = await apiClient.post<ApiResponse<Invoice>>("/admin/invoices", payload);
  return res.data.data;
}

export async function recordAdminManualPayment(
  invoiceId: string,
  payload: { amount: number; note?: string }
): Promise<Invoice> {
  await initCsrf();
  const res = await apiClient.post<ApiResponse<Invoice>>(
    `/admin/invoices/${invoiceId}/payments`,
    payload
  );
  return res.data.data;
}

// ============================================================
// Super Admin & Finance: Documents List / Delete
// ============================================================

export async function getAdminDocuments(params?: {
  category?: string;
  search?: string;
  per_page?: number;
}): Promise<DocumentItem[]> {
  const res = await apiClient.get<ApiResponse<DocumentItem[]>>("/admin/documents", { params });
  return res.data.data ?? [];
}

export async function deleteAdminDocument(id: string): Promise<void> {
  await initCsrf();
  await apiClient.delete(`/admin/documents/${id}`);
}

// ============================================================
// Super Admin: Grades List & Override
// ============================================================

export interface AdminGradeItem {
  id: string;
  numeric_value: number | null;
  letter_value: string | null;
  grade_point: number | null;
  status: string;
  published_at: string | null;
  student: { id: string; nim: string; full_name: string } | null;
  course_class: {
    id: string;
    class_code: string;
    course: { code: string; name: string; credits: number } | null;
    academic_period: { id: string; name: string } | null;
  } | null;
}

export async function getAdminGrades(params?: {
  search?: string;
  status?: string;
  per_page?: number;
}): Promise<AdminGradeItem[]> {
  const res = await apiClient.get<ApiResponse<AdminGradeItem[]>>("/admin/grades", { params });
  return res.data.data ?? [];
}

export async function overrideAdminGrade(
  gradeId: string,
  payload: { numeric_value: number; reason: string }
): Promise<void> {
  await initCsrf();
  await apiClient.post(`/admin/grades/${gradeId}/override`, payload);
}
