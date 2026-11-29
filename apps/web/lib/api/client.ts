import axios, { AxiosError, type AxiosInstance } from "axios";
import { getApiBaseUrl } from "@/lib/utils";

/**
 * Axios instance pre-configured for the Academic Portal API.
 *
 * - Base URL from NEXT_PUBLIC_API_BASE_URL
 * - withCredentials: true for Sanctum cookie-based auth
 * - JSON headers
 * - Automatic XSRF-TOKEN header via cookie (Axios handles this)
 */
const apiClient: AxiosInstance = axios.create({
  baseURL: getApiBaseUrl(),
  withCredentials: true, // Required for Sanctum cookie auth
  withXSRFToken: true,   // Auto-send XSRF-TOKEN from cookie
  headers: {
    "Content-Type": "application/json",
    Accept: "application/json",
  },
  timeout: 30_000,
});

/**
 * Global response interceptor:
 * Clear the lightweight client routing hint on 401 Unauthorized responses.
 * (UX hint only — actual authentication is enforced by Laravel Sanctum).
 */
apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      if (typeof document !== "undefined") {
        document.cookie = "academic_logged_in=; path=/; max-age=0; SameSite=Lax";
      }
    }
    return Promise.reject(error);
  }
);

/**
 * Initialize Sanctum CSRF cookie before any state-mutating requests.
 * Call this once before the first authenticated request (e.g., login).
 */
export async function initCsrf(): Promise<void> {
  const apiUrl = getApiBaseUrl();
  // The CSRF cookie endpoint is at the web root, not /api/v1
  const sanctumUrl = apiUrl.replace(/\/api\/v1\/?$/, "");
  await axios.get(`${sanctumUrl}/sanctum/csrf-cookie`, {
    withCredentials: true,
  });
}

/**
 * Type-safe API error helper.
 */
export function isApiError(error: unknown): error is AxiosError {
  return axios.isAxiosError(error);
}

/**
 * Extract user-facing message from an API error response.
 */
export function getApiErrorMessage(error: unknown): string {
  if (isApiError(error)) {
    const data = error.response?.data as Record<string, unknown> | undefined;
    if (data?.message && typeof data.message === "string") {
      return data.message;
    }
    if (error.response?.status === 422) {
      return "Data yang dikirim tidak valid. Periksa kembali isian form.";
    }
    if (error.response?.status === 401) {
      return "Sesi Anda telah berakhir. Silakan login kembali.";
    }
    if (error.response?.status === 403) {
      return "Anda tidak memiliki akses untuk melakukan tindakan ini.";
    }
    if (error.response?.status === 429) {
      return "Terlalu banyak permintaan. Coba lagi dalam beberapa saat.";
    }
    if (error.response?.status && error.response.status >= 500) {
      return "Terjadi kesalahan pada server. Coba lagi nanti.";
    }
  }
  return "Terjadi kesalahan yang tidak terduga.";
}

export default apiClient;
