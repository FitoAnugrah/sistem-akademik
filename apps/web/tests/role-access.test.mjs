import test from "node:test";
import assert from "node:assert/strict";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

import {
  canAccessPath,
  extractRoleSlugs,
  getNavItemsForRoles,
  getPrimaryRole,
} from "../lib/auth/roles.ts";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const webRoot = path.resolve(__dirname, "..");

test.describe("Role-based Sidebar Navigation", () => {
  test("superadmin sees only superadmin-relevant navigation items and no student-only links", () => {
    const { main, bottom } = getNavItemsForRoles(["superadmin"]);
    const hrefs = [...main, ...bottom].map((i) => i.href);

    assert.deepEqual(hrefs, [
      "/dashboard",
      "/lecturer/classes",
      "/admin/users",
      "/admin/master",
      "/admin/krs",
      "/admin/grades",
      "/admin/invoices",
      "/admin/documents",
      "/notifications",
    ]);
    assert.equal(new Set(hrefs).size, hrefs.length, "No duplicate menu items");
    for (const studentHref of ["/profile", "/schedule", "/krs", "/grades", "/billing", "/documents"]) {
      assert.ok(!hrefs.includes(studentHref), `Admin must not see ${studentHref}`);
    }
  });

  test("finance sees only finance & document upload items", () => {
    const { main, bottom } = getNavItemsForRoles(["finance"]);
    const hrefs = [...main, ...bottom].map((i) => i.href);

    assert.deepEqual(hrefs, [
      "/dashboard",
      "/admin/invoices",
      "/admin/documents",
      "/notifications",
    ]);
    assert.equal(new Set(hrefs).size, hrefs.length);
  });

  test("lecturer sees only lecturer classes and notifications", () => {
    const { main, bottom } = getNavItemsForRoles(["lecturer"]);
    const hrefs = [...main, ...bottom].map((i) => i.href);

    assert.deepEqual(hrefs, [
      "/dashboard",
      "/lecturer/classes",
      "/notifications",
    ]);
    assert.equal(new Set(hrefs).size, hrefs.length);
  });

  test("student sees student academic menu items", () => {
    const { main, bottom } = getNavItemsForRoles(["student"]);
    const hrefs = [...main, ...bottom].map((i) => i.href);

    assert.deepEqual(hrefs, [
      "/dashboard",
      "/profile",
      "/schedule",
      "/krs",
      "/grades",
      "/billing",
      "/documents",
      "/notifications",
    ]);
    assert.equal(new Set(hrefs).size, hrefs.length);
  });

  test("every sidebar link maps to an existing Next.js page", () => {
    for (const role of ["superadmin", "finance", "lecturer", "student"]) {
      const { main, bottom } = getNavItemsForRoles([role]);
      for (const item of [...main, ...bottom]) {
        const pagePath = path.join(webRoot, "app", "(app)", item.href, "page.tsx");
        assert.ok(fs.existsSync(pagePath), `Missing page.tsx for ${item.href}`);
      }
    }
  });
});

test.describe("Role-based Route Access Matrix", () => {
  const studentOnlyPaths = [
    "/profile",
    "/schedule",
    "/krs",
    "/grades",
    "/billing",
    "/billing/123",
    "/documents",
    "/documents/123",
  ];

  test("student can access own academic routes and cannot access admin/lecturer routes", () => {
    for (const p of [...studentOnlyPaths, "/dashboard", "/notifications"]) {
      assert.equal(canAccessPath(["student"], p), true, `Student should access ${p}`);
    }
    for (const p of ["/admin/krs", "/admin/invoices", "/admin/documents", "/lecturer/classes"]) {
      assert.equal(canAccessPath(["student"], p), false, `Student must be denied ${p}`);
    }
  });

  test("superadmin can access admin/lecturer routes and is denied student-only routes", () => {
    for (const p of ["/dashboard", "/admin/users", "/admin/master", "/admin/krs", "/admin/grades", "/admin/invoices", "/admin/documents", "/lecturer/classes", "/notifications"]) {
      assert.equal(canAccessPath(["superadmin"], p), true, `Super Admin should access ${p}`);
    }
    for (const p of studentOnlyPaths) {
      assert.equal(canAccessPath(["superadmin"], p), false, `Super Admin must be denied ${p}`);
    }
  });

  test("finance can access invoices & document upload and is denied student/academic/lecturer routes", () => {
    for (const p of ["/dashboard", "/admin/invoices", "/admin/documents", "/notifications"]) {
      assert.equal(canAccessPath(["finance"], p), true, `Finance should access ${p}`);
    }
    for (const p of [...studentOnlyPaths, "/admin/krs", "/lecturer/classes"]) {
      assert.equal(canAccessPath(["finance"], p), false, `Finance must be denied ${p}`);
    }
  });

  test("lecturer can access lecturer classes and is denied student/admin/finance routes", () => {
    for (const p of ["/dashboard", "/lecturer/classes", "/notifications"]) {
      assert.equal(canAccessPath(["lecturer"], p), true, `Lecturer should access ${p}`);
    }
    for (const p of [...studentOnlyPaths, "/admin/krs", "/admin/invoices", "/admin/documents"]) {
      assert.equal(canAccessPath(["lecturer"], p), false, `Lecturer must be denied ${p}`);
    }
  });

  test("unknown routes are denied for all roles", () => {
    for (const role of ["superadmin", "finance", "lecturer", "student"]) {
      assert.equal(canAccessPath([role], "/settings"), false);
      assert.equal(canAccessPath([role], "/unknown"), false);
    }
  });

  test("extractRoleSlugs and getPrimaryRole resolve canonical roles", () => {
    const slugs = extractRoleSlugs({ roles: [{ id: "1", name: "Super Admin", slug: "superadmin" }] });
    assert.deepEqual(slugs, ["superadmin"]);
    assert.equal(getPrimaryRole(slugs), "superadmin");
    assert.equal(getPrimaryRole([]), null);
  });
});

test.describe("AppShell & Dashboard Guard Invariants", () => {
  test("AppShell handles loading without redirect and redirects unauthenticated/unauthorized", () => {
    const appShellSource = fs.readFileSync(
      path.join(webRoot, "components", "layout", "AppShell.tsx"),
      "utf8"
    );

    assert.ok(appShellSource.includes('if (status === "loading")'), "Must render loading state");
    assert.ok(appShellSource.includes('router.replace("/login")'), "Must redirect unauthenticated to /login");
    assert.ok(appShellSource.includes('router.replace("/unauthorized")'), "Must redirect unauthorized to /unauthorized");
    assert.ok(appShellSource.includes("if (!isAuthorized)"), "Must block unauthorized children render");
  });

  test("DashboardPage isolates StudentDashboardView from Admin, Finance, and Lecturer", () => {
    const dashboardSource = fs.readFileSync(
      path.join(webRoot, "app", "(app)", "dashboard", "page.tsx"),
      "utf8"
    );

    assert.ok(dashboardSource.includes('primaryRole === "superadmin"'));
    assert.ok(dashboardSource.includes('primaryRole === "finance"'));
    assert.ok(dashboardSource.includes('primaryRole === "lecturer"'));
    assert.ok(dashboardSource.includes("AdminDashboardView"));
    assert.ok(dashboardSource.includes("FinanceDashboardView"));
    assert.ok(dashboardSource.includes("LecturerDashboardView"));
  });
});
