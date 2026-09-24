import apiClient, { initCsrf } from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type { AcademicPeriod } from "@/types/academic";
import type {
  StudentProfile,
  UpdateProfilePayload,
  StudentDashboardSummary,
  StudentScheduleItem,
} from "@/types/student";

/**
 * Fetch authenticated student profile.
 */
export async function getStudentProfile(): Promise<StudentProfile> {
  const response = await apiClient.get<ApiResponse<StudentProfile>>("/student/profile");
  return response.data.data;
}

/**
 * Update authenticated student editable contact fields.
 */
export async function updateStudentProfile(
  payload: UpdateProfilePayload
): Promise<StudentProfile> {
  await initCsrf();
  const response = await apiClient.patch<ApiResponse<StudentProfile>>(
    "/student/profile",
    payload
  );
  return response.data.data;
}

/**
 * Fetch authenticated student dashboard summary.
 */
export async function getDashboardSummary(): Promise<StudentDashboardSummary> {
  const response = await apiClient.get<ApiResponse<StudentDashboardSummary>>(
    "/dashboard/summary"
  );
  return response.data.data;
}

/**
 * Fetch authenticated student schedules.
 */
export async function getStudentSchedules(params?: {
  academic_period_id?: string;
  day_of_week?: number;
}): Promise<StudentScheduleItem[]> {
  const response = await apiClient.get<ApiResponse<StudentScheduleItem[]>>(
    "/student/schedules",
    { params }
  );
  return response.data.data;
}

/**
 * Fetch academic periods for filter selector.
 */
export async function getAcademicPeriods(): Promise<AcademicPeriod[]> {
  const response = await apiClient.get<ApiResponse<AcademicPeriod[]>>(
    "/academic-periods"
  );
  return response.data.data;
}
