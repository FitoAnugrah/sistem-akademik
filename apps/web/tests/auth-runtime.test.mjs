import test from "node:test";
import assert from "node:assert/strict";

const FRONTEND_URL = "http://localhost:3000";
const BACKEND_URL = "http://localhost:8000";

test.describe("Authentication Runtime & Route Protection", () => {
  test("Scenario A1: Root path (/) without cookies redirects to /login", async () => {
    const res = await fetch(`${FRONTEND_URL}/`, { redirect: "manual" });
    assert.equal(res.status, 307);
    assert.equal(res.headers.get("location"), "/login");
  });

  test("Scenario A2: Protected route (/dashboard) without cookies redirects to /login with redirect param", async () => {
    const res = await fetch(`${FRONTEND_URL}/dashboard`, { redirect: "manual" });
    assert.equal(res.status, 307);
    assert.equal(res.headers.get("location"), "/login?redirect=%2Fdashboard");
  });

  test("Scenario A3: Login page (/login) is accessible and returns 200 OK", async () => {
    const res = await fetch(`${FRONTEND_URL}/login`);
    assert.equal(res.status, 200);
    const text = await res.text();
    assert.ok(text.includes("Masuk ke Akun") || text.includes("Masuk"), "Expected login page content");
  });

  test("Scenario F1: Stale/guest academic_session cookie does NOT trap user on /dashboard", async () => {
    const res = await fetch(`${FRONTEND_URL}/`, {
      headers: { Cookie: "academic_session=stale_guest_cookie_value_9999" },
      redirect: "manual",
    });
    assert.equal(res.status, 307);
    assert.equal(res.headers.get("location"), "/login");
  });

  test("Scenario F2: Stale/guest academic_session cookie NEVER blocks /login", async () => {
    const res = await fetch(`${FRONTEND_URL}/login`, {
      headers: { Cookie: "academic_session=stale_guest_cookie_value_9999" },
      redirect: "manual",
    });
    // Must return 200, NEVER redirect to /dashboard
    assert.equal(res.status, 200);
  });

  test("Scenario B & C: Host consistency and authenticated session lifecycle", async () => {
    // 1. Get CSRF cookie
    const csrfRes = await fetch(`${BACKEND_URL}/sanctum/csrf-cookie`);
    assert.equal(csrfRes.status, 204);
    const cookies = csrfRes.headers.getSetCookie();
    let xsrfToken = "";
    let sessionCookie = "";

    for (const c of cookies) {
      if (c.startsWith("XSRF-TOKEN=")) {
        xsrfToken = decodeURIComponent(c.split(";")[0].split("=")[1]);
      }
      if (c.startsWith("academic_session=")) {
        sessionCookie = c.split(";")[0];
      }
    }

    assert.ok(xsrfToken, "XSRF token must be present");
    assert.ok(sessionCookie, "Session cookie must be present");

    const cookieHeader = `XSRF-TOKEN=${encodeURIComponent(xsrfToken)}; ${sessionCookie}`;

    // 2. Perform Login via backend localhost:8000
    const loginRes = await fetch(`${BACKEND_URL}/api/v1/auth/login`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-XSRF-TOKEN": xsrfToken,
        Referer: FRONTEND_URL,
        Origin: FRONTEND_URL,
        Cookie: cookieHeader,
      },
      body: JSON.stringify({
        email: "student.dev@academic.test",
        password: "password123",
      }),
    });

    assert.equal(loginRes.status, 200, "Login should succeed with 200");
    const loginData = await loginRes.json();
    assert.equal(loginData.success, true);
    assert.equal(loginData.data.user.email, "student.dev@academic.test");

    // Collect updated session cookie and XSRF-TOKEN after login (session regeneration)
    const loginCookies = loginRes.headers.getSetCookie();
    for (const c of loginCookies) {
      if (c.startsWith("academic_session=")) {
        sessionCookie = c.split(";")[0];
      }
      if (c.startsWith("XSRF-TOKEN=")) {
        xsrfToken = decodeURIComponent(c.split(";")[0].split("=")[1]);
      }
    }

    const authCookieHeader = `XSRF-TOKEN=${encodeURIComponent(xsrfToken)}; ${sessionCookie}`;

    // 3. Verify /auth/me returns 200 with authenticated user
    const meRes = await fetch(`${BACKEND_URL}/api/v1/auth/me`, {
      headers: {
        Accept: "application/json",
        Referer: FRONTEND_URL,
        Origin: FRONTEND_URL,
        Cookie: authCookieHeader,
      },
    });

    assert.equal(meRes.status, 200, "/auth/me must return 200");
    const meData = await meRes.json();
    assert.equal(meData.data.email, "student.dev@academic.test");

    // Scenario D: Logout
    const logoutRes = await fetch(`${BACKEND_URL}/api/v1/auth/logout`, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "X-XSRF-TOKEN": xsrfToken,
        Referer: FRONTEND_URL,
        Origin: FRONTEND_URL,
        Cookie: authCookieHeader,
      },
    });
    assert.equal(logoutRes.status, 200, "Logout must return 200");

    // 4. Verify /auth/me returns 401 after logout
    const postLogoutMe = await fetch(`${BACKEND_URL}/api/v1/auth/me`, {
      headers: {
        Accept: "application/json",
        Referer: FRONTEND_URL,
        Origin: FRONTEND_URL,
        Cookie: authCookieHeader,
      },
    });
    assert.equal(postLogoutMe.status, 401, "/auth/me must return 401 after logout");
  });
});
