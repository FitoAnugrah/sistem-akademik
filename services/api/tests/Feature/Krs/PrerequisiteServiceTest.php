<?php

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\Models\Course;
use App\Models\CoursePrerequisite;
use App\Models\Student;
use App\Services\Academic\PrerequisiteService;
use App\Services\Academic\UnavailableAcademicHistoryService;
use Tests\Fakes\FakeAcademicHistoryService;

test('course without prerequisites passes unconditionally', function () {
    $service = new PrerequisiteService(new UnavailableAcademicHistoryService());
    $student = Student::factory()->create();
    $course = Course::factory()->create();

    $result = $service->evaluate($student, $course);
    expect($result->isValid)->toBeTrue();
});

test('course with prerequisite fails when official history is unavailable in phase 5', function () {
    $service = new PrerequisiteService(new UnavailableAcademicHistoryService());
    $student = Student::factory()->create();
    $prereqCourse = Course::factory()->create(['name' => 'Algoritma Pemrograman']);
    $course = Course::factory()->create(['name' => 'Struktur Data']);

    CoursePrerequisite::create([
        'course_id' => $course->id,
        'prerequisite_course_id' => $prereqCourse->id,
        'minimum_grade' => 'C',
    ]);

    $result = $service->evaluate($student, $course);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET')
        ->and($result->message)->toContain('Riwayat nilai akademik resmi belum tersedia');
});

test('course with prerequisite passes when student has satisfied minimum grade', function () {
    $fakeHistory = new FakeAcademicHistoryService();
    $service = new PrerequisiteService($fakeHistory);
    $student = Student::factory()->create();

    $prereqCourse = Course::factory()->create(['code' => 'CS101', 'name' => 'Algoritma']);
    $course = Course::factory()->create(['code' => 'CS102', 'name' => 'Struktur Data']);

    CoursePrerequisite::create([
        'course_id' => $course->id,
        'prerequisite_course_id' => $prereqCourse->id,
        'minimum_grade' => 'C',
    ]);

    // Student passed with 'B' (which is >= 'C')
    $fakeHistory->setPassed($student->id, $prereqCourse->id, 'B');

    $result = $service->evaluate($student, $course);
    expect($result->isValid)->toBeTrue();
});

test('course with prerequisite fails when student grade is below minimum', function () {
    $fakeHistory = new FakeAcademicHistoryService();
    $service = new PrerequisiteService($fakeHistory);
    $student = Student::factory()->create();

    $prereqCourse = Course::factory()->create(['code' => 'CS101', 'name' => 'Algoritma']);
    $course = Course::factory()->create(['code' => 'CS102', 'name' => 'Struktur Data']);

    CoursePrerequisite::create([
        'course_id' => $course->id,
        'prerequisite_course_id' => $prereqCourse->id,
        'minimum_grade' => 'C',
    ]);

    // Student has 'D' (which is < 'C')
    $fakeHistory->setPassed($student->id, $prereqCourse->id, 'D');

    $result = $service->evaluate($student, $course);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET')
        ->and($result->message)->toContain('Nilai minimum C');
});

test('course with multiple prerequisites requires all to be satisfied', function () {
    $fakeHistory = new FakeAcademicHistoryService();
    $service = new PrerequisiteService($fakeHistory);
    $student = Student::factory()->create();

    $prereq1 = Course::factory()->create(['name' => 'Matematika Diskrit']);
    $prereq2 = Course::factory()->create(['name' => 'Aljabar Linier']);
    $course = Course::factory()->create(['name' => 'Kriptografi']);

    CoursePrerequisite::create([
        'course_id' => $course->id,
        'prerequisite_course_id' => $prereq1->id,
        'minimum_grade' => 'C',
    ]);
    CoursePrerequisite::create([
        'course_id' => $course->id,
        'prerequisite_course_id' => $prereq2->id,
        'minimum_grade' => 'B',
    ]);

    // Passed only 1 of 2
    $fakeHistory->setPassed($student->id, $prereq1->id, 'A');
    $result1 = $service->evaluate($student, $course);
    expect($result1->isValid)->toBeFalse();

    // Passed both
    $fakeHistory->setPassed($student->id, $prereq2->id, 'B');
    $result2 = $service->evaluate($student, $course);
    expect($result2->isValid)->toBeTrue();
});
