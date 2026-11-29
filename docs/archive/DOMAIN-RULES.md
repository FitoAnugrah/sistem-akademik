# Academic Domain Rules

Rules that must be confirmed with the campus before production.

## Student status
Possible:
- active
- leave
- graduated
- dismissed
- inactive

## KRS
Confirm:
- maximum SKS per semester
- minimum/maximum credits by GPA
- prerequisite minimum grade
- whether retake is allowed
- class capacity behavior
- whether KRS needs advisor approval
- add/drop deadline
- whether approved KRS can be edited

## Grades
Confirm:
- grading scale
- grade point mapping
- minimum passing grade
- retake calculation
- whether old grades remain visible
- grade revision authority

## Billing (Phase 7 — Implemented)
- **Authority**: Invoices are created, updated, and cancelled exclusively by Finance (`finance`) and Super Admin (`super_admin`). Academic Admin and Lecturer roles have zero billing management rights (403 Forbidden).
- **Student Ownership & Privacy**: Students can view only their own invoices. Draft invoices are strictly hidden from students. IDOR prevention is enforced server-side.
- **Invoice Lifecycle**: Allowed states are `draft`, `issued`, `partially_paid`, `paid`, `overdue`, `cancelled`.
- **Immutability**: Once an invoice is `paid` or `cancelled`, line items, discounts, and totals are strictly immutable. Paid invoices cannot be cancelled without formal refund authorization.
- **Overdue Handling**: An invoice is overdue when `due_at < now()` and remaining balance > 0.
- **Date Constraints**: `due_at` must be equal to or after `issued_at`.
- **Amounts & Currency**: Amounts are non-negative decimal values in `IDR`. Subtotal is computed as `sum(quantity * unit_price)`. Total is `max(0, subtotal - discount)`. Remaining balance is `max(0, total - paid_total)`.
- **Auditability**: All invoice creations, updates, cancellations, and manual settlements are recorded in `audit_logs`.

## Documents
Confirm:
- who can generate each document
- document expiry
- e-signature requirements
- whether generated PDF is immutable

## Notifications
Confirm:
- required channels
- reminder schedule
- quiet hours
