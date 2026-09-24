import { NextResponse, type NextRequest } from "next/server";

/**
 * Route protection middleware (UX Routing Hint Only).
 *
 * NOTE: This middleware is NOT an authentication security boundary.
 * Authoritative authentication is enforced server-side by Laravel Sanctum
 * on every API request.
 *
 * Strategy:
 * - Public/auth routes (/login, /forgot-password, /reset-password, /unauthorized) are ALWAYS accessible.
 *   A stale/guest session cookie MUST NEVER prevent the login page from rendering.
 * - Protected routes check for the lightweight `academic_logged_in` routing hint.
 *   If absent, redirects to /login.
 * - Actual authentication is verified by /api/v1/auth/me.
 */

const PUBLIC_PATHS = [
  "/unauthorized",
  "/login",
  "/forgot-password",
  "/reset-password",
];

export function middleware(request: NextRequest) {
  const { pathname, search } = request.nextUrl;

  // Allow static files, Next.js internals, and API proxy routes
  if (
    pathname.startsWith("/_next") ||
    pathname.startsWith("/api") ||
    pathname.includes(".")
  ) {
    return NextResponse.next();
  }

  // Lightweight UX routing hint set upon confirmed login, cleared on logout/401
  const hasAuthMarker =
    request.cookies.get("academic_logged_in")?.value === "true";

  const isPublicPath = PUBLIC_PATHS.some((p) => pathname.startsWith(p));

  // If unauthenticated and accessing protected routes, redirect to login with redirect param
  if (!hasAuthMarker && !isPublicPath) {
    const loginUrl = new URL("/login", request.url);
    const redirectTarget = pathname + (search || "");
    if (redirectTarget !== "/" && redirectTarget !== "") {
      loginUrl.searchParams.set("redirect", redirectTarget);
    }
    return NextResponse.redirect(loginUrl);
  }

  return NextResponse.next();
}

export const config = {
  matcher: [
    /*
     * Match all request paths except:
     * - _next/static (static files)
     * - _next/image (image optimization)
     * - favicon.ico
     * - files with extensions (e.g. .png, .jpg)
     */
    "/((?!_next/static|_next/image|favicon.ico|.*\\..*).*)",
  ],
};
