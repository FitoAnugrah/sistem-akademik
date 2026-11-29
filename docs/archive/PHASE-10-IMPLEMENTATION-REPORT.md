# PHASE 10 — NOTIFICATIONS: IMPLEMENTATION REPORT

**Status: CLOSED**
**Date: 2026-09-23**

---

## Summary

Phase 10 implements the full in-app notification system on VM1 (Laravel 13 API + Next.js 16 frontend). This includes domain events from every major workflow, a failure-isolated dispatcher service, category notification preferences, the topbar popover, and a full `/notifications` center page.

---

## What Was Built

### Backend (Laravel 13 API — `services/api`)

#### Database
| Migration | Table | Notes |
|---|---|---|
| `2026_09_24_000001_create_notifications_table.php` | `notifications` | UUID PK, indexes on `(user_id, read_at)`, `(user_id, category)`, `(user_id, created_at)`, unique `(user_id, idempotency_key)` |
| `2026_09_24_000002_create_notification_preferences_table.php` | `notification_preferences` | Unique `(user_id, category, channel)` |

#### Models
- `App\Models\Notification` — UUID, `unread/read/category` scopes, `markAsRead()`, `category_label` accessor
- `App\Models\NotificationPreference` — category opt-in/out per channel, constants for channels
- `App\Models\User` — extended with `notifications()`, `unreadNotifications()`, `notificationPreferences()`

#### Channel Abstraction
- `App\Contracts\NotificationChannelInterface` — contract for delivery channels
- `App\DTOs\Notification\NotificationPayload` — immutable DTO
- `App\Services\Notification\Channels\InAppChannel` — persists to DB with `firstOrCreate` idempotency via `idempotency_key`
- Abstract contracts for email/WhatsApp remain stubbed (not implemented in MVP)

#### Service Layer
- `NotificationPreferenceService` — defaults to enabled for unconfigured preferences, upsert support
- `NotificationDispatcherService` — **failure isolation guaranteed**: all `Throwable` errors are caught, logged via `Log::error`, and never rethrown to prevent rollback of caller transactions

#### Domain Events & Listeners
| Event | Category | Trigger Point |
|---|---|---|
| `KrsSubmittedEvent` | KRS | `KrsWorkflowService::submit` |
| `KrsApprovedEvent` | KRS | `KrsWorkflowService::approve` |
| `KrsRejectedEvent` | KRS | `KrsWorkflowService::reject` |
| `KrsPeriodOpenedEvent` | KRS | Academic period activation |
| `GradesPublishedEvent` | Grade | `GradeEntryService::publishGrades` |
| `InvoiceIssuedEvent` | Billing | `InvoiceService::createInvoice` |
| `PaymentSettledEvent` | Billing | `PaymentWebhookController` (authoritative settlement only) |
| `PaymentFailedEvent` | Billing | `PaymentWebhookController` (authoritative expiry/cancel only — never from browser redirect) |
| `DocumentAvailableEvent` | Document | `DocumentService::upload` |

All domain hooks use `DB::afterCommit` to ensure notifications are only dispatched after the transaction successfully commits.

#### Job
- `DispatchPeriodOpenedNotificationsJob` — fans out to all active students in batches of 200 with per-recipient idempotency key `krs_period_opened_{period_id}_{user_id}`

#### API Endpoints (all under `auth:sanctum`)
| Method | Route | Description |
|---|---|---|
| `GET` | `/api/v1/notifications` | Paginated list, filterable by `category` and `status` |
| `GET` | `/api/v1/notifications/unread-count` | Lightweight badge count |
| `PATCH` | `/api/v1/notifications/{id}/read` | Mark single notification read (IDOR guarded) |
| `POST` | `/api/v1/notifications/mark-all-read` | Mark all unread as read |
| `GET` | `/api/v1/notifications/preferences` | Get user category preferences |
| `PATCH` | `/api/v1/notifications/preferences` | Update category preference |

All endpoints enforce server-side ownership checks. `PATCH /{id}/read` explicitly verifies `notification.user_id === auth.id` before the Gate authorize call, preventing IDOR.

### Frontend (Next.js 16 — `apps/web`)

#### Files Created/Modified
| File | Description |
|---|---|
| `apps/web/types/notification.ts` | TypeScript types for notifications and preferences |
| `apps/web/lib/api/notifications.ts` | API client functions |
| `apps/web/hooks/useNotifications.ts` | Polling hook (45s interval), mark-as-read, mark-all-read |
| `apps/web/components/layout/Topbar.tsx` | **Modified** — notification bell replaced with popover (dynamic unread badge, 5 recent, "Tandai Semua Dibaca", link to `/notifications`) |
| `apps/web/app/(app)/notifications/page.tsx` | **Created** — Full notification center with category tabs, notification cards, preferences toggle panel |

---

## Wording Guards (as approved)

### Failure Isolation
> Notification failures must never rollback, abort, or invalidate the committed academic or financial transaction.
>
> In local synchronous development mode, notification processing may add post-commit request latency. Production/staging should use asynchronous Redis queue processing so notification delivery does not block the main transaction/request path.

**Implemented**: `NotificationDispatcherService::dispatch` wraps all channel sends in `try/catch(\Throwable)` and only logs errors.

### Payment Failed Event
> `PaymentFailedEvent` may only be emitted after a legitimate VM1-side payment state transition originating from an authoritative gateway status/reconciliation result or an authorized expiry/cancellation flow.
>
> Client-side/browser redirects must never emit `PaymentFailedEvent`.

**Implemented**: `PaymentWebhookController` only emits `PaymentFailedEvent` from the webhook handler on status `failed` or `expired` from the gateway. No browser redirect path emits this event.

---

## Test Results

### Phase 10 Notification Tests
```
PASS  Tests\Feature\Notification\NotificationApiTest
  ✓ unauthenticated request is rejected
  ✓ authenticated user receives their notifications
  ✓ response includes unread_count in meta
  ✓ can filter notifications by category
  ✓ can filter notifications by status=unread
  ✓ can filter notifications by status=read
  ✓ unread-count returns correct count
  ✓ unread-count is isolated per user
  ✓ can mark own notification as read
  ✓ IDOR: cannot mark another users notification as read
  ✓ returns 404 for non-existent notification
  ✓ marking already-read notification is idempotent
  ✓ mark-all-read marks all unread notifications for current user
  ✓ mark-all-read returns 0 when no unread notifications
  ✓ preferences returns all categories with default enabled=true
  ✓ can update notification preference to disabled
  ✓ can re-enable a previously disabled preference
  ✓ preference update requires valid category
  ✓ preference update requires is_enabled field
  ✓ preferences are isolated per user
  ✓ notification resource contains all expected fields

PASS  Tests\Feature\Notification\NotificationIntegrationTest
  ✓ InAppChannel persists a notification to the database
  ✓ InAppChannel is idempotent when idempotency_key is the same
  ✓ InAppChannel creates separate notifications for different keys
  ✓ dispatcher delivers notification when preference is enabled (default)
  ✓ dispatcher suppresses notification when preference is disabled
  ✓ dispatcher failure isolation: exception does not propagate to caller
  ✓ isChannelEnabled returns true by default for unconfigured categories
  ✓ isChannelEnabled returns false after preference set to disabled
  ✓ setPreference upserts correctly (idempotent)
  ✓ getPreferencesForUser returns all categories with defaults
  ✓ Notification unread scope returns only unread
  ✓ Notification markAsRead sets read_at timestamp
  ✓ Notification category_label accessor returns localized label

Tests: 34 passed (116 assertions)
```

### Full Regression Suite
```
Tests: 295 passed, 15 failed (1164 assertions)
```

**All 15 failures are pre-existing KRS baseline debt** (`krs_id` required rule in `AddKrsItemRequest` and `RejectKrsRequest`). Zero new regressions introduced by Phase 10.

The baseline count increased from 261 to 295 passed — the 34 new Phase 10 tests account for the increase.

### Frontend Build
```
pnpm run build → ✓ SUCCESS

Route (app)
├ ○ /notifications   ← Phase 10 route compiled
TypeScript: No errors
```

---

## Definition of Done Verification

| Criterion | Status |
|---|---|
| Implementation complete | ✅ |
| Phase 10 tests pass (34/34) | ✅ |
| Zero new regressions beyond 15 KRS baseline | ✅ |
| TypeScript clean | ✅ |
| Next.js production build passes | ✅ |
| Error/loading/empty states exist in frontend | ✅ |
| Authorization enforced server-side (IDOR) | ✅ |
| Failure isolation enforced (notifications never abort transactions) | ✅ |
| PaymentFailedEvent only from authoritative webhook path | ✅ |
| TODO.md updated | ✅ |

---

## Out of Scope (Not Implemented)

- Real Email (SMTP) delivery — abstract contract only
- Real WhatsApp delivery — abstract contract only
- Mobile push notifications (PRD §8, out of MVP)
- Admin broadcast/campaign marketing UI — Phase 11
- Real VM2 integration — Phase 9 Part B (pending VM2 endpoints)
