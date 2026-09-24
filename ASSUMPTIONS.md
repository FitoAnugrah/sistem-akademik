# Assumptions Log

This file records assumptions made while requirements are incomplete.

## A-001 — User Roles
Initial roles:
- student
- lecturer
- academic_admin
- finance
- super_admin

Status: proposed.

## A-002 — Database
PostgreSQL is the source of truth for transactional academic and payment data.

Status: proposed.

## A-003 — Payment Gateway
Gateway is existing/custom and will be integrated through an adapter.

No provider-specific behavior is assumed.

## A-004 — Documents
Documents are private by default and stored in S3-compatible object storage.

Status: proposed.

## A-005 — Authentication
Laravel Sanctum session/cookie authentication is the default.

Status: proposed.

## A-006 — KRS Approval
KRS can require academic admin approval.

Exact approval policy may vary by campus.

## A-007 — Grading Scale

Confirmed (Phase 6): The project uses a 9-tier grading scale.

Project-confirmed grade point mapping:

| Letter | Grade Point | Numeric Range    |
|--------|-------------|------------------|
| A      | 4.00        | 85.00–100.00     |
| A-     | 3.75        | 80.00–84.99      |
| B+     | 3.50        | 75.00–79.99      |
| B      | 3.00        | 70.00–74.99      |
| B-     | 2.75        | 65.00–69.99      |
| C+     | 2.50        | 60.00–64.99      |
| C      | 2.00        | 55.00–59.99      |
| D      | 1.00        | 40.00–54.99      |
| E      | 0.00        |  0.00–39.99      |

Retake policy: highest/best published grade counts for cumulative IPK.
All historical attempts remain stored.
Prerequisite evaluation uses best published grade.

Status: CONFIRMED. See ADR-012.

## A-008 — KHS PDF Generation Scope

Phase 6 generates basic KHS PDF server-side via `barryvdh/laravel-dompdf`.
The PDF is streamed to the browser on demand.

Phase 9 remains responsible for:
- document storage in object storage (S3-compatible)
- transcript and document management
- signed/private URLs
- immutable document archives

Status: CONFIRMED.

## Rule

Whenever an assumption is confirmed or rejected, update:
- this file,
- PRD,
- relevant schema/API docs,
- TODO.
