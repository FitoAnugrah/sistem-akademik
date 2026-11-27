# API Specification

Base:
`/api/v1`

## Authentication

### POST /auth/login
Input:
```json
{
  "identifier": "12345678",
  "password": "secret"
}
```

### POST /auth/logout

### GET /auth/me

### POST /auth/forgot-password

### POST /auth/reset-password

## Dashboard

### GET /dashboard/summary
Returns:
- student status
- GPA
- credits
- current period
- next schedule
- KRS status
- outstanding invoice
- recent notifications

## Student

### GET /student/profile
### PATCH /student/profile
Only editable fields.

## Schedule

### GET /schedules
Query:
- period
- day
- lecturer
- room
- page
- per_page

### GET /schedules/weekly

## KRS

### GET /krs/current
### GET /krs/available-courses
### POST /krs/items
Input:
```json
{
  "course_class_id": "uuid"
}
```
*Note*: Capacity check is advisory during draft selection.

### DELETE /krs/items/{id}
### POST /krs/submit
Authoritatively validates all 10 gates (blocking capacity check), reserves seats, sets `status = 'submitted'`.

### POST /krs/cancel
Transitions `submitted -> draft`, releases reserved seats.

### POST /krs/reopen
Transitions `rejected -> draft`. Direct item mutations (`addItem`, `removeItem`) while in `rejected` status return `409 KRS_STATUS_CONFLICT`.

### GET /krs/history

## Admin KRS Review

### GET /admin/krs
### GET /admin/krs/{id}
### POST /admin/krs/{id}/approve
Converts reserved seats to enrolled seats, sets `status = 'approved'`.
### POST /admin/krs/{id}/reject
Input:
```json
{
  "reason": "Alasan evaluasi minimal 10 karakter..."
}
```
Releases reserved seats, records reason, sets `status = 'rejected'`.

Backend validates:
- active period
- prerequisite
- duplicate course
- capacity (advisory on draft addition, blocking on submit)
- credit limit
- schedule conflict

## Grades

### GET /grades
### GET /grades/summary
### GET /grades/khs/{period}/download

## Billing (Phase 7 — Implemented)

### GET /invoices
- Auth: `auth:sanctum` (student)
- Returns authenticated student's invoices. Excludes drafts.
- Query params: `status`, `academic_period_id`, `page`, `per_page`
- Meta: includes `total_unpaid`, `total_paid`, `formatted_total_unpaid`, `formatted_total_paid`, `overdue_count`

### GET /invoices/{id}
- Auth: `auth:sanctum` (student)
- Returns invoice detail with items and academic period.
- Strictly enforces IDOR prevention (403 if not owned by student; 403 if draft).

### GET /invoices/{id}/items
- Auth: `auth:sanctum` (student)
- Returns itemized list of charges for the student's invoice.

### Admin Billing Endpoints (Namespace: `/api/v1/admin/invoices`)
- Auth: `auth:sanctum`, middleware: `role:finance,super_admin`
- `GET /admin/invoices`: List all invoices across institution with filters (`status`, `student_id`, `academic_period_id`, `q`).
- `GET /admin/invoices/{id}`: Detailed view of invoice with student, creator, items, and audit context.
- `POST /admin/invoices`: Create new invoice with items. Auto-generates `INV/{YYYYMM}/{00001}` if omitted.
- `PATCH /admin/invoices/{id}`: Update draft or issued invoice. Paid/cancelled invoices are strictly immutable.
- `POST /admin/invoices/{id}/cancel`: Void/cancel an invoice with a required cancellation reason.
- `POST /admin/invoices/{id}/payments`: Record manual settlement / teller payment verification.

## Payments (Phase 8 — Pending Payment Gateway Integration)

### POST /invoices/{invoice}/payments
Creates a transaction through payment gateway.

### GET /payments/{id}
Returns normalized local payment status.

### POST /payments/{id}/cancel
Only when supported.

### POST /webhooks/payment/{provider}
Provider callback endpoint.

Webhook endpoint:
- must not use student session auth
- must verify signature
- must support replay/duplicate delivery
- must return provider-expected HTTP response

## Documents

### GET /documents
### GET /documents/{id}
### GET /documents/{id}/download-url

Do not expose raw object storage URL unless it is intentionally public.

## Notifications

### GET /notifications
### PATCH /notifications/{id}/read
### PATCH /notifications/read-all

## Admin endpoints

Namespace:
`/api/v1/admin/...`

Examples:
- students
- lecturers
- courses
- classes
- schedules
- academic-periods
- invoices
- payments
- documents
- audit-logs

All admin endpoints require explicit permission.

## Pagination

Default:
`page=1&per_page=20`

Response meta:
```json
{
  "current_page": 1,
  "per_page": 20,
  "total": 100,
  "last_page": 5
}
```

## HTTP semantics

- 200 OK — success
- 201 Created — created
- 204 No Content — deleted/no body
- 400 Bad Request — malformed
- 401 Unauthorized — not authenticated
- 403 Forbidden — no permission
- 404 Not Found
- 409 Conflict — business conflict
- 422 Validation error
- 429 Rate limited
- 500 Server error

Use `409` for business conflicts such as schedule clash when appropriate.
