# TODO — Implementation Roadmap

Status:
- [ ] not started
- [~] in progress
- [x] done
- [!] blocked

## Phase 0 — Product Foundation

- [ ] Confirm system name and campus branding
- [ ] Confirm roles and permissions
- [ ] Confirm academic business rules
- [ ] Confirm payment gateway contract
- [ ] Confirm document categories
- [ ] Confirm academic period model

## Phase 1 — Repository & Infrastructure

- [x] Initialize monorepo/repository
- [x] Create Next.js frontend
- [x] Create Laravel API
- [x] Configure PostgreSQL
- [x] Configure Redis
- [x] Docker Compose
- [x] Nginx local/prod config
- [x] Environment variables
- [x] CI pipeline
- [x] Code formatting/linting
- [x] Pre-commit checks

## Phase 2 — Auth & User

- [x] User model
- [x] Role/permission model
- [x] Sanctum
- [x] Login
- [x] Logout
- [x] Me endpoint
- [x] Forgot password
- [x] Reset password
- [x] Login rate limit
- [x] Frontend protected routes
- [x] Unauthorized page

## Phase 3 — Academic Master Data

- [x] Faculty
- [x] Program
- [x] Academic period
- [x] Course
- [x] Prerequisite
- [x] Lecturer
- [x] Course class
- [x] Room
- [x] Schedule

## Phase 4 — Student

- [x] Student profile
- [x] Dashboard API
- [x] Dashboard UI
- [x] Schedule UI
- [x] Responsive mobile layout

## Phase 5 — KRS

- [x] KRS model
- [x] KRS items
- [x] Credit limit rule
- [x] Prerequisite rule
- [x] Capacity rule
- [x] Duplicate rule
- [x] Schedule conflict rule
- [x] Submit flow
- [x] Approval flow
- [x] Rejection flow
- [x] Audit

## Phase 6 — Grades

- [x] Grade model
- [x] Grade entry for lecturer
- [x] Grade publishing
- [x] GPA calculation
- [x] KHS
- [x] PDF KHS

## Phase 7 — Billing

- [x] Invoice model
- [x] Invoice item
- [x] Billing list
- [x] Billing detail
- [x] Payment history
- [x] Finance admin

## Phase 8 — Existing Payment Gateway

- [x] Provider adapter
- [x] Create payment
- [x] Status query
- [x] Webhook endpoint
- [x] Signature verification
- [x] Idempotency
- [x] Amount verification
- [x] Reconciliation job
- [x] Payment notifications
- [x] Test sandbox

## Phase 9 — Documents & Storage Integration Readiness (VM1/VM2) [Part A: CLOSED]

- [x] Storage provider contract (`StorageProviderInterface`)
- [x] LocalStorageAdapter (dev signed URL simulation)
- [x] Vm2StorageAdapter (contract boundary for existing VM2 storage)
- [x] Document metadata model & SQLite-compatible migration (`documents` table)
- [x] Scope isolation (private SIAKAD documents vs VM2 public cloud storage)
- [x] DocumentPolicy & server-side authorization enforcement
- [x] DocumentService (upload, signed URL generation, soft delete)
- [x] Student endpoints (`GET /documents`, `GET /documents/{id}`, `GET /documents/{id}/download`)
- [x] Admin document endpoints (`POST /admin/documents`, `DELETE /admin/documents/{id}`)
- [x] Storage health check endpoint (`GET /health/storage`)
- [x] Next.js frontend pages (`/documents`, `/documents/[id]`) with TypeScript & production build passing
- [x] Automated feature tests with FakeStorageProvider (16 tests passed)
- [x] **Phase 9 Part A: CLOSED** (All 16 document tests pass, 0 regressions in storage domain)
- [ ] Part B: Production VM2 configuration & endpoint handshake (when VM2 endpoints are active)

### Known Technical Debt / Follow-Up Items:
- [ ] **KRS Baseline FormRequest Validation**: Backend regression shows 261 passed, 15 failed (1048 assertions). All 15 failures are pre-existing in `KrsApiTest` and `AdminKrsReviewApiTest` due to `krs_id` required rule in `AddKrsItemRequest` and `RejectKrsRequest`. Explicitly deferred as technical debt outside Phase 9 scope.

## Phase 10 — Notifications [CLOSED]

- [x] `notifications` table migration (UUID PK, indexed on `user_id`, `read_at`, `category`, `idempotency_key`)
- [x] `notification_preferences` table migration (per-user, per-category, per-channel opt-in/opt-out)
- [x] `Notification` model (UUID, scopes: `unread/read/category`, `markAsRead()`, `category_label` accessor)
- [x] `NotificationPreference` model (upsert, default enabled)
- [x] `User` model updated with `notifications()`, `unreadNotifications()`, `notificationPreferences()`
- [x] `NotificationChannelInterface` contract
- [x] `NotificationPayload` DTO
- [x] `InAppChannel` (deduplication via `idempotency_key`)
- [x] `NotificationPreferenceService` (defaults, upsert, per-user isolation)
- [x] `NotificationDispatcherService` (failure isolation — errors logged, never rethrown)
- [x] Domain events: `KrsSubmittedEvent`, `KrsApprovedEvent`, `KrsRejectedEvent`, `KrsPeriodOpenedEvent`, `GradesPublishedEvent`, `InvoiceIssuedEvent`, `PaymentSettledEvent`, `PaymentFailedEvent`, `DocumentAvailableEvent`
- [x] Listeners: `SendKrsNotificationListener`, `SendGradeNotificationListener`, `SendBillingNotificationListener`, `SendDocumentNotificationListener`
- [x] `DispatchPeriodOpenedNotificationsJob` (safe chunked fan-out, 200 per chunk, idempotent)
- [x] Domain hooks: `KrsWorkflowService`, `GradeEntryService`, `InvoiceService`, `PaymentWebhookController`, `DocumentService` all emit events inside `DB::afterCommit`
- [x] API routes (all under `auth:sanctum`):
  - `GET /api/v1/notifications` (paginated, filterable by category & status)
  - `GET /api/v1/notifications/unread-count`
  - `PATCH /api/v1/notifications/{id}/read` (IDOR-guarded)
  - `POST /api/v1/notifications/mark-all-read`
  - `GET /api/v1/notifications/preferences`
  - `PATCH /api/v1/notifications/preferences`
- [x] `NotificationController`, `NotificationPolicy`, `NotificationResource`, `NotificationPreferenceResource`, `UpdateNotificationPreferenceRequest`
- [x] `StudentDashboardController@summary` updated with `recent_notifications`
- [x] Frontend TypeScript types (`apps/web/types/notification.ts`)
- [x] Frontend API client (`apps/web/lib/api/notifications.ts`)
- [x] `useNotifications` polling hook (45 second interval, mark-as-read, mark-all-read)
- [x] Topbar notification bell popover (unread badge, 5 recent items, "Tandai Semua Dibaca", link to `/notifications`)
- [x] `/notifications` page (category tabs, notification cards, preferences toggle panel)
- [x] `NotificationApiTest` — 21 tests, all pass (listing, filtering, IDOR, mark-read, preferences)
- [x] `NotificationIntegrationTest` — 13 tests, all pass (InAppChannel, dispatcher, preference service, model scopes)
- [x] Full regression: **295 passed, 15 failed (1164 assertions)** — 15 failures are pre-existing KRS baseline debt, zero Phase 10 regressions
- [x] `pnpm run build` passes — `/notifications` route compiled, TypeScript clean

## Phase 11 — Admin

- [ ] Student management
- [ ] Lecturer management
- [ ] Course management
- [ ] Class management
- [ ] Schedule management
- [ ] KRS review
- [ ] Invoice management
- [ ] Payment monitoring
- [ ] Document management
- [ ] Audit logs

## Phase 12 — Hardening

- [ ] Security review
- [ ] Authorization review
- [ ] API validation review
- [ ] File upload security review
- [ ] Payment replay test
- [ ] Performance test
- [ ] DB index review
- [ ] Backup/restore test
- [ ] Error monitoring
- [ ] Production env review

## Phase 13 — Release

- [ ] Production database
- [ ] Migration
- [ ] Storage bucket
- [ ] HTTPS
- [ ] Domain
- [ ] Queue worker
- [ ] Scheduler
- [ ] Monitoring
- [ ] Backup
- [ ] Smoke test
- [ ] UAT
- [ ] Production release
