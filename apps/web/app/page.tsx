import { cookies } from "next/headers";
import { redirect } from "next/navigation";

/**
 * Root page routing:
 * - If user has auth marker -> /dashboard
 * - If unauthenticated or expired -> /login
 * Server-side authorization is verified by Laravel Sanctum on each API request.
 */
export default async function RootPage() {
  const cookieStore = await cookies();
  const isAuthenticated = cookieStore.get("academic_logged_in")?.value === "true";

  if (isAuthenticated) {
    redirect("/dashboard");
  } else {
    redirect("/login");
  }
}
