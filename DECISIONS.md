# Architecture Decision Records

## ADR-001 — Modular Monolith

Decision:
Use a Laravel modular monolith rather than microservices.

Reason:
The system is still an MVP. A modular monolith reduces operational complexity and is easier for an AI coding agent to maintain.

Status: Accepted.

## ADR-002 — Next.js + Laravel

Decision:
Use Next.js for web UX and Laravel for API/business logic.

Reason:
Clear separation of concerns and good long-term flexibility for web/mobile clients.

Status: Accepted.

## ADR-003 — PostgreSQL

Decision:
Use PostgreSQL for transactional data.

Reason:
Academic and financial domains are strongly relational and require integrity constraints.

Status: Accepted.

## ADR-004 — Payment Adapter

Decision:
Integrate the existing payment gateway through a provider interface.

Reason:
Provider-specific details should not spread through application business logic.

Status: Accepted.

## ADR-005 — Private Documents

Decision:
Documents are private by default.

Reason:
Academic documents can contain personal and financial information.

Status: Accepted.

## ADR-006 — Cookie-based Auth

Decision:
Use Laravel Sanctum session/cookie authentication for the web application.

Reason:
Avoid storing auth secrets in localStorage and keep authentication concerns in the backend.

Status: Accepted, subject to deployment topology validation.

## ADR-007 — Testing Framework (Pest)

Decision:
Use Pest PHP as the primary backend test framework for unit and feature testing.

Reason:
Expressive, concise testing syntax with seamless Laravel integration and faster developer velocity.

Status: Accepted.

## ADR-008 — User Primary Key Format (UUID)

Decision:
Use UUID for User model primary keys, matching DATABASE-DESIGN.md.

Reason:
Prevents ID enumeration attacks and ensures distributed ID uniqueness across services.

Status: Accepted.

## ADR-009 — PostgreSQL Version (18.x)

Decision:
Target PostgreSQL 18.x for database infrastructure (Docker Compose image `postgres:18-alpine` and CI pipeline).

Reason:
Adheres to project specification and native host environment (`psql (PostgreSQL) 18.3`).

Status: Accepted.

## ADR-010 — Laravel Framework Version (13.x)

Decision:
Use Laravel 13 (`laravel/framework: ^13.0`, installed `v13.32.0`) on PHP 8.3+.

Reason:
Complies strictly with approved technical specifications and leverages modern framework features.

Status: Accepted.

## ADR-011 — KRS Seat Allocation & Persisted State Architecture

Decision:
1. Maintain explicit two-counter tracking on `course_classes`: `enrolled_count` (confirmed seats from approved KRS) and `reserved_count` (temporarily claimed seats from submitted KRS awaiting review). The combined constraint `enrolled_count + reserved_count <= capacity` is enforced at both the database level and Eloquent saving hook.
2. Restrict persisted `krs.status` enum strictly to 4 states: `draft`, `submitted`, `approved`, `rejected`. Cancellation reopens the record directly (`submitted` -> `draft`) and is recorded via the `krs.cancelled` audit event rather than leaving an unused persisted status.

Reason:
Eliminates ambiguous counter semantics, prevents race conditions during high-concurrency last-seat submissions, and avoids ghost states in the database schema.

Status: Accepted.

## ADR-012 — Grade Scale, Numeric Breakpoints & Grading Rules

Decision:
Use the following project-confirmed 9-tier grading scale and numeric score-to-letter breakpoints:

| Numeric Range  | Letter | Grade Point |
|----------------|--------|-------------|
| 85.00–100.00   | A      | 4.00        |
| 80.00–84.99    | A-     | 3.75        |
| 75.00–79.99    | B+     | 3.50        |
| 70.00–74.99    | B      | 3.00        |
| 65.00–69.99    | B-     | 2.75        |
| 60.00–64.99    | C+     | 2.50        |
| 55.00–59.99    | C      | 2.00        |
| 40.00–54.99    | D      | 1.00        |
|  0.00–39.99    | E      | 0.00        |

Grading rules:
- D (1.00) and above: passing; E (0.00): failing.
- Draft grades are visible only to assigned lecturers and academic administrators.
- Published grades are visible to students. Student KHS and grade endpoints never expose draft grades.
- Retake policy: the highest published grade point counts for cumulative IPK. All historical attempts remain stored in the database.
- Prerequisite evaluation uses the best published grade result, consistent with the retake policy.
- Draft-only grades do not satisfy prerequisites.
- Assigned lecturer may save and publish draft grades directly.
- Academic Admin may perform authorized override/correction of published grades with mandatory audit logging.

Reason:
Grading scale confirmed by project owner. Keeping all 9 tiers, numeric breakpoints, and business rules as authoritative project documents prevents future ambiguity and ensures GradeScaleService, GpaCalculationService, and all related tests reflect the confirmed behaviour.

Status: Accepted.
