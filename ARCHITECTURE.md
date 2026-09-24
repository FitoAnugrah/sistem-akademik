# System Architecture

## 1. Architecture Style

MVP menggunakan modular monolith pada backend Laravel dengan frontend Next.js terpisah.

Jangan membuat microservices dulu.

## 2. Domains

Backend dibagi secara konseptual:

```text
Auth
Users
Students
Academics
Schedules
KRS
Grades
Billing
Payments
Documents
Notifications
Audit
```

## 3. Request Flow

```text
Next.js
  |
  | HTTPS
  v
Nginx
  |
  +--> Next.js
  |
  +--> Laravel API
          |
          +--> PostgreSQL
          +--> Redis
          +--> Object Storage
          +--> Payment Gateway
```

## 4. Authentication

Recommended:
- Laravel Sanctum.
- Secure HttpOnly session cookie.
- CSRF protection.
- CORS allowlist.
- No auth token in localStorage.

Production:
```text
https://app.example.ac.id
https://api.example.ac.id
```

Atur Sanctum stateful domains, CORS, session domain, secure cookies, dan HTTPS.

## 5. Authorization

Authorization wajib backend-first.

Contoh:
```text
StudentPolicy
InvoicePolicy
DocumentPolicy
KrsPolicy
GradePolicy
```

Frontend hanya menyembunyikan UI, bukan security boundary.

## 6. API convention

Base URL:
`/api/v1`

Response:
```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": {},
  "meta": {}
}
```

Error:
```json
{
  "success": false,
  "message": "Data tidak valid.",
  "errors": {
    "email": ["Format email tidak valid."]
  }
}
```

## 7. Transactions

Gunakan database transaction untuk operasi multi-table.

Contoh:
- submit KRS + audit event
- create invoice + items
- payment callback + transaction update + invoice update
- publish grade + audit

## 8. Idempotency

Operasi berikut wajib idempotent:
- payment initiation bila provider mendukung idempotency key
- payment webhook
- document generation job
- notification dispatch bila duplicate bisa terjadi

## 9. Queues

Gunakan queue untuk:
- email
- notification
- PDF generation
- heavy report
- payment reconciliation
- scheduled reminders

## 10. Observability

Minimal:
- application logs
- request correlation ID
- payment event logs
- audit logs
- queue failure logs

Jangan log:
- password
- API secret
- full payment secret
- sensitive document URL
- authentication cookie

## 11. Background jobs

```text
GenerateKhsPdf
GenerateTranscriptPdf
SendInvoiceReminder
ReconcilePayment
ProcessPaymentWebhook
SendNotification
```

## 12. Caching

Cache:
- current academic period
- course reference data
- program/faculty reference
- dashboard summary jika diperlukan

Jangan cache:
- payment status tanpa strategi invalidation
- authorization result
- sensitive user data secara sembarangan

## 13. Billing Domain Architecture (Phase 7)

```text
HTTP Request
     │
     ├── Student Routes (/api/v1/invoices/*) ──> InvoiceController
     │                                                │
     └── Admin Routes (/api/v1/admin/invoices/*) ──> AdminInvoiceController
                                                      │
                                                      v
                                               InvoiceService
                                                      │
                                        ┌─────────────┴─────────────┐
                                        ▼                           ▼
                                  Invoice Model             AuditService
                                  (InvoiceItem)             (audit_logs)
```
- **Service Layer**: `InvoiceService` encapsulates invoice number generation (`INV/{YYYYMM}/{00001}`), line item arithmetic, atomic transactions, status transitions, and audit logging.
- **Resource Layer**: `InvoiceResource` and `InvoiceItemResource` enforce formatted currency (Rupiah), localized status badges, and computed balance accessors.
- **Authorization**: Route-level `middleware('role:finance,super_admin')` guards administrative actions; controller-level ownership verification guarantees strict IDOR protection for students.
