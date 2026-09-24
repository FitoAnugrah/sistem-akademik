"use client";

import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
} from "react";
import apiClient, { getApiErrorMessage, initCsrf } from "@/lib/api/client";
import type { LoginCredentials, UserResource } from "@/types/api";

// ============================================================
// Types
// ============================================================

export type AuthStatus = "loading" | "authenticated" | "unauthenticated";

/**
 * Lightweight client-side cookie for UX routing hints ONLY.
 * NEVER used as a security boundary — real auth is always verified by /api/v1/auth/me.
 */
export const AUTH_MARKER_COOKIE = "academic_logged_in";

export function setAuthMarker(): void {
  if (typeof document !== "undefined") {
    document.cookie = `${AUTH_MARKER_COOKIE}=true; path=/; max-age=${60 * 60 * 24 * 7}; SameSite=Lax`;
  }
}

export function clearAuthMarker(): void {
  if (typeof document !== "undefined") {
    document.cookie = `${AUTH_MARKER_COOKIE}=; path=/; max-age=0; SameSite=Lax`;
  }
}

interface AuthContextValue {
  user: UserResource | null;
  status: AuthStatus;
  login: (credentials: LoginCredentials) => Promise<void>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
  forgotPassword: (email: string) => Promise<string>;
  resetPassword: (payload: {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
  }) => Promise<string>;
}

// ============================================================
// Context
// ============================================================

const AuthContext = createContext<AuthContextValue | null>(null);

// ============================================================
// Provider
// ============================================================

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<UserResource | null>(null);
  const [status, setStatus] = useState<AuthStatus>("loading");

  /** Fetch the currently authenticated user from /api/v1/auth/me */
  const refreshUser = useCallback(async () => {
    try {
      const response = await apiClient.get<{ success: boolean; data: UserResource }>(
        "/auth/me"
      );
      setUser(response.data.data);
      setStatus("authenticated");
      setAuthMarker();
    } catch {
      clearAuthMarker();
      setUser(null);
      setStatus("unauthenticated");
    }
  }, []);

  /** Initialize session on mount — check if already authenticated */
  useEffect(() => {
    let isMounted = true;

    const checkSession = async () => {
      try {
        const response = await apiClient.get<{ success: boolean; data: UserResource }>(
          "/auth/me"
        );
        if (isMounted) {
          setUser(response.data.data);
          setStatus("authenticated");
          setAuthMarker();
        }
      } catch {
        if (isMounted) {
          clearAuthMarker();
          setUser(null);
          setStatus("unauthenticated");
        }
      }
    };

    void checkSession();

    return () => {
      isMounted = false;
    };
  }, []);

  /** Login: fetch CSRF cookie, then post credentials */
  const login = useCallback(
    async (credentials: LoginCredentials) => {
      await initCsrf();
      await apiClient.post("/auth/login", credentials);
      await refreshUser();
    },
    [refreshUser]
  );

  /** Logout: post to logout endpoint, clear local state and auth marker */
  const logout = useCallback(async () => {
    try {
      await apiClient.post("/auth/logout");
    } catch {
      // Swallow — always clear local state
    } finally {
      clearAuthMarker();
      setUser(null);
      setStatus("unauthenticated");
    }
  }, []);

  /** Forgot password: request reset link */
  const forgotPassword = useCallback(async (email: string): Promise<string> => {
    await initCsrf();
    const res = await apiClient.post<{ success: boolean; message: string }>(
      "/auth/forgot-password",
      { email }
    );
    return res.data.message;
  }, []);

  /** Reset password: confirm new password */
  const resetPassword = useCallback(
    async (payload: {
      token: string;
      email: string;
      password: string;
      password_confirmation: string;
    }): Promise<string> => {
      await initCsrf();
      const res = await apiClient.post<{ success: boolean; message: string }>(
        "/auth/reset-password",
        payload
      );
      return res.data.message;
    },
    []
  );

  return (
    <AuthContext.Provider
      value={{
        user,
        status,
        login,
        logout,
        refreshUser,
        forgotPassword,
        resetPassword,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

// ============================================================
// Hook
// ============================================================

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth must be used within <AuthProvider>");
  }
  return ctx;
}

/**
 * Check if the authenticated user has a given role.
 */
export function useHasRole(roleSlug: string): boolean {
  const { user } = useAuth();
  return user?.roles.some((r) => r.slug === roleSlug) ?? false;
}

export { getApiErrorMessage };
