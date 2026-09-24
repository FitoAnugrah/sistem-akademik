<?php

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\KrsValidationService;
use Tests\Fakes\FakeAcademicHistoryService;

beforeEach(function () {
    $this->fakeHistory = new FakeAcademicHistoryService();
    $this->app->instance(StudentAcademicHistoryInterface::class, $this->fakeHistory);
    $this->validationService = app(KrsValidationService::class);
});

test('gate 01: fails when user has no student profile', function () {
    $userWithoutStudent = User::factory()->create();
    $candidateClass = CourseClass::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $krs = Krs::factory()->create(['academic_period_id' => $period->id]);

    $result = $this->validationService->validateClassAddition($userWithoutStudent, $candidateClass, $krs);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('STUDENT_NOT_FOUND')
        ->and($result->message)->toContain('Profil mahasiswa tidak ditemukan');
});

test('gate 02: fails when student academic status is not active', function () {
    $student = Student::factory()->create(['academic_status' => Student::STATUS_LEAVE]);
    $candidateClass = CourseClass::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    $result = $this->validationService->validateClassAddition($student->user, $candidateClass, $krs);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('STUDENT_STATUS_INACTIVE')
        ->and($result->message)->toContain('leave');
});

test('gate 03: fails when academic period is not active or outside dates', function () {
    $student = Student::factory()->create();
    $candidateClass = CourseClass::factory()->create();

    // Closed period
    $closedPeriod = AcademicPeriod::factory()->create(['status' => 'closed']);
    $krs1 = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $closedPeriod->id,
    ]);

    $result1 = $this->validationService->validateClassAddition($student->user, $candidateClass, $krs1);
    expect($result1->isValid)->toBeFalse()
        ->and($result1->code)->toBe('PERIOD_NOT_ACTIVE');

    // Active status but future dates
    $futurePeriod = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->addMonth(),
        'ends_at' => now()->addMonths(6),
    ]);
    $krs2 = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $futurePeriod->id,
    ]);

    $result2 = $this->validationService->validateClassAddition($student->user, $candidateClass, $krs2);
    expect($result2->isValid)->toBeFalse()
        ->and($result2->code)->toBe('PERIOD_NOT_ACTIVE');
});

test('gate 04: fails when course subject is inactive', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $inactiveCourse = Course::factory()->create(['is_active' => false]);
    $candidateClass = CourseClass::factory()->create(['course_id' => $inactiveCourse->id]);

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    $result = $this->validationService->validateClassAddition($student->user, $candidateClass, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('CLASS_NOT_AVAILABLE');
});

test('gate 05: fails when course class offering is closed', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $closedClass = CourseClass::factory()->create(['status' => 'closed', 'class_code' => 'IF-CLOSED']);

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    $result = $this->validationService->validateClassAddition($student->user, $closedClass, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('CLASS_STATUS_CLOSED')
        ->and($result->message)->toContain('IF-CLOSED');
});

test('gate 06: fails when class capacity is completely claimed', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $fullClass = CourseClass::factory()->create([
        'capacity' => 30,
        'enrolled_count' => 25,
        'reserved_count' => 5, // 25 + 5 = 30 full
    ]);

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    $result = $this->validationService->validateClassAddition($student->user, $fullClass, $krs, advisoryCapacity: false);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('CLASS_CAPACITY_FULL')
        ->and($result->message)->toContain('30/30');
});

test('gate 07: fails when selecting the same course subject across different class sections', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $course = Course::factory()->create(['name' => 'Kecerdasan Buatan']);

    // Class A and Class B of the same course
    $classA = CourseClass::factory()->create(['course_id' => $course->id, 'class_code' => 'IF-A']);
    $classB = CourseClass::factory()->create(['course_id' => $course->id, 'class_code' => 'IF-B']);

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    // Student already selected Class A
    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    // Attempting to select Class B of the exact same subject
    $result = $this->validationService->validateClassAddition($student->user, $classB, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('DUPLICATE_COURSE_SELECTED')
        ->and($result->message)->toContain('Kecerdasan Buatan')
        ->and($result->message)->toContain('IF-A');
});

test('gate 08: fails when course prerequisites are not met', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $prereq = Course::factory()->create(['name' => 'Fisika Dasar 1']);
    $advancedCourse = Course::factory()->create(['name' => 'Fisika Dasar 2']);
    CoursePrerequisite::create([
        'course_id' => $advancedCourse->id,
        'prerequisite_course_id' => $prereq->id,
        'minimum_grade' => 'C',
    ]);

    $class = CourseClass::factory()->create(['course_id' => $advancedCourse->id]);
    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    // Prerequisite not in student history
    $result = $this->validationService->validateClassAddition($student->user, $class, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET')
        ->and($result->message)->toContain('Fisika Dasar 1');
});

test('gate 09: fails when candidate credits exceed student max credit quota', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    // Student program has max 6 credits
    $student->program->max_credits_per_term = 6;
    $student->program->save();

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    // Current draft has 4 SKS (valid range 1-6 per item)
    $existingClass = CourseClass::factory()->create();
    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $existingClass->id,
        'credits_snapshot' => 4,
    ]);

    // Candidate course has 3 SKS (total would be 4 + 3 = 7 > 6)
    $candidateCourse = Course::factory()->create(['credits' => 3]);
    $candidateClass = CourseClass::factory()->create(['course_id' => $candidateCourse->id]);

    $result = $this->validationService->validateClassAddition($student->user, $candidateClass, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('CREDIT_LIMIT_EXCEEDED')
        ->and($result->message)->toContain('7/6 SKS');
});

test('gate 10: fails when candidate class has timetable conflict with draft items', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $room = \App\Models\Room::factory()->create();

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
    ]);

    $classA = CourseClass::factory()->create();
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $room->id,
        'day_of_week' => 3, // Rabu
        'starts_at' => '13:00',
        'ends_at' => '15:30',
    ]);
    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    // Candidate class overlaps on Wednesday 14:00 - 16:00
    $classB = CourseClass::factory()->create();
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $room->id,
        'day_of_week' => 3,
        'starts_at' => '14:00',
        'ends_at' => '16:00',
    ]);

    $result = $this->validationService->validateClassAddition($student->user, $classB, $krs);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('SCHEDULE_TIMETABLE_CONFLICT')
        ->and($result->message)->toContain('Rabu');
});
