# KRS Runtime Bug Fix Report — ScheduleConflictService TypeError

**Date:** 2026-09-20  
**Target Error:** `ScheduleConflictService::evaluate(): Argument #1 ($candidateClass) must be of type App\Models\CourseClass, Illuminate\Database\Eloquent\Collection given`  
**Status:** RESOLVED & VERIFIED  

---

## 1. Root Cause & Exact File/Line

- **File:** `services/api/app/Http/Controllers/Api/V1/KrsController.php`
- **Line:** Previously line 151 (within `availableCourses()` method)
- **Root Cause:**
  When evaluating course offerings in `GET /api/v1/krs/available-courses`, the controller attempted to check each offering for potential timetable conflicts against the student's existing draft selections.
  Line 151 called:
  ```php
  $conflictResult = $this->scheduleConflictService->evaluate($class->schedules, $draftSchedules);
  ```
  - **Argument #1 passed:** `$class->schedules`, which is an `Illuminate\Database\Eloquent\Collection` of `Schedule` models.
  - **Argument #2 passed:** `$draftSchedules`, which was an `Illuminate\Support\Collection` of concatenated `Schedule` models.

  However, `ScheduleConflictService::evaluate()` has the strict signature:
  ```php
  public function evaluate(CourseClass $candidateClass, iterable $existingItems): ValidationResult
  ```
  - It strictly requires `App\Models\CourseClass` as Argument #1 (`$candidateClass`).
  - It requires `iterable<KrsItem>` as Argument #2 (`$existingItems`), which it iterates over to access each `$item->courseClass->schedules`.

---

## 2. Why the Collection Was Passed

1. In `KrsController::availableCourses()`, lines 105-115 collected the student's draft schedules into a flat collection:
   ```php
   $draftSchedules = collect();
   if ($currentKrs) {
       foreach ($currentKrs->krsItems as $item) {
           if ($item->courseClass) {
               $selectedClassIds[] = $item->course_class_id;
               $selectedCourseIds[] = $item->courseClass->course_id;
               $draftSchedules = $draftSchedules->concat($item->courseClass->schedules ?? []);
           }
       }
   }
   ```
2. Then at line 151, the author incorrectly passed the schedules directly (`$class->schedules` and `$draftSchedules`) instead of passing the offering model (`$class`) and the student's draft item records (`$currentKrs->krsItems`).
3. This bug remained latent when a student had **no draft items** because line 150 guarded the block with:
   `if (!$isAlreadySelected && $draftSchedules->isNotEmpty() && $class->schedules->isNotEmpty())`
   When `$draftSchedules` was empty, line 151 never executed.
4. As soon as a student selected any course with a schedule into their draft KRS (or had a submitted/draft KRS in the database), `$draftSchedules->isNotEmpty()` evaluated to `true`, immediately triggering the PHP `TypeError` during the subsequent render of `/krs`.

---

## 3. Fix Applied

In `services/api/app/Http/Controllers/Api/V1/KrsController.php`:

1. Eager loaded `'krsItems.courseClass.course'` alongside `'krsItems.courseClass.schedules'` on `$currentKrs` to prevent N+1 queries when accessing conflicting course details.
2. Extracted `$draftItems = $currentKrs ? $currentKrs->krsItems : collect();` instead of building an ad-hoc `$draftSchedules` collection.
3. Updated the evaluation call to pass the candidate `CourseClass` and the collection of `KrsItem`s:
   ```php
   // Schedule conflict evaluation against current draft items
   $hasConflict = false;
   $conflictDetails = null;

   if (!$isAlreadySelected && $draftItems->isNotEmpty() && $class->schedules->isNotEmpty()) {
       $conflictResult = $this->scheduleConflictService->evaluate($class, $draftItems);
       if (!$conflictResult->isValid()) {
           $hasConflict = true;
           $conflictDetails = $conflictResult->details;
       }
   }
   ```
4. Preserved domain validation rules without bypassing:
   - Same day AND overlapping time intervals are flagged as conflicts.
   - Back-to-back adjacent classes remain valid.
   - Distinct days remain valid.
   - Non-conflicting courses retain `has_schedule_conflict: false`.

---

## 4. Tests Added

In `services/api/tests/Feature/Krs/KrsApiTest.php`, added the regression test:
`test('available courses does not throw TypeError when student has existing draft items and correctly detects conflicts')`

This test explicitly verifies all 4 required conditions:
1. **No TypeError:** Calling `GET /api/v1/krs/available-courses` when a student has existing draft items with schedules returns HTTP 200 without throwing `TypeError`.
2. **Conflict Detection:** When Class A is in the draft (Monday 08:00-10:00), candidate Class B (Monday 09:00-11:00) is flagged with `has_schedule_conflict: true` and includes `conflict_details.conflicting_class_id = Class A`. Attempting to add Class B via `POST /api/v1/krs/items` is rejected with HTTP 422 `SCHEDULE_TIMETABLE_CONFLICT`.
3. **Non-Conflicting Class:** Candidate Class C (Tuesday 08:00-10:00) is marked with `has_schedule_conflict: false` and can be added to draft with HTTP 201.
4. **Multiple Items:** When multiple items exist in draft (Class A and Class C), `GET /api/v1/krs/available-courses` evaluates candidate Class D (Tuesday 09:00-11:00) against all items and correctly identifies the conflict with Class C.

---

## 5. Test Results

- **Pest / PHPUnit Test Suite:**
  ```text
  Command: php artisan test
  Result:  226 passed (901 assertions)
  Status:  ALL TESTS PASSING
  ```
- **TypeScript Type Checking:**
  ```text
  Command: npx tsc --noEmit
  Result:  0 errors
  Status:  CLEAN
  ```
- **Next.js Production Build:**
  ```text
  Command: npm run build
  Result:  Compiled in 1382ms, all routes static/proxied
  Status:  SUCCESS
  ```

---

## 6. Runtime Verification Results

Conducted real, authenticated HTTP session tests against `http://127.0.0.1:8000` executing the complete student workflow:

1. `GET /api/v1/krs/available-courses` → HTTP 200 OK (returned 3 available courses)
2. `POST /api/v1/krs/items` with Basis Data (IF201) → HTTP 201 Created
3. `GET /api/v1/krs/current` → HTTP 200 OK (confirmed 2 items, 7 total credits)
4. `GET /api/v1/krs/available-courses` with existing draft items → **HTTP 200 OK** (TypeError eliminated; flags `is_already_selected` and `has_schedule_conflict` evaluated correctly)
5. `DELETE /api/v1/krs/items/{id}` → HTTP 200 OK (item removed successfully)
6. `GET /api/v1/krs/current` → HTTP 200 OK (confirmed clean state)

The browser runtime error on `/krs` is completely eliminated.
