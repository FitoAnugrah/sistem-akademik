import apiClient from "@/lib/api/client";
import type { ApiResponse } from "@/types/api";
import type {
  DocumentItem,
  DocumentDownloadResult,
  DocumentFilterParams,
} from "@/types/document";

/**
 * Fetch list of documents belonging to the authenticated student.
 */
export async function getStudentDocuments(
  params?: DocumentFilterParams
): Promise<DocumentItem[]> {
  const response = await apiClient.get<ApiResponse<DocumentItem[]>>("/documents", {
    params: {
      category: params?.category && params.category !== "all" ? params.category : undefined,
      status: params?.status,
      page: params?.page,
      per_page: params?.per_page ?? 20,
    },
  });

  return response.data.data ?? [];
}

/**
 * Fetch single document metadata by ID.
 */
export async function getDocumentDetail(id: string): Promise<DocumentItem> {
  const response = await apiClient.get<ApiResponse<DocumentItem>>(`/documents/${id}`);
  return response.data.data;
}

/**
 * Request signed temporary download URL for a document.
 */
export async function getDocumentDownloadUrl(
  id: string
): Promise<DocumentDownloadResult> {
  const response = await apiClient.get<ApiResponse<DocumentDownloadResult>>(
    `/documents/${id}/download`
  );
  return response.data.data;
}
