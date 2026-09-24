# Acceptance Criteria

## Authentication

### AC-AUTH-01
Given valid student credentials, when login succeeds, then student reaches dashboard.

### AC-AUTH-02
Given invalid credentials, system shows user-friendly error without revealing whether an account exists unnecessarily.

### AC-AUTH-03
Given unauthorized student access to admin endpoint, backend returns 403.

## Dashboard

### AC-DASH-01
Dashboard shows current academic period, GPA, credits, KRS status, next schedule, and billing summary.

### AC-DASH-02
Dashboard remains usable on 360px width.

## Schedule

### AC-SCH-01
Student can filter schedule by active academic period.

### AC-SCH-02
Schedule detail includes course, lecturer, room, date/day, start/end time.

## KRS

### AC-KRS-01
Student cannot select duplicate course.

### AC-KRS-02
Student cannot exceed maximum credits.

### AC-KRS-03
Student cannot select course when prerequisite is not met.

### AC-KRS-04
Student cannot submit a KRS containing a schedule conflict.

### AC-KRS-05
Submitted KRS cannot be edited unless business rules explicitly permit a revision state.

## Grades

### AC-GRADE-01
Student sees grade history grouped/filterable by academic period.

### AC-GRADE-02
GPA calculation matches defined academic formula.

## Billing

### AC-BILL-01
Invoice total equals server-calculated sum of invoice items.

### AC-BILL-02
Student can see outstanding amount.

## Payment

### AC-PAY-01
Payment request creates exactly one local transaction for one idempotent request.

### AC-PAY-02
Valid verified success webhook changes transaction and invoice to paid state when amounts match.

### AC-PAY-03
Duplicate webhook does not double-apply payment.

### AC-PAY-04
Invalid webhook signature is rejected.

### AC-PAY-05
Wrong amount does not mark invoice as paid.

### AC-PAY-06
Browser redirect cannot independently mark payment as paid.

## Documents

### AC-DOC-01
Student can download own authorized document.

### AC-DOC-02
Student cannot download another student's private document by changing an ID.

## Audit

### AC-AUDIT-01
Sensitive admin and financial mutations create audit records.

## Quality

### AC-QUAL-01
Critical workflows have automated tests.

### AC-QUAL-02
Frontend typecheck passes.

### AC-QUAL-03
Backend test suite passes.

### AC-QUAL-04
Production build succeeds.
