# AUTH RUNTIME FIX REPORT

**Date:** 2026-09-21  
**Author:** AI Agent  
**Status:** COMPLETED & VERIFIED  
**Target:** Authentication Session Runtime Failure & Host Consistency Resolution  

---

## 1. Executive Summary

This report documents the implementation and verification of the fix for the runtime authentication failure observed when accessing `http://localhost:3000`.

### Symptoms Addressed
1. Opening `http://localhost:3000` navigated to `/dashboard` instead of `/login`.
2. `/dashboard` loaded as a completely blank screen.
3. Browser console recorded `GET http://127.0.0.1:8000/api/v1/auth/me -> 401 Unauthorized`.
4. Navigating to `/login` was blocked, automatically redirecting back to `/dashboard`.

### Results Achieved
- **100% Host Consistency**: API base URL, Laravel App URL, Sanctum stateful domains, and frontend URLs are aligned on `http://localhost:8000` and `http://localhost:3000`.
- **Middleware Trap Broken**: Next.js middleware no longer uses guest session cookies as proof of authentication. `/login` is permanently accessible and never blocked.
- **AppShell Blank Screen Replaced**: Unauthenticated state displays clear visual feedback (`"Sesi berakhir. Mengalihkan ke halaman login..."`) and replaces history to `/login` cleanly without redirect loops.
- **Lightweight Routing Hint Cookie**: `academic_logged_in` provides an edge/client UX routing hint (set only on valid login, wiped on 401/logout). Real authentication remains 100% enforced by Laravel Sanctum.
- **Root Route Resilient**: `app/page.tsx` routes unauthenticated and expired sessions directly to `/login`, and authenticated users to `/dashboard`.
- **All Verifications Passed**:
  - 6/6 automated frontend runtime tests passed.
  - 249/249 backend tests passed.
  - TypeScript check: 0 errors.
  - Next.js production build: 14/14 static and dynamic routes compiled cleanly.
  - Full browser verification completed with video and screenshot artifacts.

---

## 2. Root Cause Analysis

1. **Blind Trust in Laravel Guest Session Cookie (`academic_session`)**:
   Laravel issues an `academic_session` cookie for every request (including unauthenticated guests for CSRF tracking). Next.js `middleware.ts` previously checked `request.cookies.get("academic_session")`. Because a guest cookie was present, middleware falsely assumed the user was logged in.
2. **Infinite Redirect Deadlock**:
   - `middleware.ts` saw `academic_session` on `/login` and redirected to `/dashboard`.
   - On `/dashboard`, `AppShell` saw `/api/v1/auth/me` return 401, rendered `null` (blank screen), and called `router.push("/login")`.
   - `middleware.ts` intercepted `/login` and redirected back to `/dashboard`.
3. **Host Mismatch (`localhost` vs `127.0.0.1`)**:
   - Web frontend was opened on `http://localhost:3000`.
   - API calls targeted `http://127.0.0.1:8000`.
   - Browser cross-origin cookie policies (RFC 6265) prevented cookies stored for `localhost` from being transmitted to `127.0.0.1:8000`, causing `/auth/me` to fail with 401 even if a session existed.

---

## 3. Exact Files and Code Modifications

### 1. `services/api/.env`
- **Line 5**: Changed `APP_URL=http://localhost` to `APP_URL=http://localhost:8000`.
- **Line 68**: Updated `SANCTUM_STATEFUL_DOMAINS` to:
  ```env
  SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,localhost:8000,127.0.0.1,127.0.0.1:3000,127.0.0.1:8000
  ```
- Executed `php artisan config:clear` and restarted Laravel on `http://localhost:8000`.

### 2. `apps/web/middleware.ts`
- **Before**:
  - Checked `request.cookies.get("academic_session") || ...`
  - Blocked `/login` if cookie existed: `if (sessionCookie && isGuestOnlyPath) return NextResponse.redirect("/dashboard")`.
- **After**:
  - Public/auth paths (`/login`, `/forgot-password`, `/reset-password`, `/unauthorized`) are **always accessible**.
  - Checks the lightweight client/server UX routing hint `academic_logged_in`:
    ```ts
    const hasAuthMarker = request.cookies.get("academic_logged_in")?.value === "true";
    ```
  - If `!hasAuthMarker && !isPublicPath`, redirects to `/login` with `redirect` query parameter.
  - Completely removed the guest-only path redirect that was trapping users.

### 3. `apps/web/components/layout/AppShell.tsx`
- **Before**:
  - Lines 34–38: `router.push("/login")`.
  - Lines 50–52: `if (status === "unauthenticated") return null;` (caused the blank screen).
- **After**:
  - Changed `router.push` to `router.replace("/login")` to prevent back-button loops.
  - Replaced `return null;` with active user feedback:
    ```tsx
    if (status === "unauthenticated") {
      return (
        <div className="flex min-h-[100dvh] items-center justify-center">
          <PageLoading label="Sesi berakhir. Mengalihkan ke halaman login..." />
        </div>
      );
    }
    ```

### 4. `apps/web/lib/auth/session.tsx`
- Added UX routing hint helpers:
  ```ts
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
  ```
- Integrated `setAuthMarker()` on confirmed authenticated user in `refreshUser()` and `checkSession()`.
- Integrated `clearAuthMarker()` on unauthenticated/error in `refreshUser()`, `checkSession()`, and `logout()`.

### 5. `apps/web/lib/api/client.ts`
- Added Axios response interceptor for 401 Unauthorized:
  ```ts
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
  ```

### 6. `apps/web/app/page.tsx`
- **Before**:
  ```tsx
  export default function RootPage() { redirect("/dashboard"); }
  ```
- **After**:
  ```tsx
  export default async function RootPage() {
    const cookieStore = await cookies();
    const isAuthenticated = cookieStore.get("academic_logged_in")?.value === "true";

    if (isAuthenticated) {
      redirect("/dashboard");
    } else {
      redirect("/login");
    }
  }
  ```

### 7. `apps/web/package.json` & `apps/web/tests/auth-runtime.test.mjs`
- Added `"test": "node --test tests/**/*.test.mjs"`.
- Created comprehensive automated test suite covering all route protection and session scenarios.

---

## 4. Behavior Comparison

| Flow / Scenario | Before Fix | After Fix |
|---|---|---|
| **Root (`/`) without session** | Redirects to `/dashboard` -> 401 -> Blank screen | Clean 307 redirect to `/login` |
| **Root (`/`) with stale cookie** | Redirects to `/dashboard` -> 401 -> Infinite loop | Clean 307 redirect to `/login` |
| **Direct navigation to `/login`** | Intercepted by middleware -> bounced to `/dashboard` | Always accessible (200 OK) |
| **Direct navigation to `/dashboard` (unauth)** | Loads page -> 401 -> `return null` (blank) -> bounced back | Clean 307 redirect to `/login?redirect=%2Fdashboard` |
| **Session expiry / 401 on `/dashboard`** | `return null` (blank screen), trapped | Shows "Sesi berakhir. Mengalihkan ke halaman login...", redirects cleanly |
| **Logout flow** | Stale guest cookie caused redirect back to `/dashboard` | Wipes auth marker, invalidates session, redirects cleanly to `/login` |
| **API Host Consistency** | Browser called `127.0.0.1:8000` from `localhost:3000` (cookies dropped) | Consistent `http://localhost:8000` (cookies properly sent) |

---

## 5. Verification Results

### Automated Frontend Suite (`npm test`)
```text
▶ Authentication Runtime & Route Protection
  ✔ Scenario A1: Root path (/) without cookies redirects to /login (39ms)
  ✔ Scenario A2: Protected route (/dashboard) without cookies redirects to /login with redirect param (5.7ms)
  ✔ Scenario A3: Login page (/login) is accessible and returns 200 OK (41ms)
  ✔ Scenario F1: Stale/guest academic_session cookie does NOT trap user on /dashboard (4.3ms)
  ✔ Scenario F2: Stale/guest academic_session cookie NEVER blocks /login (33ms)
  ✔ Scenario B & C: Host consistency and authenticated session lifecycle (1142ms)
✔ Authentication Runtime & Route Protection (1267ms)
ℹ tests 6 | pass 6 | fail 0
```

### Backend Test Suite (`php artisan test`)
```text
Tests:    249 passed (1012 assertions)
Duration: 19.45s
```

### TypeScript Compiler (`npm run typecheck`)
```text
tsc --noEmit -> 0 errors
```

### Next.js Production Build (`npm run build`)
```text
✓ Compiled successfully in 1334ms
✓ Finished TypeScript in 1731ms
✓ Generating static pages (14/14)
✓ Production bundle generated cleanly
```

### Real Browser Verification (`browser_subagent`)
- **Action Recorded:** Full interactive login, dashboard load, page reload, and logout.
- **Recording Video:** `auth_runtime_test_1789923670394.webp`
- **Screenshots Captured:**
  - `login_page_loaded_1789923700841.png`: Confirms `/login` displays cleanly on fresh load.
  - `dashboard_page_loaded_1789923752126.png`: Confirms `/dashboard` loads live data with topbar user "Mahasiswa Development".
  - `unauthenticated_dashboard_redirect_1789923838274.png`: Confirms navigating to `/dashboard` after logout redirects cleanly to `/login` without blank screen or loops.

---

## 6. Security Considerations

1. **Zero Reliance on Client for Authorization**:
   `academic_logged_in` is strictly an edge routing optimization and UX hint to avoid unnecessary server round-trips for public pages. It **never** authorizes any API request. All protected API resources remain guarded by `auth:sanctum` and role-based policies on the Laravel backend.
2. **Session Security Maintained**:
   - `academic_session` remains `HttpOnly` and `SameSite=Lax`.
   - CSRF protection via Sanctum `XSRF-TOKEN` cookie remains fully active and enforced on state-changing requests.
3. **No Stale Session Leakage**:
   Invalidating the backend session immediately drops the server-side authentication state, and any subsequent `/auth/me` call returns 401, purging the client-side routing hint.
