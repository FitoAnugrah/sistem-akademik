import apiClient, { initCsrf } from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type {
  CurrentKrs,
  KrsAvailableCourse,
  KrsCourseClassItem,
  KrsHistoryItem,
} from "@/types/krs";

/**
 * Fetch authenticated student's current KRS for active period.
 * Returns null if no draft or submission exists yet.
 */
export async function getCurrentKrs(): Promise<CurrentKrs | null> {
  const response = await apiClient.get<ApiResponse<CurrentKrs | null>>("/krs/current");
  return response.data.data;
}

/**
 * Fetch available course offerings in active period with enriched validation flags.
 */
export async function getAvailableCourses(): Promise<KrsAvailableCourse[]> {
  const response = await apiClient.get<ApiResponse<KrsAvailableCourse[]>>("/krs/available-courses");
  return response.data.data;
}

/**
 * Add a course class section to the student's current draft study plan.
 */
export async function addKrsItem(courseClassId: string): Promise<KrsCourseClassItem> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<KrsCourseClassItem>>("/krs/items", {
    course_class_id: courseClassId,
  });
  return response.data.data;
}

/**
 * Remove an item from the draft KRS.
 */
export async function removeKrsItem(krsItemId: string): Promise<void> {
  await initCsrf();
  await apiClient.delete(`/krs/items/${krsItemId}`);
}

/**
 * Submit draft KRS for academic review.
 */
export async function submitKrs(): Promise<CurrentKrs> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<CurrentKrs>>("/krs/submit");
  return response.data.data;
}

/**
 * Cancel a submitted KRS before review, reverting back to draft.
 */
export async function cancelKrs(): Promise<CurrentKrs> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<CurrentKrs>>("/krs/cancel");
  return response.data.data;
}

/**
 * Reopen a rejected KRS back to draft for student revision.
 */
export async function reopenKrs(): Promise<CurrentKrs> {
  await initCsrf();
  const response = await apiClient.post<ApiResponse<CurrentKrs>>("/krs/reopen");
  return response.data.data;
}

/**
 * Fetch historical KRS records for the authenticated student.
 */
export async function getKrsHistory(): Promise<KrsHistoryItem[]> {
  const response = await apiClient.get<ApiResponse<KrsHistoryItem[]>>("/krs/history");
  return response.data.data;
}
