import type { RoleSlug, UserResource } from "@/types/api";

export interface NavItemConfig {
  href: string;
  label: string;
  iconKey:
    | "dashboard"
    | "profile"
    | "schedule"
    | "krs"
    | "grades"
    | "billing"
    | "documents"
    | "notifications"
    | "admin_krs"
    | "admin_invoices"
    | "admin_documents"
    | "admin_users"
    | "admin_master"
    | "admin_grades"
    | "lecturer_classes";
  roles: RoleSlug[];
}

export const ALL_NAV_ITEMS: NavItemConfig[] = [
  {
    href: "/dashboard",
    label: "Dashboard",
    iconKey: "dashboard",
    roles: ["student", "lecturer", "finance", "superadmin"],
  },
  // Student-only academic pages (require Student profile)
  {
    href: "/profile",
    label: "Data Mahasiswa",
    iconKey: "profile",
    roles: ["student"],
  },
  {
    href: "/schedule",
    label: "Jadwal",
    iconKey: "schedule",
    roles: ["student"],
  },
  {
    href: "/krs",
    label: "KRS",
    iconKey: "krs",
    roles: ["student"],
  },
  {
    href: "/grades",
    label: "Nilai",
    iconKey: "grades",
    roles: ["student"],
  },
  {
    href: "/billing",
    label: "Pembayaran",
    iconKey: "billing",
    roles: ["student"],
  },
  {
    href: "/documents",
    label: "Dokumen",
    iconKey: "documents",
    roles: ["student"],
  },
  // Lecturer & Super Admin teaching/grading
  {
    href: "/lecturer/classes",
    label: "Kelas & Nilai",
    iconKey: "lecturer_classes",
    roles: ["lecturer", "superadmin"],
  },
  // Super Admin User & Master Data Management
  {
    href: "/admin/users",
    label: "Manajemen Pengguna",
    iconKey: "admin_users",
    roles: ["superadmin"],
  },
  {
    href: "/admin/master",
    label: "Master Data",
    iconKey: "admin_master",
    roles: ["superadmin"],
  },
  // Super Admin KRS & Grade Override
  {
    href: "/admin/krs",
    label: "Peninjauan KRS",
    iconKey: "admin_krs",
    roles: ["superadmin"],
  },
  {
    href: "/admin/grades",
    label: "Manajemen Nilai",
    iconKey: "admin_grades",
    roles: ["superadmin"],
  },
  // Finance & Super Admin billing management
  {
    href: "/admin/invoices",
    label: "Manajemen Tagihan",
    iconKey: "admin_invoices",
    roles: ["finance", "superadmin"],
  },
  // Finance & Super Admin document management
  {
    href: "/admin/documents",
    label: "Kelola Dokumen",
    iconKey: "admin_documents",
    roles: ["finance", "superadmin"],
  },
];

export const BOTTOM_NAV_ITEMS: NavItemConfig[] = [
  {
    href: "/notifications",
    label: "Notifikasi",
    iconKey: "notifications",
    roles: ["student", "lecturer", "finance", "superadmin"],
  },
];

/**
 * Route access matrix (longest-prefix match).
 * Routes not listed here default to denied for safety.
 */
export const ROUTE_ROLE_RULES: { prefix: string; roles: RoleSlug[] }[] = [
  { prefix: "/dashboard", roles: ["student", "lecturer", "finance", "superadmin"] },
  { prefix: "/notifications", roles: ["student", "lecturer", "finance", "superadmin"] },
  { prefix: "/profile", roles: ["student"] },
  { prefix: "/schedule", roles: ["student"] },
  { prefix: "/krs", roles: ["student"] },
  { prefix: "/grades", roles: ["student"] },
  { prefix: "/billing", roles: ["student"] },
  { prefix: "/documents", roles: ["student"] },
  { prefix: "/lecturer/classes", roles: ["lecturer", "superadmin"] },
  { prefix: "/admin/users", roles: ["superadmin"] },
  { prefix: "/admin/master", roles: ["superadmin"] },
  { prefix: "/admin/krs", roles: ["superadmin"] },
  { prefix: "/admin/grades", roles: ["superadmin"] },
  { prefix: "/admin/invoices", roles: ["finance", "superadmin"] },
  { prefix: "/admin/documents", roles: ["finance", "superadmin"] },
];

const VALID_ROLE_SLUGS: readonly RoleSlug[] = [
  "student",
  "lecturer",
  "superadmin",
  "finance",
];

export function extractRoleSlugs(
  user: Pick<UserResource, "roles"> | null | undefined
): RoleSlug[] {
  if (!user?.roles) return [];
  return user.roles
    .map((r) => r.slug)
    .filter((slug): slug is RoleSlug =>
      VALID_ROLE_SLUGS.includes(slug as RoleSlug)
    );
}

export function userHasAnyRole(
  roleSlugs: RoleSlug[],
  allowedRoles: RoleSlug[]
): boolean {
  return roleSlugs.some((slug) => allowedRoles.includes(slug));
}

export function getNavItemsForRoles(roleSlugs: RoleSlug[]): {
  main: NavItemConfig[];
  bottom: NavItemConfig[];
} {
  return {
    main: ALL_NAV_ITEMS.filter((item) => userHasAnyRole(roleSlugs, item.roles)),
    bottom: BOTTOM_NAV_ITEMS.filter((item) =>
      userHasAnyRole(roleSlugs, item.roles)
    ),
  };
}

export function canAccessPath(roleSlugs: RoleSlug[], pathname: string): boolean {
  const matched = ROUTE_ROLE_RULES.find(
    (rule) => pathname === rule.prefix || pathname.startsWith(`${rule.prefix}/`)
  );
  if (!matched) {
    return false;
  }
  return userHasAnyRole(roleSlugs, matched.roles);
}

export function getPrimaryRole(roleSlugs: RoleSlug[]): RoleSlug | null {
  const priority: RoleSlug[] = ["superadmin", "finance", "lecturer", "student"];
  for (const role of priority) {
    if (roleSlugs.includes(role)) {
      return role;
    }
  }
  return roleSlugs[0] ?? null;
}
