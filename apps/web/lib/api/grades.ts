import apiClient from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type { KhsData, GradeSummary } from "@/types/grades";

/**
 * Fetch published KHS (Kartu Hasil Studi) for the authenticated student
 * for a specific academic period.
 *
 * @param academicPeriodId  UUID of the academic period. If omitted, the API
 *                          defaults to the active period or the most recent one.
 */
export async function getStudentKhs(
  academicPeriodId?: string
): Promise<KhsData> {
  const response = await apiClient.get<ApiResponse<KhsData>>("/grades", {
    params: academicPeriodId ? { academic_period_id: academicPeriodId } : {},
  });
  return response.data.data;
}

/**
 * Fetch cumulative academic summary (IPK, total credits, IPS history)
 * for the authenticated student. Uses best-attempt retake policy.
 */
export async function getGradeSummary(): Promise<GradeSummary> {
  const response = await apiClient.get<ApiResponse<GradeSummary>>(
    "/grades/summary"
  );
  return response.data.data;
}

/**
 * Trigger browser download of the authenticated student's KHS PDF
 * for the given academic period.
 *
 * Returns the raw Blob so the caller can create an object URL.
 */
export async function downloadKhsPdf(periodId: string): Promise<Blob> {
  const response = await apiClient.get(
    `/grades/khs/${periodId}/download`,
    { responseType: "blob" }
  );
  return response.data as Blob;
}
