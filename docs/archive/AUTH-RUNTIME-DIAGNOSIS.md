# AUTH RUNTIME DIAGNOSIS REPORT

**Generated:** 2026-09-20  
**Scope:** Browser Authentication Session Runtime Failure (`http://localhost:3000` -> blank `/dashboard` & `GET /api/v1/auth/me` -> 401)  
**Status:** Root Cause Identified — Recommended Fix Formulated (No Code Changes Applied Yet)

---

## 1. Executive Summary & Root Cause

### Primary Root Cause
1. **Blind Trust in Guest/Stale Session Cookie (`apps/web/middleware.ts`):**
   Laravel Sanctum generates and returns an `academic_session` cookie for **all web visitors** (including unauthenticated guests for CSRF tracking) as well as when a session expires or when a user logs out (`$request->session()->invalidate()`).  
   Next.js `middleware.ts` treats the **mere existence** of `academic_session` (or `laravel_session`) as proof that the user is actively authenticated.
2. **Infinite Redirect Deadlock between Middleware and Client:**
   - When a guest or user with an expired session visits `http://localhost:3000/`, `middleware.ts` sees `academic_session` and permits access to `/dashboard` (via `app/page.tsx` redirect).
   - On `/dashboard`, `AuthProvider` queries `/api/v1/auth/me`. The backend checks the database session and returns **401 Unauthorized** (because `user_id` is null or session expired).
   - `AuthProvider` sets `status = "unauthenticated"`.
   - `AppShell.tsx` detects `status === "unauthenticated"` and triggers `router.push("/login")`, while simultaneously returning `return null;` (rendering a blank screen).
   - When `router.push("/login")` runs, `middleware.ts` intercepts the request to `/login`.
   - Because `academic_session` is still present in the browser, `middleware.ts` executes:
     ```ts
     if (sessionCookie && isGuestOnlyPath) {
       return NextResponse.redirect(new URL("/dashboard", request.url));
     }
     ```
   - `middleware.ts` **refuses to let the user visit `/login`** and redirects them right back to `/dashboard`.
   - On `/dashboard`, `AppShell` continues returning `return null;`. The user is permanently stuck on a **blank dashboard**, and `/login` is never displayed.
3. **Host Mismatch (`localhost` vs `127.0.0.1`):**
   - The user opens `http://localhost:3000`.
   - The browser console reported: `GET http://127.0.0.1:8000/api/v1/auth/me -> 401`.
   - In browser security (RFC 6265), `localhost` and `127.0.0.1` are distinct host origins. Cookies stored under domain `localhost` are **never** attached to cross-origin requests targeting `127.0.0.1`, even when `withCredentials: true` is configured.
   - Consequently, requests to `http://127.0.0.1:8000` never transmit the `localhost` session cookie, resulting in an immediate 401 from Laravel Sanctum.

---

## 2. Exact File & Line Trace

| Component | File Path | Line(s) | Mechanism / Flaw |
|---|---|---|---|
| **Middleware** | `apps/web/middleware.ts` | 31–34 | `const sessionCookie = request.cookies.get("academic_session") ...`<br/>Treats Laravel's guest session cookie as proof of user authentication. |
| **Middleware** | `apps/web/middleware.ts` | 40–42 | `if (sessionCookie && isGuestOnlyPath) return NextResponse.redirect(new URL("/dashboard", request.url));`<br/>**Blocks `/login`** whenever a session cookie exists, trapping unauthenticated/expired users. |
| **Middleware** | `apps/web/middleware.ts` | 45–52 | `if (!sessionCookie && !isPublicPath) return NextResponse.redirect(loginUrl);`<br/>Allows `/dashboard` through because a stale/guest cookie exists. |
| **Root Page** | `apps/web/app/page.tsx` | 7–9 | `export default function RootPage() { redirect("/dashboard"); }`<br/>Unconditionally routes `/` to `/dashboard`, relying on middleware to intercept unauthenticated users. |
| **App Shell** | `apps/web/components/layout/AppShell.tsx` | 34–38 | `if (status === "unauthenticated") { router.push("/login"); }`<br/>Triggers client navigation to `/login`, which gets bounced back by middleware. |
| **App Shell** | `apps/web/components/layout/AppShell.tsx` | 50–52 | `if (status === "unauthenticated") { return null; }`<br/>Renders completely blank HTML while waiting for `/login`, making the deadlock visually blank. |
| **Auth Provider** | `apps/web/lib/auth/session.tsx` | 75–80 | Catch block on `/auth/me` sets `status = "unauthenticated"` but has no mechanism to clear stale cookies or bypass the middleware redirect trap. |
| **API Client** | `apps/web/lib/api/client.ts` | 12–21 | Axios instance has no 401 response interceptor to handle session invalidation or coordinate cookie clearing. |
| **Environment / Host** | `apps/web/.env.local` vs `services/api/.env` | Line 2 / Line 5 | Mismatch potential between `localhost:8000` and `127.0.0.1:8000`. `SESSION_DOMAIN=null` makes Laravel cookies host-only. |

---

## 3. Auth Flow Comparison

### Actual Auth Flow (The Failure Loop)

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Browser as Browser (localhost:3000)
    participant NextMW as Next.js Middleware
    participant NextPage as Next.js App (Dashboard)
    participant Laravel as Laravel API (8000)

    User->>Browser: Open http://localhost:3000
    Browser->>NextMW: GET / (sends stale/guest academic_session cookie)
    NextMW->>NextMW: sessionCookie exists? YES.<br/>isGuestOnlyPath? NO.
    NextMW-->>Browser: NextResponse.next()
    Browser->>NextPage: GET / -> redirect("/dashboard")
    Browser->>NextMW: GET /dashboard (with academic_session)
    NextMW->>NextMW: sessionCookie exists? YES.<br/>Allows request.
    NextMW-->>Browser: Render Dashboard Layout (AppShell)
    
    Note over Browser,NextPage: AppShell renders loading skeleton
    Browser->>Laravel: GET /api/v1/auth/me (withCredentials: true)
    Laravel->>Laravel: Session user_id is null / expired / host mismatch
    Laravel-->>Browser: 401 Unauthorized
    
    Note over Browser: AuthProvider sets status = "unauthenticated"<br/>AppShell evaluates status === "unauthenticated"<br/>AppShell renders null (BLANK SCREEN!)
    
    Browser->>NextMW: router.push("/login")
    NextMW->>NextMW: Path is /login (isGuestOnlyPath = TRUE)<br/>sessionCookie exists = TRUE
    NextMW-->>Browser: 307 Redirect to /dashboard! (TRAPPED!)
    
    Note over Browser: Browser follows redirect back to /dashboard.<br/>AppShell still unauthenticated.<br/>Renders null.<br/>Result: Permanent Blank Screen.
```

---

### Expected Auth Flow

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Browser as Browser (localhost:3000)
    participant NextMW as Next.js Middleware
    participant LoginPage as /login Form
    participant Dashboard as /dashboard (AppShell)
    participant Laravel as Laravel API (localhost:8000)

    User->>Browser: Open http://localhost:3000
    alt Unauthenticated (or stale session)
        Browser->>NextMW: GET /
        NextMW-->>Browser: Redirect to /login
        Browser->>LoginPage: Render Login Form
        User->>LoginPage: Enters NIM/Email & Password
        LoginPage->>Laravel: POST /sanctum/csrf-cookie
        LoginPage->>Laravel: POST /api/v1/auth/login
        Laravel-->>LoginPage: 200 OK + Sets Auth Session + Auth Marker
        LoginPage-->>Browser: Navigate to /dashboard
        Browser->>Dashboard: Render Dashboard with live data
    else Already Authenticated
        Browser->>Dashboard: GET /dashboard
        Dashboard->>Laravel: GET /api/v1/auth/me
        Laravel-->>Dashboard: 200 OK (UserResource)
        Dashboard-->>Browser: Render Authenticated AppShell
    end
```

---

## 4. Subsystem Detailed Inspection

### 1. `apps/web/middleware.ts`
- **Current Logic:**
  - Reads `academic_session`, `laravel_session`, or `remember_web` from incoming request cookies.
  - If cookie exists and pathname starts with `/login`, redirects to `/dashboard`.
  - If cookie does not exist and pathname is protected, redirects to `/login`.
- **Defect:** A cookie named `academic_session` is created by Laravel for every HTTP session, even before authentication. Therefore, `sessionCookie` being non-empty does NOT guarantee that the user is logged in. When a session expires, the cookie remains in the browser until explicitly cleared or overwritten.

### 2. Auth/Session Provider (`apps/web/lib/auth/session.tsx`)
- On mount, triggers `apiClient.get("/auth/me")`.
- When 401 occurs, sets `status = "unauthenticated"` and `user = null`.
- Because `academic_session` has `HttpOnly: true`, client-side JavaScript cannot remove it using `document.cookie`.
- There is no mechanism in `session.tsx` to notify Next.js middleware that the session is dead.

### 3. Client & Interceptors (`apps/web/lib/api/client.ts`)
- Configured with `withCredentials: true` and `withXSRFToken: true`.
- Uses `baseURL = getApiBaseUrl()`.
- Lacks an interceptor for 401 responses to clear client auth state and redirect cleanly without hitting the middleware trap.

### 4. Route Protection (`apps/web/components/layout/AppShell.tsx`)
- Contains:
  ```tsx
  if (status === "unauthenticated") {
    return null;
  }
  ```
- Rendering `null` is what turns the dashboard completely blank. If the subsequent redirect to `/login` is rejected by middleware, the blank screen remains forever.

### 5. Redirect Logic (`apps/web/app/page.tsx` & `apps/web/app/login/page.tsx`)
- `page.tsx` unconditionally redirects `/` to `/dashboard`.
- `login/page.tsx` already contains its own client-side guard:
  ```tsx
  useEffect(() => {
    if (status === "authenticated") {
      router.replace(redirectTo);
    }
  }, [status, router, redirectTo]);
  ```
- Because `login/page.tsx` already redirects authenticated users to `/dashboard` once `/auth/me` confirms their identity, `middleware.ts`'s premature redirection of `/login` based on an unverified cookie is completely redundant and causes the deadlock.

### 6. Backend `AuthController.php`
- `login()`: Validates credentials, sets `Auth::guard('web')->login()`, regenerates session ID.
- `logout()`: Invalidate session and regenerates CSRF token. In Laravel, this issues a fresh guest session cookie to the client.
- `me()`: Returns 401 if `$request->user()` is null. Backend behavior is strictly correct.

### 7. Sanctum & Session Config (`config/sanctum.php`, `config/session.php`)
- `SESSION_COOKIE=academic_session`
- `SESSION_DOMAIN=null` -> cookies are scoped host-only.
- `SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:3000`
- `supports_credentials = true` in `cors.php`.

### 8. Host Consistency (`localhost` vs `127.0.0.1`)
- If frontend runs on `http://localhost:3000`, the API must be called at `http://localhost:8000/api/v1`.
- If the browser makes requests to `http://127.0.0.1:8000`, cookies stored for `localhost` will **not** be transmitted.
- Both Next.js and Laravel dev servers must be configured and accessed using consistent hostnames (`localhost` or `127.0.0.1`).

---

## 5. Recommended Fix Plan

To permanently resolve the issue without weakening security or violating architectural boundaries:

### Step 1: Fix `middleware.ts` Guest-Route Redirect Trap
- **Remove or refine the blind redirect from `/login` to `/dashboard`** in `apps/web/middleware.ts`.
- `login/page.tsx` already safely redirects to `/dashboard` when `status === "authenticated"`.
- Never block a user from accessing `/login` based solely on the raw presence of an unverified cookie.
- If `/login` is requested with an expired or logout flag (or when accessed directly), allow `/login` to render so the user can authenticate.

### Step 2: Introduce a Client/Server Auth Marker Cookie
- Instead of relying on the backend HttpOnly `academic_session` cookie (which guests also have) to determine authentication status in Next.js middleware:
  - Set a lightweight, non-sensitive marker cookie (e.g. `academic_is_authenticated=true`) upon successful login in `session.tsx` (or from backend response).
  - Clear `academic_is_authenticated` immediately when:
    - User clicks logout.
    - `/auth/me` returns 401 Unauthorized.
  - In `middleware.ts`, check for `academic_is_authenticated` rather than `academic_session`.
  - This prevents guest cookies and expired sessions from ever tricking middleware into thinking the user is logged in.

### Step 3: Fix `AppShell.tsx` Blank Screen Rendering
- In `apps/web/components/layout/AppShell.tsx`:
  - Replace `if (status === "unauthenticated") return null;` with a proper redirecting/loading view (e.g. `<PageLoading label="Sesi berakhir, mengalihkan ke login..." />`).
  - Use `window.location.replace("/login")` or clean router replace to avoid trapped state.

### Step 4: Ensure Host Consistency (`localhost` vs `127.0.0.1`)
- Ensure `NEXT_PUBLIC_API_BASE_URL` in `apps/web/.env.local` is `http://localhost:8000/api/v1`.
- Ensure `services/api/.env` has:
  ```env
  APP_URL=http://localhost:8000
  SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,localhost:8000,127.0.0.1,127.0.0.1:3000,127.0.0.1:8000
  FRONTEND_URL=http://localhost:3000
  ```
- Ensure the user/browser accesses `http://localhost:3000` and the API serves requests on `http://localhost:8000`.
