# PROJECT-AUDIT.md — Academic System

> Generated: 2026-09-18
> Status: Discovery Phase Complete — Awaiting Phase 1 Execution Approval

---

## 1. Current Project Structure

```
c:\Vscode\Sistem Akademik\
├── .agents/
│   └── skills/                    # 13 UI/design skills (agent tooling)
├── .claude/
│   └── skills/                    # Mirror of .agents/skills (Claude tooling)
├── .env.example                   # Environment variable template
├── ACCEPTANCE-CRITERIA.md
├── AGENT-PROMPT.md
├── AGENTS.md
├── API-SPEC.md
├── ARCHITECTURE.md
├── ASSUMPTIONS.md
├── DATABASE-DESIGN.md
├── DECISIONS.md
├── DOMAIN-RULES.md
├── MANIFEST.md
├── PAYMENT-INTEGRATION.md
├── PRD.md
├── PROJECT-STRUCTURE.md
├── README.md
├── RULES.md
├── SECURITY.md
├── TECH-STACK.md
├── TECHSKILL.md
├── TESTING.md
├── TODO.md
└── UI-UX-BRIEF.md
```

**Verdict: Repository is specification-only. No application source code exists.**

There is no:
- `apps/web/` (Next.js frontend)
- `services/api/` (Laravel backend)
- `docker-compose.yml`
- `package.json` / `pnpm-workspace.yaml`
- `infra/` directory
- Any database migrations
- Any existing payment gateway code

---

## 2. Current Technology Stack

No code has been written yet. All technology decisions are documented in spec files only.

---

## 3. User-Provided Technology Requirements

### Frontend
| Technology | Version | Notes |
|---|---|---|
| Next.js | 16.x | App Router required |
| TypeScript | strict mode | No `any`, discriminated unions for status |
| Tailwind CSS | v4 | Design tokens, no scattered arbitrary values |
| shadcn/ui (Base UI) | latest | New projects use Base UI by default (Jul 2026) |
| TanStack Query | latest | Server state, cache, mutations, pagination |
| React Hook Form + Zod | latest | All forms |
| Lucide Icons | latest | Icon set |

### Backend
| Technology | Version | Notes |
|---|---|---|
| Laravel | 13.x | Modular monolith, no microservices |
| PHP | 8.3+ | Typed properties, return types, enums |
| Laravel Sanctum | latest | Session/cookie auth for SPA |
| Redis | 7.x | Cache + Queue |

### Infrastructure
| Technology | Version | Notes |
|---|---|---|
| PostgreSQL | 18.x | Financial amounts as BIGINT minor units |
| S3-compatible storage | — | Private documents only |
| Docker Compose | — | Local dev environment |
| Nginx | — | Reverse proxy |
| GitHub Actions | — | CI/CD |
| pnpm | — | Frontend package manager |

---

## 4. User-Provided UI/UX Requirements

### Design Direction
- Modern university SaaS aesthetic
- Clean, professional, calm, trustworthy, slightly premium
- NOT a generic admin template
- Primary language: Bahasa Indonesia

### Visual System
- CSS variables for all color tokens (no hard-coded colors per component)
- Campus identity primary color + neutral scale
- Modern sans-serif font, body 14-16px, caption 12-13px
- Medium rounded corners
- Page padding desktop: 24-32px

### App Shell
- Desktop: Fixed sidebar + topbar (breadcrumb, search, notification, user) + main content
- Mobile: Compact topbar + drawer sidebar + bottom navigation (4-5 items)

### Required Reusable Components
AppShell, Sidebar, Topbar, Breadcrumbs, PageHeader, StatCard, StatusBadge, DataTable,
EmptyState, ErrorState, LoadingSkeleton, ConfirmDialog, FormField, SearchInput,
FilterBar, DatePicker, MoneyDisplay, FileCard, CourseCard, InvoiceCard, PaymentStatus, NotificationItem

### Required States on Every Page
loading, empty, error, success, permission denied, offline/network retry

### Responsive Breakpoints
360px, 390px, 768px, 1024px, 1280px, 1440px

---

## 5. Existing Payment Gateway Analysis

**Status: No gateway code exists in repository.**

PAYMENT-INTEGRATION.md section 9 (Provider Mapping) is entirely TODO.
.env.example has placeholder variables only (PAYMENT_BASE_URL, PAYMENT_API_KEY, etc.)

**CRITICAL BLOCKER:** Phase 8 (Payment Integration) is blocked until the actual
gateway contract (endpoints, auth, signature algorithm, webhook format) is provided.

What IS specified (internal contract ready):
- PaymentGatewayInterface (5 PHP methods)
- Adapter pattern: ExistingGatewayService implements PaymentGatewayInterface
- Normalized status: pending / processing / paid / failed / expired / cancelled / refunded
- Idempotency, webhook security, amount/currency validation rules
- Reconciliation job: ReconcilePendingPayments

---

## 6. Architecture Assessment

Pattern: Modular Monolith (Laravel) + Separate SPA/SSR (Next.js)

All architecture decisions are sound:
- Clear frontend/backend boundary
- Sanctum cookie auth (ADR-006 accepted)
- Payment adapter pattern (interface defined)
- Idempotency design specified
- Queue usage specified
- CORS allowlist required
- S3 + signed URLs for private documents
- No microservices for MVP (ADR-001 accepted)

Minor issue: AGENTS.md references docs/agent-spec/ paths but files are at root.
All content is present at root. Not a blocker.

---

## 7. Database Assessment

22 tables defined — design is solid:
- UUIDs/ULIDs as PKs
- Unique constraints documented
- Indexes specified for common queries
- Financial amounts as BIGINT minor units (correct, no FLOAT)
- payment_events table for idempotency
- audit_logs table for compliance

Open items:
- grades.grade_point type unspecified — use DECIMAL(4,2)
- GPA formula unconfirmed — assumed 4.0 scale (ASSUMPTION A-007)
- krs unique(student_id, academic_period_id) not explicit — add in migration

---

## 8. Security Concerns

Critical (before production):
- Payment webhook secret unknown (PAYMENT-INTEGRATION.md §9 is TODO)
- Sanctum stateful domain config required
- CORS wildcard forbidden (explicit allowlist)
- Auth token must NOT go in localStorage
- Private documents must use signed URLs

Standard:
- Login rate limiting
- Password reset rate limiting
- File upload MIME + extension + size validation
- Amount/currency verification on webhook
- No secrets in source code
- Audit log for all sensitive mutations

---

## 9. Missing Requirements / Open Questions

### Blockers for Implementation
| # | Item | Needed For |
|---|---|---|
| M-001 | Payment gateway contract — endpoints, auth, signature, webhook format | Phase 8 |
| M-002 | Campus name and branding — logo, primary color | Phase 1 UI |
| M-003 | Max SKS per semester — varies by GPA or flat cap? | Phase 5 KRS |
| M-004 | GPA/grade point mapping table — letter to point conversion | Phase 6 Grades |
| M-005 | KRS approval chain — advisor required or only academic admin? | Phase 5 KRS |

### Non-Blockers (confirm later)
| # | Item |
|---|---|
| N-001 | Prerequisite minimum grade requirement |
| N-002 | Whether retake courses affect GPA |
| N-003 | Invoice generation trigger (automatic or manual?) |
| N-004 | Late fee policy |
| N-005 | Document generation authority |
| N-006 | E-signature requirement for documents |
| N-007 | Notification channels (in-app only / email / WhatsApp?) |
| N-008 | Whether 2FA is needed now or future |

---

## 10. Conflicts Between Documents

| ID | Conflict | Resolution |
|---|---|---|
| C-001 | AGENTS.md references docs/agent-spec/ paths — files are at root | Root files are authoritative |
| C-002 | README "Next.js 16.x" vs TECH-STACK.md "Next.js 16 (16.3)" | No real conflict |
| C-003 | PROJECT-STRUCTURE.md shows monorepo; README implies single folder | PROJECT-STRUCTURE.md is authoritative |
| C-004 | TESTING.md says "PHPUnit/Pest as selected" — undecided | Use Pest — Laravel 13 default |
| C-005 | shadcn/ui everywhere; TECH-STACK.md notes Base UI is now default | Use shadcn/ui with Base UI — same tool |

---

## 11. Recommended Implementation Order

Phase 0  — Confirm blockers M-001 to M-005 (parallel with Phase 1)
Phase 1  — Repository scaffold + infrastructure + health check + auth foundation
Phase 2  — Auth (login/logout/me/forgot-password) + protected routes
Phase 3  — Academic master data (seeded, admin CRUD deferred)
Phase 4  — Student profile + dashboard API + dashboard UI + schedule
Phase 5  — KRS (all rules enforced backend-first)
Phase 6  — Grades (lecturer input + GPA + KHS PDF)
Phase 7  — Billing (invoices + items + finance admin)
Phase 8  — Payment gateway adapter (BLOCKED on M-001)
Phase 9  — Documents (secure storage + signed URLs + KHS/Transkrip)
Phase 10 — Notifications (in-app)
Phase 11 — Admin panel (full CRUD for all entities)
Phase 12 — Hardening (security, performance, indexes)
Phase 13 — Release (production, migration, smoke test, UAT)

---

## 12. Phase 1 Task List

### 12.1 Repository and Monorepo Setup
- [ ] Initialize pnpm workspace (pnpm-workspace.yaml)
- [ ] Create apps/web/ — Next.js 16, TypeScript, Tailwind v4, App Router
- [ ] Create services/api/ — Laravel 13, PHP 8.3
- [ ] Create infra/nginx/ — Nginx config (dev + prod templates)
- [ ] Create docker-compose.yml — services: web, api, postgres, redis, nginx
- [ ] Create infra/docker/ — Dockerfiles for web and api
- [ ] Root package.json with workspace scripts
- [ ] .gitignore for monorepo

### 12.2 Backend Foundation
- [ ] Laravel installed: Sanctum, Pest, Redis, S3 drivers
- [ ] config/cors.php — allowlist for frontend URL
- [ ] config/sanctum.php — stateful domains configured
- [ ] config/queue.php — Redis driver
- [ ] routes/api.php — base /api/v1 prefix
- [ ] GET /api/v1/health — returns {"success": true, "status": "ok"}
- [ ] ApiResponse helper (consistent response format)
- [ ] Database connection verified
- [ ] Initial migration: users, roles, user_roles
- [ ] Sanctum auth routes: login, logout, me
- [ ] User model with role relationship
- [ ] LoginRequest Form Request
- [ ] UserResource API Resource
- [ ] Rate limiting on login endpoint
- [ ] Pest AuthTest: valid login, invalid login, unauthorized access
- [ ] .env configured for Docker Compose services

### 12.3 Frontend Foundation
- [ ] Next.js 16 with App Router in apps/web/
- [ ] TypeScript strict mode (tsconfig.json)
- [ ] Tailwind CSS v4 configured
- [ ] shadcn/ui (Base UI) initialized
- [ ] TanStack Query provider (QueryClientProvider)
- [ ] API client (lib/api/client.ts) — base URL from env
- [ ] CSRF cookie fetch before login
- [ ] Auth context / session provider
- [ ] Middleware for protected routes
- [ ] CSS design tokens (CSS variables for color system)
- [ ] AppShell component skeleton (sidebar + topbar)
- [ ] /login page — React Hook Form + Zod, all UX states
- [ ] /dashboard page — skeleton/placeholder
- [ ] Responsive layout verified at 360px
- [ ] NEXT_PUBLIC_API_BASE_URL env var used

### 12.4 DevOps and CI
- [ ] docker-compose.yml with health checks
- [ ] Nginx routes /api/* to Laravel, /* to Next.js
- [ ] GitHub Actions CI: lint + typecheck + backend tests + build
- [ ] .env.example updated if new variables added
- [ ] Pre-commit hook (lint-staged)

### 12.5 Documentation
- [ ] Update TODO.md Phase 1 items as completed
- [ ] Update ASSUMPTIONS.md if new assumptions made
- [ ] Update DECISIONS.md confirming Pest as test runner

---

## Summary

| Area | Status |
|---|---|
| Specification documents | Complete and consistent |
| Existing source code | None — greenfield project |
| Frontend scaffold | Not created |
| Backend scaffold | Not created |
| Docker / infra | Not created |
| Database | Not initialized |
| Payment gateway contract | Placeholder only — blocker for Phase 8 |
| Campus branding | Not defined — needed for Phase 1 UI |
| Academic domain rules | Partially defined — some needs campus confirmation |
| Architecture decisions | All ADRs accepted |
| Document conflicts | Minor, all resolved above |

---

## 13. Skill Lock Audit

### File Location
`c:\Vscode\Sistem Akademik\skills-lock.json`

> Note: filename is `skills-lock.json` (hyphen), NOT `skill-lock.json`. Path is at the repository root,
> not inside any subdirectory. No `docs/agent-spec/` path exists in this repo.

### Skill Lock Version
```json
{ "version": 1 }
```

### Registered Skills (13 total)

| Skill Key | Source | Path in Source |
|---|---|---|
| `brandkit` | Leonxlnx/taste-skill | skills/brandkit/SKILL.md |
| `design-taste-frontend` | Leonxlnx/taste-skill | skills/taste-skill/SKILL.md |
| `design-taste-frontend-v1` | Leonxlnx/taste-skill | skills/taste-skill-v1/SKILL.md |
| `full-output-enforcement` | Leonxlnx/taste-skill | skills/output-skill/SKILL.md |
| `gpt-taste` | Leonxlnx/taste-skill | skills/gpt-tasteskill/SKILL.md |
| `high-end-visual-design` | Leonxlnx/taste-skill | skills/soft-skill/SKILL.md |
| `image-to-code` | Leonxlnx/taste-skill | skills/image-to-code-skill/SKILL.md |
| `imagegen-frontend-mobile` | Leonxlnx/taste-skill | skills/imagegen-frontend-mobile/SKILL.md |
| `imagegen-frontend-web` | Leonxlnx/taste-skill | skills/imagegen-frontend-web/SKILL.md |
| `industrial-brutalist-ui` | Leonxlnx/taste-skill | skills/brutalist-skill/SKILL.md |
| `minimalist-ui` | Leonxlnx/taste-skill | skills/minimalist-skill/SKILL.md |
| `redesign-existing-projects` | Leonxlnx/taste-skill | skills/redesign-skill/SKILL.md |
| `stitch-design-taste` | Leonxlnx/taste-skill | skills/stitch-skill/SKILL.md |

### Lock State Summary

| Property | Value |
|---|---|
| Enabled skills | All 13 registered entries |
| Locked skills | None explicitly locked (no `"locked": true` field on any entry) |
| Disabled skills | None explicitly disabled |
| Required skills | None explicitly required |
| Restricted skills | None explicitly restricted |
| Skill versions | Not present per entry (only `computedHash` for integrity) |
| Skill dependencies | Not present — no cross-skill dependency declarations |
| Conflicts declared | None declared in the file |

### Integrity
Each entry has a `computedHash` (SHA-256-like) for file integrity verification.
The file does NOT encode: enabled/disabled states, lock status, versions, dependency graphs, or inter-skill conflicts.
All 13 skills are treated as available; selection is the agent's responsibility per AGENTS.md.

---

## 14. Skill Inventory

Full read of every SKILL.md. Summaries and constraints below.

### 14.1 `design-taste-frontend` (v2 — current default)
- **Purpose:** Anti-slop frontend skill for landing pages, portfolios, and redesigns. Context-first design read system (Section 0). Three configurable dials: DESIGN_VARIANCE / MOTION_INTENSITY / VISUAL_DENSITY. Extensive bias-correction rules (typography, color, layout, motion, images, content density). Declares shadcn/ui and TanStack Table compatibility.
- **When to use:** Landing pages, marketing sites, portfolio pages, redesigns.
- **Explicitly NOT for:** Dashboards, data tables, multi-step product UIs, admin panels, code editors, native mobile, realtime collab UIs.
- **Key constraints:** Brief-inference before any code. One design system per project. No Inter as default. No AI-purple. No em-dashes.
- **Output expectations:** Design read declaration → dial values → implementation following pre-flight checklist (50+ items).
- **Conflicts:** Directly supersedes `design-taste-frontend-v1`. Do not use both.

### 14.2 `design-taste-frontend-v1`
- **Purpose:** Original v1 version of the taste skill. Preserved for backward compatibility only.
- **When to use:** Only when exact v1 behavior is required for an existing project already built with v1.
- **Constraints:** Do not mix with v2 (`design-taste-frontend`).
- **Conflicts:** Conflicts with v2 — use one or the other, never both.

### 14.3 `high-end-visual-design`
- **Purpose:** $150k+ agency-level UI engineering. Variance engine (pick 1 of 3 Vibe archetypes, 1 of 3 Layout archetypes). Enforces Double-Bezel nested card architecture, button-in-button CTA, custom cubic-bezier motion, floating glass pill nav.
- **When to use:** Marketing/landing pages where the primary goal is stunning first impressions. Strong for SaaS hero sections, product launches.
- **Constraints:** Bans Inter, Roboto, Arial. Bans generic shadows and borders. Bans standard ease-in-out. Bans edge-to-edge sticky navbars.
- **Conflicts:** Heavily overlaps with `design-taste-frontend`. Cannot be fully combined (different architectural philosophies). `design-taste-frontend` is more contextual; `high-end-visual-design` is more prescriptive. For dashboards and data-heavy UI, both are WRONG — they target marketing pages.

### 14.4 `minimalist-ui`
- **Purpose:** Premium utilitarian minimalism. Warm monochrome palette (#FDFBF7 etc.), editorial serif headers, flat bento grids, 1px borders, near-zero shadows. Document-style interfaces.
- **When to use:** Workspace tools, editorial sites, minimal SaaS, portfolios where restraint is the brand voice.
- **Constraints:** Bans gradients, glassmorphism (beyond nav blur), neon, `rounded-full` on large containers. Bans Inter, Roboto. Bans emojis.
- **Conflicts:** Directly conflicts with `high-end-visual-design` (which uses glassmorphism, heavy animations, OLED black backgrounds) and `gpt-taste` (which requires GSAP and cinematic motion). Cannot be combined with either.

### 14.5 `industrial-brutalist-ui`
- **Purpose:** Swiss typographic print + military terminal aesthetics. Rigid grids, extreme type scale, utilitarian colors (only hazard red accent), analog degradation effects (halftones, scanlines).
- **When to use:** Data-heavy dashboards, portfolios, editorial sites needing "declassified blueprint" feel. Security/military/industrial brands.
- **Constraints:** Absolute rejection of `border-radius`. No gradients. No translucency. Pick ONE archetype (Swiss Print or CRT Terminal) per project — never mix.
- **Conflicts:** Conflicts with everything except itself. The academic portal brief explicitly asks for "clean, calm, trustworthy, modern university SaaS" — brutalist UI is completely wrong direction.

### 14.6 `gpt-taste`
- **Purpose:** Awwwards-level GSAP-heavy UI. Mandates Python-driven randomization before writing code. AIDA page structure. Ultra-wide hero containers. Gapless bento grids via `grid-flow-dense`. Real GSAP ScrollTrigger (pinning, stacking, scrubbing).
- **When to use:** Creative agency landing pages, portfolio sites, experimental marketing sites where GSAP animation is central.
- **Constraints:** Every page requires Navigation + Hero + Features/Bento + GSAP scroll section + Footer. Bans emojis. Bans section labels like "SECTION 01".
- **Conflicts:** Conflicts with `minimalist-ui` (which bans heavy animation). Conflicts with the academic portal context — app shell with sidebar+tables is out of scope for this skill.

### 14.7 `brandkit`
- **Purpose:** Image generation for brand identity decks, logo systems, guidelines boards. NOT frontend code — image output only.
- **When to use:** When creating brand identity assets, logo concepts, brand guidelines documents.
- **Constraints:** Does not produce code. Produces curated 3×3 or 2×3 panel brand-kit images.
- **Output expectations:** Premium brand board image(s).
- **Conflicts:** Not a UI implementation skill. Cannot replace any code-producing skill.

### 14.8 `image-to-code`
- **Purpose:** Image-first workflow: generate design reference images first, deeply analyze them, then implement frontend code matching them. Enforces section-by-section image generation (1 section = 1 image).
- **When to use:** Visually important web tasks where the design direction is not yet defined. Hero sections, landing pages, marketing sites.
- **Constraints:** Image generation is MANDATORY before any code. Not for bug fixes, technical tasks, or tasks where a design system is already defined.
- **Conflicts:** Not applicable to dashboard/admin UI screens where the layout is defined by the spec (sidebar, tables, forms). Do not apply to Phase 1 app shell — the spec already defines the layout.

### 14.9 `imagegen-frontend-web`
- **Purpose:** Frontend design reference IMAGE GENERATION only (no code). One horizontal image per section. Section-by-section output for landing pages and marketing sites.
- **When to use:** Generating design reference images for landing pages / marketing sites before coding.
- **Constraints:** This skill generates images only. Does not produce code. One image per section rule is non-negotiable.
- **Conflicts:** Not useful for app shell / dashboard screens. Irrelevant to Phase 1.

### 14.10 `imagegen-frontend-mobile`
- **Purpose:** Premium mobile app screen image generation. iOS/Android/cross-platform. Shows screens inside phone mockup frames.
- **When to use:** When generating mobile app concept images. This skill does NOT write code.
- **Conflicts:** Not applicable — this project is a web app, not a native mobile app.

### 14.11 `redesign-existing-projects`
- **Purpose:** Upgrades existing projects to premium quality. Audits current design, applies targeted improvements without breaking functionality. Works with any CSS framework.
- **When to use:** When an existing codebase exists that needs visual and UX improvement.
- **Constraints:** Works with existing stack — does not migrate frameworks. Do not use for greenfield.
- **Conflicts:** Not applicable to greenfield Phase 1 build. Will become applicable from Phase 4 onward if iterative polish is needed.

### 14.12 `stitch-design-taste`
- **Purpose:** Generates DESIGN.md files for Google Stitch (AI screen generation tool). Translates design system rules into Stitch's semantic language.
- **When to use:** When using Google Stitch to generate UI screens.
- **Constraints:** Output is a DESIGN.md specification file — not frontend code.
- **Conflicts:** Orthogonal to the implementation workflow — only relevant if Google Stitch is used as a design tool.

### 14.13 `full-output-enforcement`
- **Purpose:** Anti-truncation enforcement. Bans all placeholder patterns (`// ...`, `// rest of code`, `// TODO` as omission, `// similar to above`). Enforces complete delivery of every requested deliverable. Handles token-limit splits with `[PAUSED — X of Y complete]` protocol.
- **When to use:** ANY task requiring exhaustive, complete code output — migrations, full component files, API resources, test suites.
- **Constraints:** Applies globally to output quality — does not conflict with any design skill.
- **Output expectations:** Every requested file/function/section delivered completely, or cleanly paused with resume marker.
- **Conflicts:** None — it is a meta-skill that applies on top of all others.

---

## 15. Selected Skill Strategy

### 15.1 Decision Framework

The UI-UX-BRIEF.md describes:
- Modern university SaaS
- Clean, professional, calm, trustworthy, slightly premium
- NOT a generic admin template
- Information-first (8 design principles)
- Data-heavy UI: tables, schedules, KRS, grades, invoices
- Fixed sidebar + topbar app shell
- Bahasa Indonesia copy

This maps to: **Data-heavy product UI with marketing-grade polish**, NOT a landing page or creative portfolio.

Per `design-taste-frontend` Section 13 (Out of Scope):
> "This skill is NOT for: Dashboards / dense product UI / admin panels (use Fluent, Carbon, Atlassian, or Polaris). Data tables (use TanStack Table or AG Grid). Multi-step forms / wizards."

However, `design-taste-frontend` Section 2.A explicitly lists:
> "Modern SaaS where you own the components → shadcn/ui"

And TECHSKILL.md mandates shadcn/ui. The skill is applicable to the **login page, public-facing surfaces, and the design system layer** — not as the governing rule for every data table.

### 15.2 Selected Skills

#### PRIMARY UI SKILL
**`design-taste-frontend` (v2)**
- Why: Provides the design read / dial system, bias-correction rules, shadcn/ui guidance, typography discipline, and pre-flight checklist. It is the single most comprehensive anti-slop framework and explicitly supports shadcn/ui + Tailwind v4.
- Application: Login page, auth screens, dashboard hero/stat cards, design token decisions, color palette, font selection, spacing system. Guards against generic AI defaults.
- Dial settings for this project: `DESIGN_VARIANCE: 5`, `MOTION_INTENSITY: 3`, `VISUAL_DENSITY: 6`
  - Reasoning: University SaaS = "trust-first / regulated" → variance 3-4, motion 2-3, density 4-5. Bumped slightly for "slightly premium" qualifier.

#### SUPPORTING UI SKILL
**`full-output-enforcement`**
- Why: Phase 1 involves many complete files (migrations, API resources, components, tests). Truncation would produce broken output. This meta-skill applies universally.
- Application: ALL code generation tasks. Active on every implementation step.

#### TESTING / VALIDATION SKILL
**`stitch-design-taste`** (conditional)
- Why: If Google Stitch is used to prototype any screen, this skill generates the governing DESIGN.md.
- Application: Only if Stitch is activated. Not required for Phase 1.

#### OPTIONAL SKILLS (phase-specific, not activated now)
| Skill | Phase | Trigger Condition |
|---|---|---|
| `image-to-code` | Phase 2+ | When building the login page and dashboard hero — generate reference image first |
| `imagegen-frontend-web` | Phase 2+ | Generating design references for login/dashboard only |
| `redesign-existing-projects` | Phase 4+ | After initial scaffold exists and iteration is needed |
| `brandkit` | Phase 1 UI | When campus branding (M-002) is provided — generate logo/brand board |

#### SKILLS NOT TO USE (for this project)
| Skill | Reason |
|---|---|
| `high-end-visual-design` | Targets $150k agency marketing pages. This is a university data portal with sidebar+tables. Glassmorphism and cinematic animations are wrong for an information-first academic system. |
| `minimalist-ui` | Bans rounded corners on containers (project uses medium rounded), targets editorial/document interfaces, not data-dense portals with KRS tables and invoice management. |
| `industrial-brutalist-ui` | Military/terminal aesthetic. Completely wrong for "clean, calm, trustworthy, modern university SaaS" per UI-UX-BRIEF.md. |
| `gpt-taste` | Mandates GSAP heavy animation and AIDA marketing structure. Academic portal is NOT a landing page. |
| `design-taste-frontend-v1` | Superseded by v2. Use v2 only. |
| `imagegen-frontend-mobile` | Not a native mobile app project. |

---

## 16. Skill Conflicts

### Conflict 1: `design-taste-frontend` vs `high-end-visual-design`
**Type:** Architectural philosophy conflict.
`design-taste-frontend` is context-first and explicitly declares out-of-scope list (dashboards, admin UI). `high-end-visual-design` applies a prescriptive Variance Engine for marketing pages and bans things `design-taste-frontend` would selectively allow.
**Resolution:** Use `design-taste-frontend` exclusively. `high-end-visual-design` is NOT activated.
**Priority basis:** AGENTS.md §"IMPORTANT — DO NOT MIX CONFLICTING DESIGN SKILLS" + UI-UX-BRIEF.md direction.

### Conflict 2: `design-taste-frontend` dashboard scope vs TECHSKILL.md requirements
**Type:** Scope mismatch.
`design-taste-frontend` explicitly says it is NOT for dashboards and data tables. However, the majority of this application IS a dashboard with data tables.
**Resolution:** Use `design-taste-frontend` for design system fundamentals, login page, and surface-level polish. For data tables, use TanStack Table (per TECHSKILL.md) without applying this skill's marketing-page rules. The skill's anti-slop rules (typography, color, spacing, states) still apply universally.
**Priority basis:** TECHSKILL.md + AGENTS.md skill priority chain.

### Conflict 3: `minimalist-ui` bans vs UI-UX-BRIEF.md requirements
**Type:** Direct ban conflict.
`minimalist-ui` bans `rounded-full` on large containers and all gradients. UI-UX-BRIEF.md requires "medium rounded" for cards, buttons, inputs. Also, `minimalist-ui` targets editorial/document-style interfaces — the academic portal needs status badges, data tables, KPI cards.
**Resolution:** `minimalist-ui` is NOT activated. UI-UX-BRIEF.md takes priority.
**Priority basis:** Skill priority rule 1 (User's explicit instructions) + rule 3 (User-provided UI/UX specification).

### Conflict 4: `gpt-taste` AIDA mandate vs app shell structure
**Type:** Structural conflict.
`gpt-taste` mandates Navigation → Hero → Bento → GSAP Scroll → Footer structure. The academic portal is a persistent-shell app (sidebar + topbar + content area) — not a one-page scrolling site.
**Resolution:** `gpt-taste` is NOT activated.
**Priority basis:** UI-UX-BRIEF.md App Shell specification.

### Conflict 5: `imagegen-frontend-mobile` vs web project
**Type:** Target platform mismatch.
This skill explicitly states "This skill is not for websites or landing pages."
**Resolution:** Not activated.

---

## 17. Technology Compatibility

### 17.1 Stack Confirmed (from TECHSKILL.md + TECH-STACK.md + DECISIONS.md)

| Layer | Technology | Version | Skill Compatibility |
|---|---|---|---|
| Frontend framework | Next.js | 16 (App Router) | `design-taste-frontend` explicitly supports Next.js + RSC |
| Styling | Tailwind CSS | v4 | `design-taste-frontend` defaults to Tailwind v4; warns against using v3 syntax in v4 |
| Component library | shadcn/ui | latest | `design-taste-frontend` Section 2.A maps "Modern SaaS where you own components" → shadcn/ui |
| Type system | TypeScript | strict | No skill conflicts — all skills assume TS |
| Server state | TanStack Query | latest | No skill conflicts |
| Forms | React Hook Form + Zod | latest | No skill conflicts |
| Icons | Lucide Icons | latest | `design-taste-frontend` discourages Lucide as default but allows when project already depends on it or user explicitly asks. TECHSKILL.md explicitly names Lucide. |
| Animation | Motion (Framer Motion) | latest | `design-taste-frontend` uses `motion/react` import. Keep at `MOTION_INTENSITY: 3` — only subtle entry animations |
| Backend | Laravel | 13 | No skill applies to backend |
| Database | PostgreSQL | 18 | No skill applies to database |
| Auth | Laravel Sanctum | latest | No skill applies |
| Queue | Redis | 7 | No skill applies |

### 17.2 Compatibility Notes

**Lucide Icons:** TECHSKILL.md mandates Lucide. `design-taste-frontend` discourages it as the default but explicitly allows it when "the user explicitly asks for it or the project already depends on it." Since TECHSKILL.md is the project specification, Lucide is confirmed — no conflict.

**Tailwind v4:** `design-taste-frontend` is aware of v4 differences. Key rule: do NOT use `tailwindcss` plugin in `postcss.config.js` — use `@tailwindcss/postcss` or Vite plugin. Apply this in Phase 1.

**shadcn/ui with Tailwind v4:** shadcn/ui is Tailwind v4 compatible as of 2025/2026 releases. Initialize with `npx shadcn@latest init` — confirmed by skill Appendix A.

**No Framework Migration Required:** TECHSKILL.md stack is fully compatible with selected skills. No changes to stack needed.

### 17.3 Changes Required to Stack
None. The existing specification stack is fully compatible with the selected skill strategy.

---

## 18. UI/UX Implementation Strategy

### 18.1 Visual Direction

Per `design-taste-frontend` design-read protocol:

> **Design Read:** University academic management SaaS for students and staff (Bahasa Indonesia), with a clean / trust-first / restrained-premium language, leaning toward Tailwind v4 + shadcn/ui + subtle Motion entry animations.

**Dial values:**
- `DESIGN_VARIANCE: 5` — Moderate asymmetry where appropriate, mostly structured grid
- `MOTION_INTENSITY: 3` — Subtle entry animations only (scroll reveals on key sections); no GSAP
- `VISUAL_DENSITY: 6` — Data-dense (tables, schedules, KRS, invoices) with breathing room

### 18.2 Typography

- **Display/UI font:** Geist Sans (primary) — banned list excludes Inter for "premium" contexts; Geist is explicitly recommended
- **Mono font:** Geist Mono — for amounts, codes, timestamps, table data
- **Serif:** BANNED for dashboards (per `stitch-design-taste` and `design-taste-frontend` Serif Discipline rule)
- **Body text:** 14-16px per UI-UX-BRIEF.md
- **Caption:** 12-13px per UI-UX-BRIEF.md
- Load via `next/font` — never `<link>` to Google Fonts CDN in production

### 18.3 Color System

- CSS variables (all tokens), matching UI-UX-BRIEF.md token list
- Primary color: campus brand color (M-002 — TBD; placeholder neutral blue-slate until confirmed)
- Neutral scale: Zinc (cool-neutral) as default
- Max 1 accent. Saturation < 80%.
- No AI-purple. No neon. No rainbow gradients.
- All tokens via shadcn/ui CSS variable system (`--background`, `--foreground`, `--primary`, etc.)

### 18.4 Component Architecture

- shadcn/ui primitives as base (owned code, not a black-box library)
- All 22 required components from UI-UX-BRIEF.md §15 will be built on top of shadcn/ui primitives
- Data tables: TanStack Table (not governed by `design-taste-frontend` marketing rules)
- Forms: React Hook Form + Zod (per TECHSKILL.md)
- Every component implements: loading, empty, error, success, permission-denied states

### 18.5 Motion Policy

At `MOTION_INTENSITY: 3`:
- Subtle `translateY(12px) opacity:0 → translateY(0) opacity:1` on major section entry
- `Motion` (`motion/react`) with `whileInView` and `IntersectionObserver`
- NO `window.addEventListener('scroll')`
- NO GSAP (not needed at this intensity)
- NO perpetual micro-animations on data tables
- Spring physics on interactive elements: buttons, drawer open/close, modal transitions
- `prefers-reduced-motion` respected on all animated elements
- `will-change: transform` applied sparingly

### 18.6 App Shell Implementation

Per UI-UX-BRIEF.md §4:
- Desktop: Fixed left sidebar (collapsible) + topbar + main content area
- Mobile: Compact topbar + drawer sidebar + bottom navigation (4-5 items)
- Sidebar nav items per spec: Dashboard, Data Mahasiswa, Jadwal, KRS, Nilai, Pembayaran, Dokumen, Settings
- NEVER use `h-screen` — use `min-h-[100dvh]` for full-height sections
- One theme throughout (no section-level theme inversion)

### 18.7 Login Page (Phase 2)

When building the login page:
1. Read `image-to-code` skill first
2. Generate a design reference image before coding
3. Implement to match: split-screen desktop (visual | form), form-centered mobile
4. UX states: idle, submitting, wrong credentials, locked/rate limited, server error
5. Font: Geist Sans. Color: campus brand accent on CTA.

### 18.8 Dashboard Page (Phase 4)

When building the dashboard:
1. Information-first — hero greeting, semester/status at top
2. KPI cards: IPK, Total SKS, Semester, Tagihan Aktif — use StatCard component
3. Schedule: timeline/card format
4. KRS status card with contextual CTA
5. Payment summary with CTA
6. Recent documents list (3-5 items)
7. All sections must have loading/empty/error states

---

## 19. Authentication Validation

### Exact Authentication Architecture
The Academic System web application strictly uses **Secure HttpOnly Session/Cookie Authentication** via Laravel Sanctum:

1. **CSRF Handshake**:
   - The Next.js frontend calls `GET /sanctum/csrf-cookie` with `withCredentials: true` via Axios (`lib/api/client.ts`).
   - Laravel responds by setting the `XSRF-TOKEN` cookie. Axios automatically reads this cookie and passes it in the `X-XSRF-TOKEN` request header for mutating calls.

2. **Login Flow (`POST /api/v1/auth/login`)**:
   - The frontend posts credentials (`email`/`identifier`, `password`, `remember`).
   - Rate limiting is enforced server-side (max 5 attempts per minute per identifier/IP).
   - The backend validates credentials and logs in the user directly via the web session guard:
     ```php
     Auth::guard('web')->login($user, $request->boolean('remember'));
     $request->session()->regenerate();
     ```
   - **No API tokens** are generated or returned. The response payload returns only the user data envelope:
     ```json
     {
       "success": true,
       "message": "Berhasil masuk ke sistem.",
       "data": {
         "user": { ... }
       }
     }
     ```
   - Laravel sets the session cookie (e.g. `academic_portal_session`) with `HttpOnly`, `SameSite=Lax`, preventing client-side script access and eliminating token theft vulnerabilities.

3. **Session Verification & Stateful Domains**:
   - `config/sanctum.php` registers `localhost:3000` and `127.0.0.1:3000` under `stateful`.
   - `config/cors.php` configures `supports_credentials => true` and permits `http://localhost:3000`.
   - `bootstrap/app.php` applies `$middleware->statefulApi()`, which attaches `EnsureFrontendRequestsAreStateful`.

4. **Protected Endpoints (`/api/v1/auth/me`)**:
   - Protected routes use `Route::middleware('auth:sanctum')`.
   - When requests originate from stateful domains with session cookies, Sanctum authenticates them using the `web` session guard.
   - On initial mount, the Next.js `AuthProvider` (`lib/auth/session.tsx`) queries `GET /api/v1/auth/me`. If valid, the session is hydrated; if unauthenticated (401), state transitions to unauthenticated.

5. **Logout Flow (`POST /api/v1/auth/logout`)**:
   - Calls `Auth::guard('web')->logout()`.
   - The session is invalidated: `$request->session()->invalidate()`.
   - The CSRF token is regenerated: `$request->session()->regenerateToken()`.

---

## 20. Phase 1 Corrections

| Item | Specification Requirement | Initial Phase 1 State | Corrective Action Taken & Current State |
|---|---|---|---|
| **1. Laravel Version** | Laravel 13, PHP 8.3+ | Laravel 12.69.2 | **Migrated to Laravel 13.32.0**. Updated `laravel/framework` to `^13.0`, `laravel/tinker` to `^3.0`, `pestphp/pest` to `^4.4`, `pestphp/pest-plugin-laravel` to `^4.1`. Verified via `php artisan --version` (13.32.0). |
| **2. PostgreSQL Version** | PostgreSQL 18.x | PostgreSQL 16-alpine in Docker & CI | **Aligned to PostgreSQL 18.x**. Updated `docker-compose.yml` to `postgres:18-alpine` (official image 18.6-alpine). Verified host system runs native Windows service `postgresql-x64-18` (psql 18.3). |
| **3. Authentication Model** | Pure session/cookie auth (Next.js ↔ Sanctum) | Dual strategy (cookie + API token issuance) | **Refactored to pure session/cookie authentication**. Removed `HasApiTokens` trait from `User` model, removed token generation from `AuthController`, updated tests to assert session authentication. |
| **4. Docker Validation** | Full development stack validation | `docker-compose.yml` created with PG16 | Updated `docker-compose.yml` with `postgres:18-alpine`. Documented environment constraint: Docker CLI is not installed on the Windows host. Verified native backing services: PostgreSQL 18.3 on port 5432 and Redis 5.0.14 on port 6379. |
| **5. CI Version Alignment** | PostgreSQL version aligned across local & CI | CI used `postgres:16-alpine` | Updated `.github/workflows/ci.yml` service container to `postgres:18-alpine`. |

---

## 21. Phase 3 — Academic Master Data ERD & Relationship Graph

```
Faculty
  ↓ (1:N)
Program

Course
  ├── (1:N) CoursePrerequisite (Self-referencing M:N via course_prerequisites)
  │            (course_id != prerequisite_course_id, PK: course_id + prerequisite_course_id)
  └── (1:N) CourseClass
              ├── (N:1) AcademicPeriod (active, upcoming, closed)
              ├── (N:1) Lecturer
              │           └── (1:1) User
              └── (1:N) Schedule
                          └── (N:1) Room
```

### Table Schema & Integrity Specifications

1. **`faculties`**:
   - `id`: UUID (PK)
   - `code`: VARCHAR(30) UNIQUE NOT NULL
   - `name`: VARCHAR(255) NOT NULL
   - `timestamps`

2. **`programs`**:
   - `id`: UUID (PK)
   - `faculty_id`: UUID (FK -> `faculties.id`, RESTRICT)
   - `code`: VARCHAR(30) UNIQUE NOT NULL
   - `name`: VARCHAR(255) NOT NULL
   - `degree`: VARCHAR(20) NOT NULL (e.g. 'S1', 'D3')
   - `max_credits_per_term`: SMALLINT DEFAULT 24 NOT NULL *(Development default; not final campus rule)*
   - `timestamps`
   - *Index*: `programs_faculty_id_index`

3. **`academic_periods`**:
   - `id`: UUID (PK)
   - `code`: VARCHAR(30) UNIQUE NOT NULL (e.g. '20261')
   - `name`: VARCHAR(255) NOT NULL
   - `year`: SMALLINT NOT NULL
   - `term`: VARCHAR(20) NOT NULL
   - `starts_at`: DATE NOT NULL
   - `ends_at`: DATE NOT NULL
   - `status`: VARCHAR(20) NOT NULL ('upcoming', 'active', 'closed')
   - `timestamps`
   - *Index*: `academic_periods_status_index`

4. **`courses`**:
   - `id`: UUID (PK)
   - `code`: VARCHAR(30) UNIQUE NOT NULL
   - `name`: VARCHAR(255) NOT NULL
   - `credits`: SMALLINT NOT NULL (CHECK credits >= 1 AND credits <= 6)
   - `description`: TEXT NULLABLE
   - `is_active`: BOOLEAN DEFAULT TRUE NOT NULL
   - `timestamps`
   - *Index*: `courses_is_active_index`

5. **`course_prerequisites`**:
   - `course_id`: UUID (FK -> `courses.id`, CASCADE)
   - `prerequisite_course_id`: UUID (FK -> `courses.id`, CASCADE)
   - `minimum_grade`: VARCHAR(5) NULLABLE
   - `timestamps`
   - *Primary Key*: `(course_id, prerequisite_course_id)` (No redundant unique index)
   - *Check Constraint*: `course_id != prerequisite_course_id` (Prevent self-prerequisites)

6. **`lecturers`**:
   - `id`: UUID (PK)
   - `user_id`: UUID UNIQUE NOT NULL (FK -> `users.id`, CASCADE)
   - `lecturer_number`: VARCHAR(50) UNIQUE NOT NULL (NIDN/NIP)
   - `full_name`: VARCHAR(255) NOT NULL
   - `phone`: VARCHAR(30) NULLABLE
   - `timestamps`

7. **`rooms`**:
   - `id`: UUID (PK)
   - `code`: VARCHAR(30) UNIQUE NOT NULL
   - `name`: VARCHAR(255) NOT NULL
   - `building`: VARCHAR(100) NOT NULL
   - `capacity`: SMALLINT NOT NULL (CHECK capacity > 0)
   - `timestamps`

8. **`course_classes`**:
   - `id`: UUID (PK)
   - `course_id`: UUID (FK -> `courses.id`, RESTRICT)
   - `academic_period_id`: UUID (FK -> `academic_periods.id`, RESTRICT)
   - `lecturer_id`: UUID (FK -> `lecturers.id`, RESTRICT)
   - `class_code`: VARCHAR(20) NOT NULL (e.g. 'A', 'B')
   - `capacity`: SMALLINT NOT NULL (CHECK capacity > 0)
   - `enrolled_count`: SMALLINT DEFAULT 0 NOT NULL (CHECK enrolled_count >= 0 AND enrolled_count <= capacity)
   - `status`: VARCHAR(20) DEFAULT 'open' NOT NULL ('open', 'closed', 'cancelled')
   - `timestamps`
   - *Unique Composite*: `(course_id, academic_period_id, class_code)`
   - *Indexes*: `academic_period_id`, `lecturer_id`

9. **`schedules`**:
   - `id`: UUID (PK)
   - `course_class_id`: UUID (FK -> `course_classes.id`, CASCADE)
   - `room_id`: UUID (FK -> `rooms.id`, RESTRICT)
   - `day_of_week`: SMALLINT NOT NULL (1=Senin ... 7=Minggu)
   - `starts_at`: TIME NOT NULL
   - `ends_at`: TIME NOT NULL
   - `timestamps`
   - *Check Constraint*: `ends_at > starts_at`
   - *Indexes*: `course_class_id`, `room_id`, `day_of_week`


