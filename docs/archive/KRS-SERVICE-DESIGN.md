# KRS Domain Services & Validation Engine Design

> **Document Status:** Authoritative Architecture & Technical Specification (Phase 5B Planning Only)  
> **Scope:** Domain Service Contracts, Validation Pipeline Engine, Prerequisite Boundary, Credit Quota Strategy, Timetable Conflict Theorem, Concurrency Locking, and Transactional Boundaries.  
> **Phase Constraint:** Strictly design-only. No migrations, controllers, API routes, or production application code are implemented in this phase.

---

## 1. Architectural Overview & Service Topology

The KRS subsystem is structured as a pure domain-driven service layer residing between the HTTP controllers and the Eloquent persistence models. Business logic, mathematical constraints, and transactional safety are completely encapsulated within specialized domain services.

```text
                                 HTTP Layer
                       (Controllers / Form Requests)
                                     │
                                     ▼
                        ┌─────────────────────────┐
                        │   KrsWorkflowService    │ ◄── Orchestrates state transitions,
                        └────────────┬────────────┘     locks, and transactional boundaries
                                     │
             ┌───────────────────────┼───────────────────────┐
             │                       │                       │
             ▼                       ▼                       ▼
┌─────────────────────────┐ ┌───────────────────┐ ┌────────────────────────┐
│  KrsValidationService   │ │ SeatReservation   │ │      AuditService      │
└────────────┬────────────┘ │     Service       │ └────────────────────────┘
             │              └───────────────────┘
   ┌─────────┼─────────┐
   │         │         │
   ▼         ▼         ▼
┌────────┐ ┌────────┐ ┌────────┐
│Prereq- │ │Credit- │ │Schedule│
│uisite  │ │Limit   │ │Conflict│
│Service │ │Service │ │Service │
└────────┘ └────────┘ └────────┘
```

---

## 2. Validation Pipeline Sequence

When evaluating a candidate course class (`CourseClass`) for addition into a student's study plan (`KrsItem`) or during final submission (`Krs`), the pipeline executes a cascading sequence of 10 deterministic validation gates.

```text
[Candidate Class Request]
           │
           ▼
[Gate 01] Authenticated Student Exists? ────────────► [Fail] STUDENT_NOT_FOUND (Blocking)
           │ [Pass]
           ▼
[Gate 02] Student Status Active? ───────────────────► [Fail] STUDENT_STATUS_INACTIVE (Blocking)
           │ [Pass]
           ▼
[Gate 03] Academic Period Currently Active? ────────► [Fail] PERIOD_NOT_ACTIVE (Blocking)
           │ [Pass]
           ▼
[Gate 04] Target Class & Subject Active? ───────────► [Fail] CLASS_NOT_AVAILABLE (Blocking)
           │ [Pass]
           ▼
[Gate 05] Target Class Status Open? ────────────────► [Fail] CLASS_STATUS_CLOSED (Blocking)
           │ [Pass]
           ▼
[Gate 06] Capacity Available? ──────────────────────► [Fail] CLASS_CAPACITY_FULL (Advisory on draft, Blocking on submit)
           │ [Pass]
           ▼
[Gate 07] Duplicate Course Check? ──────────────────► [Fail] DUPLICATE_COURSE_SELECTED (Blocking)
           │ [Pass]
           ▼
[Gate 08] Prerequisites Satisfied? ─────────────────► [Fail] PREREQUISITE_NOT_MET (Blocking)
           │ [Pass]
           ▼
[Gate 09] Credit Limit Within Quota? ───────────────► [Fail] CREDIT_LIMIT_EXCEEDED (Blocking)
           │ [Pass]
           ▼
[Gate 10] Timetable Schedule Conflict Free? ────────► [Fail] SCHEDULE_TIMETABLE_CONFLICT (Blocking)
           │ [Pass]
           ▼
[Validation Result: VALID (All Gates Passed)]
```

### 2.1 Exhaustive Pipeline Gate Specification

| # | Gate Name | Input | Success Condition | Failure Code | Standard Indonesian Message | Gate Mode |
|---|---|---|---|---|---|---|
| **01** | **Authenticated Student** | Authenticated `$user` | `$user->student !== null` | `STUDENT_NOT_FOUND` | *"Profil mahasiswa tidak ditemukan untuk akun ini."* | **Blocking** |
| **02** | **Student Academic Status** | `$student->academic_status` | `status === 'active'` | `STUDENT_STATUS_INACTIVE` | *"Status akademik Anda ([status]) tidak mengizinkan pengisian KRS."* | **Blocking** |
| **03** | **Active Academic Period** | Target `$academicPeriod` | `status === 'active'` | `PERIOD_NOT_ACTIVE` | *"Periode akademik tidak aktif untuk pengisian KRS."* | **Blocking** |
| **04** | **Class & Subject Offer** | `$courseClassId` | `exists === true` AND `course.is_active === true` | `CLASS_NOT_AVAILABLE` | *"Kelas perkuliahan tidak tersedia atau mata kuliah tidak aktif."* | **Blocking** |
| **05** | **Class Offering Status** | `$courseClass->status` | `status === 'open'` | `CLASS_STATUS_CLOSED` | *"Kelas perkuliahan [kode_kelas] sedang ditutup."* | **Blocking** |
| **06** | **Seat Capacity** | `capacity`, `enrolled_count`, `reserved_count` | `(enrolled + reserved) < capacity` | `CLASS_CAPACITY_FULL` | *"Kapasitas kelas [kode_kelas] sudah penuh ([claimed]/[capacity] kursi terisi/dipesan)."* | **Advisory on Draft / Blocking on Submit** |
| **07** | **Duplicate Subject** | `course_id`, existing draft items | No existing item shares the same `course_id` | `DUPLICATE_COURSE_SELECTED` | *"Mata kuliah [nama_mk] sudah terdaftar pada KRS Anda di kelas [kode_kelas_lama]."* | **Blocking** |
| **08** | **Prerequisites** | `course_prerequisites`, `StudentAcademicHistoryInterface` | All prerequisite courses passed with $\ge \text{minimum\_grade}$ | `PREREQUISITE_NOT_MET` | *"Mata kuliah ini mensyaratkan kelulusan [nama_prasyarat] (Nilai minimum [min_grade])."* | **Blocking** |
| **09** | **Credit Limit (SKS)** | Current SKS $+$ Candidate SKS, `CreditLimitService` | $\text{Total SKS} \le \text{Max SKS}$ | `CREDIT_LIMIT_EXCEEDED` | *"Rencana studi melebihi batas SKS maksimum ([total_sks]/[max_sks] SKS)."* | **Blocking** |
| **10** | **Schedule Conflict** | Candidate schedules, existing draft schedules | $\forall \text{ schedules}: \max(S_1, S_2) \ge \min(E_1, E_2)$ on day $D$ | `SCHEDULE_TIMETABLE_CONFLICT` | *"Jadwal bentrok dengan [nama_mk_bentrok] pada hari [hari], pukul [jam_mulai] - [jam_selesai]."* | **Blocking** |

---

## 3. Validation Result Contract

To ensure predictable parsing across API resources, domain exceptions, and frontend alerts, validation outcomes are represented by a standardized value object:

```php
namespace App\DTOs\Academic;

class ValidationResult
{
    /**
     * @param bool $isValid
     * @param string|null $code Machine-readable uppercase error code
     * @param string|null $message User-facing Indonesian explanation
     * @param array<string, mixed> $details Contextual parameters (conflicting course, SKS totals, seat counts)
     */
    public function __construct(
        public readonly bool $isValid,
        public readonly ?string $code = null,
        public readonly ?string $message = null,
        public readonly array $details = [],
    ) {}

    public static function pass(array $details = []): self
    {
        return new self(isValid: true, code: null, message: null, details: $details);
    }

    public static function fail(string $code, string $message, array $details = []): self
    {
        return new self(isValid: false, code: $code, message: $message, details: $details);
    }

    public function toArray(): array
    {
        return [
            'valid' => $this->isValid,
            'code' => $this->code,
            'message' => $this->message,
            'details' => $this->details,
        ];
    }
}
```

### 3.1 JSON Contract Example (Failed Validation Response)
```json
{
  "valid": false,
  "code": "SCHEDULE_TIMETABLE_CONFLICT",
  "message": "Jadwal bentrok dengan Struktur Data pada hari Senin, pukul 08:00 - 09:40.",
  "details": {
    "conflicting_course_id": "9d90cbef-b677-4cfc-bfa7-32c0fbf61033",
    "conflicting_course_code": "IF201",
    "conflicting_course_name": "Struktur Data",
    "conflicting_class_code": "A",
    "day_of_week": 1,
    "day_name": "Senin",
    "starts_at": "08:00",
    "ends_at": "09:40"
  }
}
```

---

## 4. Duplicate Course Prevention (Course vs. Course Class)

An essential invariant governs course selection: **a student cannot enroll in the same academic subject more than once in a given semester**.

- **Subject vs. Section Distinction**:
  - *Course*: `IF101 Algoritma dan Pemrograman` (Credits: 3)
  - *Course Class A*: Room 301, Monday 08:00–10:30
  - *Course Class B*: Room 302, Tuesday 13:00–15:30
- **Database Level**: `UNIQUE(krs_id, course_class_id)` prevents selecting the *exact same class twice*.
- **Domain Service Level (`KrsValidationService`)**:
  - Before adding candidate class $C_{new}$, the service loads all existing `krs_items` belonging to the current KRS.
  - Queries: Does any existing item reference a `CourseClass` where `course_id === $candidateClass->course_id`?
  - If a match is found:
    - Rejection code: `DUPLICATE_COURSE_SELECTED`
    - Rejection message: `"Mata kuliah [nama_mk] sudah terdaftar pada KRS Anda di kelas [kode_kelas_lama]."`
  - Enforces that selecting Class B when Class A is already in the draft is immediately rejected.

---

## 5. Prerequisite Boundary & Grade Dependency

### 5.1 Contract Interface
Because historical student grades belong to **Phase 6 (Grades & KHS)** and must not be fabricated in Phase 5 production code, the prerequisite evaluation depends strictly on an abstraction:

```php
namespace App\Contracts\Academic;

interface StudentAcademicHistoryInterface
{
    /**
     * Determine if the student has passed the specified course with at least the minimum grade.
     *
     * @param string $studentId UUID of the student
     * @param string $courseId UUID of the prerequisite course
     * @param string|null $minimumGrade Required letter threshold (e.g. 'C')
     * @return bool
     */
    public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool;

    /**
     * Retrieve all course completions for the student as an associative array: course_id => letter_grade.
     *
     * @param string $studentId
     * @return array<string, string>
     */
    public function getCompletedCourses(string $studentId): array;
}
```

### 5.2 Deterministic Behavioral Matrix

| Scenario | Service Implementation | Prerequisite Configuration | Outcome | System Action |
|---|---|---|---|---|
| **Course has NO prerequisites** | Any | None (`prerequisites()->count() === 0`) | **PASS** | Permitted to enroll. Foundational semester courses proceed unconditionally. |
| **Phase 5 Production (Grades pending)** | `UnavailableAcademicHistoryService` | 1 or more prerequisites required | **REJECT** | Returns `PREREQUISITE_NOT_MET`: *"Prasyarat mata kuliah belum terpenuhi: [Nama Prasyarat]. Riwayat nilai akademik resmi belum tersedia."* |
| **Automated Testing** | `FakeAcademicHistoryService` | 1 or more prerequisites required | **DETERMINISTIC** | Returns `true` or `false` based on explicitly injected test history. |
| **Phase 6 Integration (Future)** | `GradeAcademicHistoryService` | Evaluates completed academic transcript | **DYNAMIC** | Checks student final semester grade against `course_prerequisites.minimum_grade`. |

---

## 6. Credit Quota Architecture (`CreditLimitService`)

The credit calculation service decouples study load evaluation from the persistence layer:

```php
namespace App\Contracts\Academic;

use App\Models\Student;
use App\Models\AcademicPeriod;

interface CreditLimitServiceInterface
{
    /**
     * Calculate the maximum allowed credits (SKS) for the student in the given period.
     */
    public function getMaxCredits(Student $student, AcademicPeriod $period): int;

    /**
     * Evaluate whether adding candidate credits exceeds the allowed limit.
     */
    public function evaluate(int $currentCredits, int $candidateCredits, int $maxCredits): ValidationResult;
}
```

### 6.1 Future GPA Extension Hook
- **Current Phase 5 Default**: Derived from `student->program->max_credits_per_term` (development baseline: 24 SKS).
- **Extension Architecture**: `CreditLimitService` delegates threshold lookup to an internal strategy:
  $$\text{Max SKS} = f(\text{Student}, \text{Previous IPS}, \text{Program})$$
  When Phase 6 provides GPA calculation, the formula:
  - $\text{IPS} \ge 3.00 \implies 24\text{ SKS}$
  - $2.50 \le \text{IPS} < 3.00 \implies 21\text{ SKS}$
  - $2.00 \le \text{IPS} < 2.50 \implies 18\text{ SKS}$
  - $\text{IPS} < 2.00 \implies 15\text{ SKS}$
  is activated inside `CreditLimitService` with **zero code modifications** to `KrsValidationService` or controller endpoints.

---

## 7. Timetable Conflict Algorithm (`ScheduleConflictService`)

### 7.1 Mathematical Theorem
Two classes $C_A$ and $C_B$ conflict if and only if they meet on the same day of the week and their scheduled time intervals overlap:
$$\text{Day}(S_A) = \text{Day}(S_B) \quad \land \quad \max(S_A.\text{start}, S_B.\text{start}) < \min(S_A.\text{end}, S_B.\text{end})$$

Equivalent interval intersection condition:
$$S_A.\text{start} < S_B.\text{end} \quad \land \quad S_B.\text{start} < S_A.\text{end}$$

### 7.2 Student Scope Isolation
- The timetable collision detector **exclusively compares** the candidate class against the classes currently selected in the **authenticated student's active draft KRS**.
- It does **not** evaluate lecturer availability or room availability (which are established during master-data schedule scheduling in Phase 3).
- **Conflict Payload Output**: If a collision is discovered, the service immediately generates a structured descriptor pinpointing the conflicting course, day, and time window.

---

## 8. High-Concurrency Seat Allocation & Deadlock Prevention

### 8.1 Seat Allocation Semantics
- `enrolled_count`: Confirmed seats from `approved` KRS records.
- `reserved_count`: Held seats from `submitted` KRS records awaiting review.
- Invariant: `enrolled_count + reserved_count <= capacity`.

### 8.2 Deadlock Prevention via Deterministic Lock Ordering
When a student submits a KRS containing $N$ class selections ($C_1, C_2, \dots, C_N$):
If Student 1 submits $[C_B, C_A]$ while Student 2 submits $[C_A, C_B]$ simultaneously, locking in arbitrary order triggers a database **deadlock cycle**:
$$\text{Tx 1 holds Lock}(B), \text{awaits Lock}(A) \quad \longleftrightarrow \quad \text{Tx 2 holds Lock}(A), \text{awaits Lock}(B)$$

**Deterministic Protocol (`SeatReservationService`)**:
1. Extract all target `course_class_id` UUIDs from the draft items.
2. Sort the array of UUID strings in ascending lexicographical order:
   ```php
   $sortedClassIds = collect($krs->krsItems)->pluck('course_class_id')->sort()->values()->all();
   ```
3. Acquire pessimistic locks in that strict sorted sequence:
   ```php
   $lockedClasses = CourseClass::whereIn('id', $sortedClassIds)
       ->orderBy('id', 'asc')
       ->lockForUpdate()
       ->get();
   ```
4. Verify every locked class satisfies:
   $$\text{enrolled\_count} + \text{reserved\_count} < \text{capacity}$$
5. If any class is full, throw `ClassCapacityFullException` (rolls back entire transaction, reserving 0 seats).
6. Increment `reserved_count = reserved_count + 1` across all $N$ locked rows.
7. Commit transaction.

Because all concurrent transactions acquire row locks in the identical global order, **deadlock cycles are mathematically impossible**.

---

## 9. State Transition Ownership & Transaction Boundaries

The system recognizes 4 persisted states: `draft`, `submitted`, `approved`, `rejected`. Cancellation reopens the record directly (`submitted` $\to$ `draft`).

```text
               ┌──────────────┐
               │    draft     │◄────────────────────────────────┐
               └──────┬───────┘                                 │
                      │ (KrsWorkflowService::submit)            │
                      │ [Lock krs + Lock sorted classes]        │
                      │ [reserved_count + 1]                    │
                      ▼                                         │
               ┌──────────────┐                                 │
               │  submitted   │                                 │
               └──┬────────┬──┘                                 │
                  │        │                                    │
(approve)         │        │ (cancel: before review)            │ (reject: with reason)
[Lock krs +       │        │ [Lock krs + Lock sorted classes]   │ [Lock krs + Lock sorted classes]
 Lock classes]    │        │ [reserved_count - 1]               │ [reserved_count - 1]
[reserved - 1,    │        │ [status -> draft]                  │ [status -> rejected]
 enrolled + 1]    │        ▼                                    │
                  │ ┌──────────────┐                            │
                  │ │    draft     │                            │
                  │ └──────────────┘                            │
                  ▼                                             ▼
           ┌──────────────┐                             ┌──────────────┐
           │   approved   │                             │   rejected   │
           └──────────────┘                             └───────┬──────┘
                                                                │ (resume editing)
                                                                ▼
                                                         ┌──────────────┐
                                                         │    draft     │
                                                         └──────────────┘
```

### 9.1 Transaction Boundaries Matrix

| Operation | Pre-Transaction (Outside) | Inside DB Transaction (Atomic) | Post-Commit (Outside) | Never Outside Transaction |
|---|---|---|---|---|
| **Submit KRS** | Validate request shape, verify authenticated student identity | 1. Lock `krs` row `FOR UPDATE`<br>2. Re-evaluate full validation pipeline<br>3. Lock sorted `course_classes` `FOR UPDATE`<br>4. Increment `reserved_count`<br>5. Set `status = 'submitted'`, `submitted_at = now()`<br>6. Dispatch `krs.submitted` audit record | Dispatch asynchronous notifications (if enabled) | Never mutate `reserved_count` or change status to `submitted` outside transaction |
| **Cancel KRS** | Validate policy preconditions (`KrsCancellationPolicy`) | 1. Lock `krs` row `FOR UPDATE`<br>2. Assert `status === 'submitted'`<br>3. Lock sorted `course_classes` `FOR UPDATE`<br>4. Decrement `reserved_count`<br>5. Set `status = 'draft'`, `submitted_at = null`<br>6. Dispatch `krs.cancelled` audit record | Clear cached UI queries, return fresh draft | Never release seat reservations outside transaction |
| **Approve KRS** | Authorize reviewer via `AdvisorResolutionInterface` | 1. Lock `krs` row `FOR UPDATE`<br>2. Assert `status === 'submitted'`<br>3. Lock sorted `course_classes` `FOR UPDATE`<br>4. Decrement `reserved_count`, increment `enrolled_count`<br>5. Set `status = 'approved'`, `approved_at = now()`, `approved_by = actor.id`<br>6. Dispatch `krs.approved` audit record | Invalidate student schedule cache, dispatch event | Never confirm enrollment (`enrolled_count + 1`) outside transaction |
| **Reject KRS** | Validate non-empty `reason` string (min 10 chars) | 1. Lock `krs` row `FOR UPDATE`<br>2. Assert `status === 'submitted'`<br>3. Lock sorted `course_classes` `FOR UPDATE`<br>4. Decrement `reserved_count`<br>5. Set `status = 'rejected'`, `rejection_reason = reason`<br>6. Dispatch `krs.rejected` audit record | Notify student of rejection feedback | Never release reservations outside transaction |
| **Reopen KRS** | Validate authenticated student ownership | 1. Lock `krs` row `FOR UPDATE`<br>2. Assert `status === 'rejected'`<br>3. Set `status = 'draft'` (preserves `rejection_reason` for student context)<br>4. Dispatch `krs.reopened` audit record | Refresh student draft state | Never mutate seat counters (reservations were already released upon rejection) |

> **Note on Rejected Status**: Direct item mutations (`addItem`, `removeItem`) while in `rejected` status are strictly blocked and return `409 KRS_STATUS_CONFLICT`. The student must explicitly call `POST /api/v1/krs/reopen` (`rejected -> draft`) before adding or removing classes for revision.

### 9.2 Reviewer Authorization Specification
Review and approval/rejection authority for KRS submissions is strictly governed server-side:
- **`super_admin`**: Full review authority (approve/reject).
- **`academic_admin`**: Full review authority (approve/reject).
- **`lecturer`**: MUST NOT automatically approve/reject KRS merely because they teach one of the student's classes, belong to the student's program, or are in the same department. Under the current Phase 5 baseline without a formal DPA table, generic lecturers are denied by default via `AdvisorResolutionInterface` and receive `403 Forbidden` (`UNAUTHORIZED_ADVISOR`).
- **`student`**: Strictly forbidden from approving/rejecting any study plan (`403 Forbidden` / `UNAUTHORIZED_ADVISOR`).
- **`finance_admin` / other roles**: No KRS mutation or review authority (`403 Forbidden` / `UNAUTHORIZED_ADVISOR`).

---

## 10. Service Dependency Graph

```text
KrsValidationService
 ├── PrerequisiteService
 │    └── StudentAcademicHistoryInterface (Contract)
 ├── CreditLimitService
 │    └── CreditLimitServiceInterface (Contract)
 └── ScheduleConflictService

KrsWorkflowService
 ├── KrsValidationService
 ├── SeatReservationService
 ├── AdvisorResolutionInterface (Contract)
 ├── KrsCancellationPolicy
 └── AuditService
```

---

## 11. Error Codes & User Messages Directory

| Error Code | HTTP Status | Indonesian Error Message | Contextual Details Attached |
|---|---|---|---|
| `STUDENT_NOT_FOUND` | 404 Not Found | *"Profil mahasiswa tidak ditemukan untuk akun ini."* | `{ "user_id": "uuid" }` |
| `STUDENT_STATUS_INACTIVE` | 422 Unprocessable | *"Status akademik Anda ([status]) tidak mengizinkan pengisian KRS."* | `{ "academic_status": "leave" }` |
| `PERIOD_NOT_ACTIVE` | 422 Unprocessable | *"Periode akademik tidak aktif untuk pengisian KRS."* | `{ "period_id": "uuid", "period_status": "closed" }` |
| `CLASS_NOT_AVAILABLE` | 404 Not Found | *"Kelas perkuliahan tidak tersedia atau mata kuliah tidak aktif."* | `{ "course_class_id": "uuid" }` |
| `CLASS_STATUS_CLOSED` | 422 Unprocessable | *"Kelas perkuliahan [kode_kelas] sedang ditutup."* | `{ "class_code": "IF-A", "status": "closed" }` |
| `CLASS_CAPACITY_FULL` | 422 Unprocessable | *"Kapasitas kelas [kode_kelas] sudah penuh ([claimed]/[capacity] kursi terisi/dipesan)."* | `{ "capacity": 35, "claimed": 35, "remaining": 0 }` |
| `DUPLICATE_COURSE_SELECTED` | 422 Unprocessable | *"Mata kuliah [nama_mk] sudah terdaftar pada KRS Anda di kelas [kode_kelas_lama]."* | `{ "course_id": "uuid", "existing_class_code": "IF-A" }` |
| `PREREQUISITE_NOT_MET` | 422 Unprocessable | *"Mata kuliah ini mensyaratkan kelulusan [nama_prasyarat] (Nilai minimum [min_grade])."* | `{ "prerequisite_code": "CS101", "minimum_grade": "C" }` |
| `CREDIT_LIMIT_EXCEEDED` | 422 Unprocessable | *"Rencana studi melebihi batas SKS maksimum ([total_sks]/[max_sks] SKS)."* | `{ "total_sks": 26, "max_sks": 24 }` |
| `SCHEDULE_TIMETABLE_CONFLICT` | 422 Unprocessable | *"Jadwal bentrok dengan [nama_mk_bentrok] pada hari [hari], pukul [jam_mulai] - [jam_selesai]."* | `{ "conflicting_course": "IF201", "day": "Senin", "time": "08:00 - 09:40" }` |
| `KRS_STATUS_CONFLICT` | 409 Conflict | *"Status KRS telah berubah. Silakan muat ulang halaman."* | `{ "current_status": "approved", "attempted_action": "cancel" }` |
| `UNAUTHORIZED_ADVISOR` | 403 Forbidden | *"Dosen tidak terdaftar sebagai Dosen Pembimbing Akademik (DPA) untuk mahasiswa ini."* | `{ "lecturer_id": "uuid", "student_id": "uuid" }` |

---

## 12. Test Strategy for Phase 5B

When Phase 5B implementation commences, the test architecture will feature comprehensive unit and feature suites:

1. **`KrsValidationServiceTest`**:
   - Unit tests for every individual gate in isolation.
   - Cascading order verification: ensure Gate 1 fails before Gate 2, Gate 6 fails before Gate 7, etc.
   - Comprehensive multi-item submission re-validation.
2. **`PrerequisiteServiceTest`**:
   - Course with 0 prerequisites passes unconditionally.
   - Course with 1 prerequisite evaluated against `FakeAcademicHistoryService`.
   - Course with multiple prerequisites (passes only when ALL are satisfied).
   - Grade threshold testing (e.g. prerequisite requires `'C'`: student with `'B'` passes, student with `'D'` fails).
3. **`CreditLimitServiceTest`**:
   - SKS within limit passes.
   - SKS exceeding limit fails.
   - Boundary tests (exactly at limit passes).
4. **`ScheduleConflictServiceTest`**:
   - Different day $\implies$ no conflict.
   - Same day, disjoint times $\implies$ no conflict.
   - Same day, candidate starts during existing class $\implies$ conflict.
   - Same day, candidate ends during existing class $\implies$ conflict.
   - Same day, candidate completely envelops existing class $\implies$ conflict.
   - Adjacent back-to-back classes (Class A ends 10:00, Class B starts 10:00) $\implies$ **no conflict** ($\max(10:00, 10:00) < \min(10:00, 12:00)$ is false).
5. **`SeatReservationConcurrencyTest`**:
   - Deterministic ID sorting verification.
   - Simultaneous locking simulation ensuring zero deadlock cycles.

---

## 13. Campus Rules Classification

To safeguard system integrity, campus rules are explicitly categorized into confirmed standards, working assumptions, and unresolved institutional policies:

### 13.1 Confirmed Rules (Hard Requirements)
1. Active period enclosure: only active period allows KRS drafting and submission.
2. Single KRS per student per academic period (`UNIQUE(student_id, academic_period_id)`).
3. Duplicate course subject rejection across sections within the same term.
4. Seat invariant: `enrolled_count + reserved_count <= capacity`.
5. Four persisted states only: `draft`, `submitted`, `approved`, `rejected`. Cancellation reopens to `draft`.
6. Mandatory rejection reason upon review decline.

### 13.2 Working Assumptions
1. SKS limit defaults to `programs.max_credits_per_term` (24 SKS) pending GPA module.
2. Production prerequisite checks report history unavailable until Phase 6 (foundational courses with 0 prerequisites remain open).
3. Institutional approvals default to `academic_admin` and `super_admin` pending formal advisor schema.

### 13.3 Unresolved Campus Rules (Pluggable / Not Hardcoded)
1. **GPA-to-SKS Tier Matrix**: Exact credit caps per prior-term GPA bands (IPS).
2. **Minimum Prerequisite Grade**: Whether a `D` grade is acceptable for specific prerequisite subjects.
3. **Course Retake Policy**: Grade replacement policy for repeating previously passed courses.
4. **Academic Advisor (DPA) Assignment**: Schema and workflow for student-advisor pairings vs. centralized administration review.
5. **Add / Drop Period (*Masa Batal Tambah*)**: Rules governing post-approval adjustments within the first two weeks of semester.
6. **Cancellation Window**: Whether student cancellation is permitted throughout the active period or bounded by hours.
7. **Class Minimum Quota**: Automatic dissolution of sections with $< 10$ students prior to semester start.
