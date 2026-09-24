# KRS (Kartu Rencana Studi) Domain Design

> **Document Status:** Complete Architecture & Domain Specification (Phase 5 Refined Design)  
> **Target Scope:** Academic Course Planning, Enrollment Validation Engine, Seat Reservation Strategy, Concurrent State Transitions, Advisor Authorization, Approval Workflow, and Schedule Transition.  
> **Rule Compliance:** Strictly conforms to `DATABASE-DESIGN.md`, `DOMAIN-RULES.md`, `PRD.md`, `API-SPEC.md`, and `RULES.md`.

---

## 1. KRS Lifecycle & Architectural Overview

The Kartu Rencana Studi (KRS) is the authoritative academic contract between an enrolled student and the university for a specific academic period. Through the KRS, a student plans their semester study load by selecting specific classes (`course_classes`), which undergo rigorous multi-stage validation before being submitted, reserving seats, and subsequently being reviewed and approved by academic administrators or designated academic advisors (*Dosen Pembimbing Akademik*).

```text
[Academic Period Opens]
           │
           ▼
    ┌──────────────┐
    │    DRAFT     │◄────────────────────────────────┐
    └──────┬───────┘                                 │
           │ (Student adds/removes items)            │
           │ (Student submits)                       │ (Admin/Advisor rejects
           │ [Atomic: reserved_count + 1]            │  with reason, or
           ▼                                         │  Student cancels before review)
    ┌──────────────┐                                 │ [Atomic: reserved_count - 1]
    │  SUBMITTED   │─────────────────────────────────┤
    └──────┬───────┘                                 │
           │ (Admin / Assigned Advisor reviews)      │
           │                                         │
           ├─────────────────────────────────────────┘
           │ (Approved)
           │ [Atomic: reserved_count - 1, enrolled_count + 1]
           ▼
    ┌──────────────┐
    │   APPROVED   │ ──► [Becomes Student's Official Schedule & Roster]
    └──────────────┘
```

---

## 2. KRS State Machine & Persisted States

### 2.1 Persisted State Definitions
The database schema strictly recognizes four (4) authoritative persisted states:
- **`draft`**: The initial working state. The student can view available courses, select class items, remove class items, and review validation status. No seats are held or reserved during draft; checks are purely advisory.
- **`submitted`**: The student has locked their study plan and submitted it for institutional approval. All items are re-validated atomically. Submission places an explicit seat reservation (`reserved_count + 1`) on each selected class. The KRS is read-only for the student, but cancellation is permitted before review commences.
- **`approved`**: The KRS has been formally ratified by an authorized academic authority (`academic_admin` or verified academic advisor). The seat reservation converts to confirmed enrollment (`reserved_count - 1`, `enrolled_count + 1`). The KRS becomes permanently immutable. Approved classes officially populate the student's personal schedule and examination rosters.
- **`rejected`**: The KRS was reviewed and declined with an explicit `rejection_reason`. All held reservations are immediately released (`reserved_count - 1`). The student is notified, can inspect the feedback, modify class selections in draft mode, and resubmit.

*(Note: There is no persisted `cancelled` status in the database schema. Cancellation is modeled as reopening the draft: `submitted` $\to$ `draft`, accompanied by an explicit `krs.cancelled` audit event.)*

### 2.2 State Transition Matrix

| Current State | Target State | Trigger / Action | Authorized Actor | Pre-Conditions | Post-Conditions |
|---|---|---|---|---|---|
| *None* | `draft` | Initialize KRS for active period | Student | Active student, active academic period | KRS record created with 0 items |
| `draft` | `draft` | Add / Remove `krs_items` | Student | Period is active, validation passes | Items updated, total credits recalculated |
| `draft` | `submitted` | Submit KRS | Student | Period is active, items >= 1, full validation passes | `reserved_count` incremented per class, `submitted_at = now()`, locked |
| `submitted` | `draft` | Cancel Submission | Student | Period is active, `status = submitted`, not yet reviewed | `reserved_count` decremented per class, `submitted_at = null`, reverts to `draft` |
| `submitted` | `approved` | Approve KRS | Academic Admin / Assigned Advisor | Target period active or in approval window | `reserved_count` decremented, `enrolled_count` incremented, `approved_at = now()`, immutable |
| `submitted` | `rejected` | Reject KRS | Academic Admin / Assigned Advisor | Mandatory rejection reason provided | `reserved_count` decremented per class, `rejection_reason` populated, draft unlocked |
| `rejected` | `draft` | Modify / Resume Draft | Student | Period is active | `rejection_reason` retained for reference, editing unlocked |

### 2.3 Concurrent State Transitions & Row-Level Locking
To prevent race conditions between student actions (cancellation, re-submission) and administrative actions (approval, rejection), all state mutations MUST be guarded by pessimistic database write locks:

```text
[Begin Database Transaction]
           │
           ▼
SELECT * FROM krs WHERE id = :id FOR UPDATE;
           │
           ▼
1. Verify Current Status Matches Expected Source State
   (e.g., assert status === 'submitted')
   If mismatch ──► [Abort Transaction & Throw 409 Conflict]
           │ [Match]
           ▼
2. Verify Transition Authorization (Student vs. Admin/Advisor)
           │
           ▼
3. Lock & Update Target Course Classes Counters (Atomic Counter Changes)
   - submitted: reserved_count = reserved_count + 1 (Check: enrolled_count + reserved_count <= capacity)
   - approved:  reserved_count = reserved_count - 1, enrolled_count = enrolled_count + 1
   - rejected:  reserved_count = reserved_count - 1
   - cancelled: reserved_count = reserved_count - 1
           │
           ▼
4. Mutate KRS State & Timestamps
   - status, submitted_at, approved_at, approved_by, rejection_reason
           │
           ▼
5. Write Audit Log Entry (krs.submitted, krs.approved, krs.rejected, krs.cancelled)
           │
           ▼
[Commit Database Transaction]
```

#### Race Condition Isolation Examples:
1. **Approval vs. Cancellation Race**:
   - Student triggers `POST /api/v1/krs/cancel` (`submitted` $\to$ `draft`).
   - Admin simultaneously triggers `POST /api/v1/admin/krs/{id}/approve` (`submitted` $\to$ `approved`).
   - Whichever request acquires the `SELECT ... FOR UPDATE` lock first executes cleanly.
   - The second transaction acquires the lock only after the first commits. It inspects `status`, detects that the status is no longer `submitted`, and aborts with HTTP 409 Conflict (`"Status KRS telah berubah."`), ensuring two conflicting transitions never both succeed.
2. **Simultaneous Submission for Last Available Seat**:
   - Student A and Student B submit simultaneously when remaining seat is 1.
   - Each submission acquires `SELECT ... FOR UPDATE` on the affected `course_classes` rows.
   - Student A commits first, incrementing `reserved_count` ($35/35$ claimed).
   - Student B acquires the lock, detects $(enrolled\_count + reserved\_count) \ge capacity$, aborts with HTTP 422 (`"Kapasitas kelas penuh"`), leaving zero dirty reservations.

---

## 3. KRS Ownership & Authorization

### 3.1 Strict Student Data Ownership
- A student owns their KRS record. The backend resolves student identity strictly through session authentication (`$request->user()->student`).
- Under no circumstances can a student view, modify, add items to, submit, or cancel another student's KRS by altering query parameters or route payloads.
- Any attempt by Student A to mutate or read Student B's KRS results in a `403 Forbidden` or `404 Not Found`.

### 3.2 Global Authorization Matrix

| Action | Student (Owner) | Lecturer (General) | Lecturer (Assigned Advisor) | Academic Admin | Finance | Super Admin |
|---|---|---|---|---|---|---|
| **View Current KRS** | ✅ (Own only) | ❌ | ✅ (Assigned advisees) | ✅ (All) | ❌ | ✅ (All) |
| **View KRS History** | ✅ (Own only) | ❌ | ✅ (Assigned advisees) | ✅ (All) | ❌ | ✅ (All) |
| **Add / Remove Item (Draft)** | ✅ (Own only) | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Submit KRS** | ✅ (Own only) | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Cancel Submission** | ✅ (Own only) | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Approve KRS** | ❌ | ❌ | ⚠️ (If confirmed by campus) | ✅ | ❌ | ✅ |
| **Reject KRS** | ❌ | ❌ | ⚠️ (If confirmed by campus) | ✅ | ❌ | ✅ |
| **Administrative Override** | ❌ | ❌ | ❌ | ✅ (With audit) | ❌ | ✅ (With audit) |

### 3.3 Advisor Authorization Model
The system distinguishes between a generic `lecturer` user and an authorized **Academic Advisor** (*Dosen Pembimbing Akademik* / DPA):
1. **No Universal Lecturer Approval**: The `lecturer` role DOES NOT grant university-wide or department-wide KRS approval permissions. A lecturer must not be permitted to view or approve arbitrary student study plans.
2. **Pluggable Advisor Resolution Interface**:
   ```php
   namespace App\Contracts\Academic;

   interface AdvisorResolutionInterface
   {
       /**
        * Determine if the given lecturer user is the assigned academic advisor for the student.
        */
       public function isAdvisorForStudent(string $lecturerUserId, string $studentId): bool;
   }
   ```
3. **Phase 5 Baseline Policy**:
   - Institutional approval authority is firmly assigned to `academic_admin` and `super_admin`.
   - In Phase 5, before an official advisor assignment model/table is instituted by campus policy, `AdvisorResolutionInterface` safely returns `false` for generic lecturers. Lecturers attempting to approve or reject a KRS receive `403 Forbidden` (`"Dosen tidak terdaftar sebagai Dosen Pembimbing Akademik (DPA) untuk mahasiswa ini"`).
   - This prevents unauthorized approvals while keeping the architecture pluggable for when advisor assignments are introduced.

---

## 4. Academic Period & Temporal Boundaries

1. **Active Period Enclosure**:
   - A student may only create, modify, or submit a KRS for the currently **`active`** academic period (`academic_periods.status = 'active'`).
   - Upcoming (`upcoming`) periods may be viewed in a read-only catalog capacity, but cannot be drafted unless explicit early-planning windows are established by campus policy.
   - Closed (`closed`) academic periods are strictly locked and immutable.
2. **Cardinality (One KRS Per Period)**:
   - A student can have **at most one** KRS record per academic period.
   - Database constraint: `UNIQUE (student_id, academic_period_id)`.

---

## 5. Course Selection Validation Engine

When a student requests to add a course class (`course_class_id`) to their KRS draft, the validation engine evaluates constraints in a deterministic, cascading sequence:

```text
[Request: Add CourseClass]
           │
           ▼
1. Authenticated Student Profile Exists? ──────────► [No] 404/403
           │ [Yes]
           ▼
2. Student Status Active? ────────────────────────► [No] 422: "Akun mahasiswa tidak aktif."
           │ [Yes]
           ▼
3. Academic Period Currently Active? ─────────────► [No] 422: "Periode akademik tidak aktif untuk pengisian KRS."
           │ [Yes]
           ▼
4. Target CourseClass Exists & Open? ─────────────► [No] 422: "Kelas perkuliahan tidak tersedia atau telah ditutup."
           │ [Yes]
           ▼
5. Class Capacity Available? ─────────────────────► [No] 422: "Kapasitas kelas penuh (0 kursi tersisa)."
           │ [Yes]
           ▼
6. Duplicate Course Check? ───────────────────────► [Yes] 422: "Mata kuliah sudah ada di KRS Anda."
           │ [No]
           ▼
7. Prerequisites Fulfilled? ──────────────────────► [No] 422: "Prasyarat mata kuliah belum terpenuhi: [Nama Prasyarat]."
           │ [Yes]
           ▼
8. Credit / SKS Limit Exceeded? ──────────────────► [Yes] 422: "Batas SKS terlampaui. Maksimal: [X] SKS, Total diajukan: [Y] SKS."
           │ [No]
           ▼
9. Schedule Timetable Conflict? ──────────────────► [Yes] 422: "Jadwal bentrok dengan mata kuliah [Nama MK] pada [Hari, Jam]."
           │ [No]
           ▼
[All Validations Pass -> Insert Item into Draft within Database Transaction]
```

### 5.1 Validation Error Messages (Standardized Bahasa Indonesia)
- **Status Check**: `"Status akademik Anda ([status]) tidak mengizinkan pengisian KRS."`
- **Class Availability**: `"Kelas perkuliahan [kode_kelas] untuk mata kuliah [nama_mk] sedang ditutup."`
- **Capacity**: `"Kapasitas kelas [kode_kelas] sudah penuh ([claimed]/[capacity] kursi terisi/dipesan)."`
- **Duplicate Course**: `"Mata kuliah [nama_mk] sudah terdaftar pada KRS Anda di kelas [kode_kelas_lama]."`
- **Prerequisites**: `"Mata kuliah ini mensyaratkan kelulusan [nama_prasyarat] (Nilai minimum [min_grade])."`
- **Credit Limit**: `"Rencana studi melebihi batas SKS maksimum ([total_sks]/[max_sks] SKS)."`
- **Schedule Conflict**: `"Jadwal bentrok dengan [nama_mk_bentrok] pada hari [hari], pukul [jam_mulai] - [jam_selesai]."`

---

## 6. Duplicate Course Prevention (Course vs. Course Class)

An essential domain distinction exists between a **Course** (academic subject, e.g., *IF101 Algoritma dan Pemrograman*) and a **Course Class** (a specific offering with lecturer, time, and room, e.g., *IF101 Kelas A* vs *IF101 Kelas B*):

1. **Class-level uniqueness**: A student cannot add the exact same class twice:
   - Database constraint: `UNIQUE (krs_id, course_class_id)` on `krs_items`.
2. **Subject-level uniqueness**: A student cannot enroll in two different classes of the same course in the same term (e.g., enrolling in both *IF101 Kelas A* and *IF101 Kelas B*):
   - Engine check: Queries whether any existing item in the student's current KRS references a `course_class` whose `course_id` matches the incoming class's `course_id`.
   - Result: Rejection if another section of the same subject is already present in the draft.

---

## 7. Prerequisite Verification & Grade Dependency Model

### 7.1 Existing Master Data Prerequisite Structure
- Model: `CoursePrerequisite`
- Attributes: `course_id`, `prerequisite_course_id`, `minimum_grade` (e.g., `'C'`).

### 7.2 Grade Dependency Model & Phase 6 Boundary
Because Phase 6 (Grades & KHS) has not yet been built, the student's historical academic grades do not exist in the database.
To prevent inventing synthetic production data or corrupting the academic domain:
1. **Contract Interface**:
   ```php
   namespace App\Contracts\Academic;

   interface StudentAcademicHistoryInterface
   {
       /**
        * Determine if the student has passed the specified course with at least the minimum grade.
        */
       public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool;

       /**
        * Get all course IDs completed by the student with their corresponding letter grades.
        *
        * @return array<string, string> Map of course_id => letter_grade
        */
       public function getCompletedCourses(string $studentId): array;
   }
   ```
2. **Production Behavior in Phase 5**:
   - Production binds `ProductionAcademicHistoryService`. Because actual grade records are unavailable prior to Phase 6, this service returns an empty history (`[]`).
   - **Behavioral Rule**: In production, if a course has prerequisites configured in `course_prerequisites` and the student has no confirmed passing grade, the prerequisite validation strictly fails with:
     > `"Prasyarat mata kuliah belum terpenuhi: [Nama Prasyarat]. Riwayat nilai akademik resmi belum tersedia."`
   - Foundational courses (courses with 0 prerequisites in `course_prerequisites`) remain fully selectable and valid for all students.
3. **Testing Implementation**:
   - In automated tests, a `MockAcademicHistoryService` or `FakeAcademicHistoryService` is bound into the service container to test passing, failing, and grade threshold logic (`A`, `B`, `C`, `D`) without polluting production code or database schemas.

---

## 8. SKS Credit Limit Architecture

1. **Current SKS Tracking**:
   - Total SKS in draft: $\sum (\text{credits\_snapshot of existing items})$
   - Requested SKS: $\text{Total SKS} + \text{New Course SKS}$
2. **Dynamic Maximum SKS Determination**:
   - In Phase 4/5 baseline: Derived from `programs.max_credits_per_term` (development default: 24 SKS).
   - **Future Extension Hook**: The credit limit service defines a contract:
     $$\text{Max SKS} = f(\text{Student}, \text{Previous GPA}, \text{Program})$$
     - GPA $\ge 3.00 \implies 24\text{ SKS}$
     - $2.50 \le \text{GPA} < 3.00 \implies 21\text{ SKS}$
     - $2.00 \le \text{GPA} < 2.50 \implies 18\text{ SKS}$
     - $\text{GPA} < 2.00 \implies 15\text{ SKS}$
   - By encapsulating SKS calculation in `CreditLimitService`, Phase 6 GPA results integrate directly without rewriting the validation pipeline.

---

## 9. Schedule Timetable Conflict Algorithm

A conflict occurs if and only if two classes require the student's presence during overlapping time intervals on the same day of the week.

### 9.1 Overlap Interval Theorem
Two time intervals $[S_1, E_1)$ and $[S_2, E_2)$ on day $D$ overlap if and only if:
$$\max(S_1, S_2) < \min(E_1, E_2)$$
Equivalently:
$$S_1 < E_2 \quad \text{AND} \quad S_2 < E_1$$

### 9.2 Algorithm Implementation
```php
foreach ($existingItems as $item) {
    foreach ($item->courseClass->schedules as $existingSchedule) {
        foreach ($candidateClass->schedules as $candidateSchedule) {
            if ($existingSchedule->day_of_week === $candidateSchedule->day_of_week) {
                $overlap = max($existingSchedule->starts_at, $candidateSchedule->starts_at)
                         < min($existingSchedule->ends_at, $candidateSchedule->ends_at);
                if ($overlap) {
                    throw new ScheduleConflictException(
                        $item->courseClass->course->name,
                        $existingSchedule->day_name,
                        $existingSchedule->starts_at,
                        $existingSchedule->ends_at
                    );
                }
            }
        }
    }
}
```

---

## 10. Class Capacity & Seat Reservation Model

### 10.1 Strategy Decision: Explicit Reservation Counter
To eliminate ambiguous counter semantics and prevent over-enrollment races, `course_classes` maintains two dedicated counters:
- **`enrolled_count`**: Officially confirmed seats from **approved** KRS records.
- **`reserved_count`**: Temporarily claimed seats from **submitted** KRS records awaiting review.
- **Total Claimed Seats**: `enrolled_count + reserved_count`
- **Available Remaining Seats**: `capacity - (enrolled_count + reserved_count)`

```text
               ┌──────────────┐
               │    Draft     │ (No seat reserved; advisory check only)
               └──────┬───────┘
                      │
                      │ [Submit KRS Transaction]
                      │ Increments: reserved_count = reserved_count + 1
                      ▼
               ┌──────────────┐
     ┌─────────┤  Submitted   ├─────────┐
     │         └──────┬───────┘         │
     │ [Approve]      │ [Reject]        │ [Cancel]
     │                │                 │
     ▼                ▼                 ▼
reserved_count - 1  reserved_count - 1  reserved_count - 1
enrolled_count + 1  (Draft unlocked)    (Draft restored)
     ▼                ▼                 ▼
┌──────────────┐ ┌──────────────┐ ┌──────────────┐
│   Approved   │ │   Rejected   │ │    Draft     │
└──────────────┘ └──────────────┘ └──────────────┘
```

### 10.2 Seat Lifecycle Rules
1. **Draft Phase**: Adding an item to a draft performs an advisory capacity check (`enrolled_count + reserved_count < capacity`). It **does not** increment any counter, preventing inactive students from hoarding seats in perpetual drafts.
2. **KRS Submission (Seat Reservation)**:
   - When the student submits the KRS, each chosen `course_classes` row is locked under `SELECT ... FOR UPDATE`.
   - Evaluates: `(enrolled_count + reserved_count) < capacity`.
   - Atomically increments `reserved_count = reserved_count + 1`.
3. **Approval (Seat Confirmation)**:
   - Reviewer approves the KRS.
   - Atomically decrements `reserved_count = reserved_count - 1` and increments `enrolled_count = enrolled_count + 1`.
4. **Rejection or Cancellation (Seat Release)**:
   - Reviewer rejects or student cancels.
   - Atomically decrements `reserved_count = reserved_count - 1`. The seat immediately becomes available to other students.
5. **Atomic Transaction Scope**: All counter changes for every affected class row are executed within the **exact same database transaction** as the KRS status transition.

---

## 11. KRS Cancellation Policy

### 11.1 Allowed Cancellation Scope
A student may cancel their submitted KRS only under strict conditions:
1. **Status Precondition**: Current KRS status must be strictly **`submitted`**. A student cannot cancel a `draft` (items can simply be removed), nor an `approved` KRS (official enrollment), nor a `rejected` KRS.
2. **Review State**: Cancellation is permitted only **before** an academic authority has initiated or finalized a formal review.
3. **Temporal Window**: Cancellation must occur while the active period's KRS submission window remains open.

### 11.2 State & Inventory Effects
Upon successful cancellation (`POST /api/v1/krs/cancel`):
1. Status transitions from `submitted` to **`draft`** (persisted status is `draft`).
2. `submitted_at` is cleared to `NULL`.
3. All seat reservations (`reserved_count`) across all selected course classes are immediately released (`reserved_count = reserved_count - 1`) in the same database transaction.
4. An audit log `krs.cancelled` is recorded.
5. The student is immediately free to modify class selections in their draft and submit again.

### 11.3 Pluggable Policy Hook
The cancellation permission is encapsulated in `KrsCancellationPolicy`:
```php
public function canCancel(User $user, Krs $krs): bool
{
    return $user->student?->id === $krs->student_id
        && $krs->status === KrsStatus::SUBMITTED
        && $krs->academicPeriod->isActive()
        && config('academic.krs.allow_student_cancellation', true);
}
```

---

## 12. Available Course Conflict Model & API Projection

When a student queries available courses via `GET /api/v1/krs/available-courses`, the system evaluates every offered `CourseClass` against the authenticated student's **active draft KRS**:

### 12.1 Live Projection Attributes per Class
For each `CourseClass` returned in the catalog, the response computes and attaches student-specific contextual metadata:
1. **`is_already_selected`** (`bool`): `true` if this exact `course_class_id` is already in the student's draft.
2. **`is_duplicate_course`** (`bool`): `true` if another class of the same academic subject (`course_id`) is already in the student's draft.
3. **`has_schedule_conflict`** (`bool`): `true` if any schedule of this class overlaps in timetable with any class currently in the student's draft.
4. **`conflict_details`** (`object|null`):
   ```json
   {
     "conflicting_course_code": "IF201",
     "conflicting_course_name": "Struktur Data",
     "day_name": "Senin",
     "starts_at": "08:00",
     "ends_at": "09:40"
   }
   ```
5. **`has_capacity`** (`bool`): `(enrolled_count + reserved_count) < capacity`.
6. **`remaining_seats`** (`int`): `max(0, capacity - (enrolled_count + reserved_count))`.

### 12.2 Strict Isolation
This evaluation is executed **exclusively** against the authenticated student's draft `krs_items`. Classes selected or drafted by unrelated students have zero bearing on timetable conflicts.

---

## 13. Approval & Rejection Workflow

### 13.1 Approval Flow
1. Authorized reviewer (`academic_admin` or assigned advisor verified via `AdvisorResolutionInterface`) inspects the submitted KRS.
2. Reviewer triggers `POST /api/v1/admin/krs/{id}/approve`.
3. System verifies current status is `submitted` under `SELECT ... FOR UPDATE`.
4. Inside an atomic transaction:
   - For each class item: `reserved_count = reserved_count - 1`, `enrolled_count = enrolled_count + 1`.
   - Update `krs` record: `status = 'approved'`, `approved_at = now()`, `approved_by = auth()->id()`.
5. Dispatches audit event `krs.approved`.
6. **Immutability Effect**: Once approved, items cannot be deleted or added by the student.

### 13.2 Rejection Flow
1. Reviewer triggers `POST /api/v1/admin/krs/{id}/reject` with payload:
   ```json
   { "reason": "SKS terlalu banyak untuk semester ini. Kurangi 1 mata kuliah pilihan." }
   ```
2. System validates that `reason` is present, non-empty, and at least 10 characters.
3. Inside an atomic transaction with row lock:
   - For each class item: `reserved_count = reserved_count - 1`.
   - Update `krs` record: `status = 'rejected'`, `rejection_reason = $request->reason`.
4. Dispatches audit event `krs.rejected`.
5. The student receives the rejection reason and all reserved seats are freed. Direct item mutations (`addItem`, `removeItem`) while in `rejected` status return `409 KRS_STATUS_CONFLICT`. The student must explicitly call `POST /api/v1/krs/reopen` (`rejected -> draft`) before modifying selections and submitting again.

---

## 14. Transition: KRS → Student Official Schedule

In Phase 4, the schedule endpoint surfaced classes based on the study program baseline:
$$\text{Student} \to \text{Program} \to \text{CourseClasses} \to \text{Schedules}$$

In Phase 5, once a student's KRS is approved, the official schedule transitions to:
$$\text{Student} \to \text{Approved KRS} \to \text{KRS Items} \to \text{CourseClasses} \to \text{Schedules}$$

If a student has no approved KRS yet, the schedule view clearly indicates:
> *"Jadwal resmi belum tersedia. Silakan lengkapi dan tunggu persetujuan KRS untuk periode aktif."*

---

## 15. Database Schema Proposal

### 15.1 Table Modification: `course_classes`
Add `reserved_count` column to track submitted reservations:
```sql
ALTER TABLE course_classes ADD COLUMN reserved_count SMALLINT NOT NULL DEFAULT 0;

-- Update constraint to account for both enrolled and reserved seats:
ALTER TABLE course_classes DROP CONSTRAINT IF EXISTS chk_course_class_enrolled_within_capacity;
ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_capacity_limit 
    CHECK (enrolled_count + reserved_count <= capacity);
```

### 15.2 Table: `krs`
```sql
CREATE TABLE krs (
    id UUID PRIMARY KEY,
    student_id UUID NOT NULL REFERENCES students(id) ON DELETE RESTRICT,
    academic_period_id UUID NOT NULL REFERENCES academic_periods(id) ON DELETE RESTRICT,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    submitted_at TIMESTAMP NULL,
    approved_at TIMESTAMP NULL,
    approved_by UUID NULL REFERENCES users(id) ON DELETE SET NULL,
    rejection_reason TEXT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    
    CONSTRAINT uq_krs_student_period UNIQUE (student_id, academic_period_id),
    CONSTRAINT chk_krs_status CHECK (status IN ('draft', 'submitted', 'approved', 'rejected'))
);

CREATE INDEX idx_krs_student_period ON krs(student_id, academic_period_id);
CREATE INDEX idx_krs_status ON krs(status);
```

### 15.3 Table: `krs_items`
```sql
CREATE TABLE krs_items (
    id UUID PRIMARY KEY,
    krs_id UUID NOT NULL REFERENCES krs(id) ON DELETE CASCADE,
    course_class_id UUID NOT NULL REFERENCES course_classes(id) ON DELETE RESTRICT,
    credits_snapshot SMALLINT NOT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    
    CONSTRAINT uq_krs_items_krs_class UNIQUE (krs_id, course_class_id),
    CONSTRAINT chk_krs_item_credits CHECK (credits_snapshot >= 1 AND credits_snapshot <= 6)
);

CREATE INDEX idx_krs_items_krs_id ON krs_items(krs_id);
CREATE INDEX idx_krs_items_class_id ON krs_items(course_class_id);
```

---

## 16. API Contract Specification Proposal

### 16.1 Student Endpoints
- `GET /api/v1/krs/current`: Returns the student's KRS for the active period (including items, totals, validation issues, and state).
- `GET /api/v1/krs/available-courses`: Returns available classes for the active period with live capacity and conflict markers.
- `POST /api/v1/krs/items`: Adds a course class to the draft KRS.
  - Body: `{ "course_class_id": "uuid" }`
- `DELETE /api/v1/krs/items/{id}`: Removes an item from the draft KRS.
- `POST /api/v1/krs/submit`: Submits the draft KRS for approval.
- `POST /api/v1/krs/cancel`: Cancels a submitted KRS before review (reverts status to `draft`).
- `GET /api/v1/krs/history`: Lists previous term KRS records with approval metadata.

### 16.2 Administrator / Advisor Endpoints
- `GET /api/v1/admin/krs`: Paginated list of student KRS records, filterable by `status`, `program_id`, `academic_period_id`.
- `GET /api/v1/admin/krs/{id}`: Detailed view of a student's KRS submission with audit trail.
- `POST /api/v1/admin/krs/{id}/approve`: Approves the submitted KRS.
- `POST /api/v1/admin/krs/{id}/reject`: Rejects the submitted KRS.
  - Body: `{ "reason": "Alasan penolakan..." }`

---

## 17. Audit Logging Requirements

All state-altering actions dispatch audit entries to `audit_logs`:
- **`krs.created`**: When a draft KRS is initiated.
- **`krs.item_added`**: Class ID, course code, credits snapshot.
- **`krs.item_removed`**: Class ID, course code.
- **`krs.submitted`**: Total items, total credits, timestamp.
- **`krs.cancelled`**: Student cancelled submission, status reverted to `draft`, reserved seats released.
- **`krs.approved`**: Reviewer ID, approved timestamp, reserved converted to enrolled.
- **`krs.rejected`**: Reviewer ID, rejection reason string, reserved seats released.

---

## 18. Real-World Edge Cases & Handling Strategies

1. **Course becomes inactive after draft selection**:
   - Re-validation on submit flags the inactive course and halts submission: `"Mata kuliah [kode] tidak lagi aktif."`
2. **Class fills up while student is drafting**:
   - Capacity is advisory during draft. On submit, under `SELECT ... FOR UPDATE`, if `(enrolled_count + reserved_count) >= capacity`, submit fails with seat error.
3. **Academic period closes while draft is in progress**:
   - Submission endpoint checks period status. Closed period rejects submit: `"Periode pengisian KRS telah ditutup."`
4. **Prerequisite rule changes after draft creation**:
   - Prerequisite engine re-evaluates all items upon submission.
5. **Class schedule changes while student has draft**:
   - Conflict engine recalculates intervals for all draft items upon submission.
6. **Repeated submit requests (Idempotency)**:
   - If status is already `submitted`, subsequent submit returns existing submitted record safely or 409 Conflict.
7. **Simultaneous last-seat submission**:
   - Row-level `SELECT ... FOR UPDATE` ensures the first committer claims the seat via `reserved_count + 1`, second committer receives 422 Capacity Full.
8. **Simultaneous Approval and Cancellation**:
   - Protected by `SELECT ... FOR UPDATE` on `krs`. Whichever transaction commits first transitions the state; the second aborts with HTTP 409 Conflict.

---

## 19. Unresolved Campus Business Rules

The following business rules remain subject to institutional confirmation per `DOMAIN-RULES.md` and MUST NOT be hardcoded as permanent assumptions:

1. **GPA-to-SKS Matrix**: Specific credit tiers based on previous term GPA (Indeks Prestasi Semester).
2. **Minimum Prerequisite Grade**: Whether a grade of `D` constitutes prerequisite satisfaction or if `C` is strictly required.
3. **Course Retake Policy**: Can a student retake a course they already passed with a `B` to seek an `A`?
4. **Advisor Approval Chain & Assignment**: Is approval solely performed by the individual academic advisor (*Dosen Pembimbing Akademik*), or can general academic administrative staff approve on their behalf? Is there a formal advisor assignment table?
5. **Add / Drop Period (*Masa Batal Tambah*)**: Whether approved KRS can be modified during a designated 2-week add/drop window post-semester start.
6. **Cancellation Time Window**: Whether student submission cancellation is open throughout the submission period or capped by hours.
7. **Class Minimum Quota**: Does a class with fewer than 10 students get automatically cancelled prior to approval?
