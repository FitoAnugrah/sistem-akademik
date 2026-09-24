<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Student;
use App\Services\Academic\GpaCalculationService;
use App\Services\Academic\GradeScaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gpaService = app(GpaCalculationService::class);
    $this->scaleService = app(GradeScaleService::class);

    $this->program = Program::factory()->create();
    $this->student = Student::factory()->create(['program_id' => $this->program->id]);

    $this->period1 = AcademicPeriod::factory()->create([
        'code' => '20251',
        'name' => 'Ganjil 2025/2026',
        'starts_at' => now()->subMonths(6),
    ]);

    $this->period2 = AcademicPeriod::factory()->create([
        'code' => '20252',
        'name' => 'Genap 2025/2026',
        'starts_at' => now()->subMonths(1),
    ]);
});

test('ips calculation weights by course credits and rounds to two decimal places', function () {
    // Course A: 3 SKS, Grade A (4.00) -> Quality points: 12.00
    $courseA = Course::factory()->create(['credits' => 3]);
    $classA = CourseClass::factory()->create(['course_id' => $courseA->id, 'academic_period_id' => $this->period1->id]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classA->id,
        'numeric_value' => 88.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    // Course B: 2 SKS, Grade B (3.00) -> Quality points: 6.00
    $courseB = Course::factory()->create(['credits' => 2]);
    $classB = CourseClass::factory()->create(['course_id' => $courseB->id, 'academic_period_id' => $this->period1->id]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classB->id,
        'numeric_value' => 72.0,
        'letter_value' => 'B',
        'grade_point' => 3.00,
    ]);

    // Course C: 3 SKS, Grade C (2.00) -> Quality points: 6.00
    $courseC = Course::factory()->create(['credits' => 3]);
    $classC = CourseClass::factory()->create(['course_id' => $courseC->id, 'academic_period_id' => $this->period1->id]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classC->id,
        'numeric_value' => 58.0,
        'letter_value' => 'C',
        'grade_point' => 2.00,
    ]);

    // Total SKS = 3 + 2 + 3 = 8
    // Total Quality Points = 12 + 6 + 6 = 24.00
    // Expected IPS = 24.00 / 8 = 3.00
    $result = $this->gpaService->calculateIps($this->student, $this->period1);

    expect($result['total_credits'])->toBe(8)
        ->and($result['total_passed_credits'])->toBe(8)
        ->and($result['total_quality_points'])->toBe(24.00)
        ->and($result['ips'])->toBe(3.00);
});

test('ips calculation excludes draft grades and only calculates published grades', function () {
    $courseA = Course::factory()->create(['credits' => 3]);
    $classA = CourseClass::factory()->create(['course_id' => $courseA->id, 'academic_period_id' => $this->period1->id]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classA->id,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    // Draft grade must be ignored
    $courseB = Course::factory()->create(['credits' => 3]);
    $classB = CourseClass::factory()->create(['course_id' => $courseB->id, 'academic_period_id' => $this->period1->id]);
    Grade::factory()->draft()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classB->id,
        'letter_value' => 'E',
        'grade_point' => 0.00,
    ]);

    $result = $this->gpaService->calculateIps($this->student, $this->period1);

    expect($result['total_credits'])->toBe(3)
        ->and($result['ips'])->toBe(4.00);
});

test('retake policy: cumulative ipk uses the highest published grade across attempts for repeated course', function () {
    $courseAlgorithm = Course::factory()->create(['credits' => 3, 'name' => 'Algoritma Pemrograman']);

    // Attempt 1 (Period 1): Student got D (1.00)
    $classAttempt1 = CourseClass::factory()->create([
        'course_id' => $courseAlgorithm->id,
        'academic_period_id' => $this->period1->id,
    ]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classAttempt1->id,
        'numeric_value' => 45.0,
        'letter_value' => 'D',
        'grade_point' => 1.00,
    ]);

    // Another course in Period 1: 3 SKS, Grade B (3.00)
    $courseCalculus = Course::factory()->create(['credits' => 3, 'name' => 'Kalkulus']);
    $classCalculus = CourseClass::factory()->create([
        'course_id' => $courseCalculus->id,
        'academic_period_id' => $this->period1->id,
    ]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classCalculus->id,
        'numeric_value' => 73.0,
        'letter_value' => 'B',
        'grade_point' => 3.00,
    ]);

    // In Period 1 alone: IPS = (3*1 + 3*3) / 6 = 12 / 6 = 2.00
    $ipsPeriod1 = $this->gpaService->calculateIps($this->student, $this->period1);
    expect($ipsPeriod1['ips'])->toBe(2.00);

    // Attempt 2 (Period 2 - Retake): Student retakes Algorithm and scores A (4.00)!
    $classAttempt2 = CourseClass::factory()->create([
        'course_id' => $courseAlgorithm->id,
        'academic_period_id' => $this->period2->id,
    ]);
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classAttempt2->id,
        'numeric_value' => 88.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    // In Period 2 alone: IPS = (3*4) / 3 = 4.00
    $ipsPeriod2 = $this->gpaService->calculateIps($this->student, $this->period2);
    expect($ipsPeriod2['ips'])->toBe(4.00);

    // Cumulative IPK calculation:
    // Algorithm attempt 2 (A = 4.00, 3 SKS) replaces attempt 1 (D = 1.00) in cumulative tally
    // Unique courses: Algorithm (3 SKS, A = 4.00) + Calculus (3 SKS, B = 3.00)
    // Cumulative SKS = 6 (not 9!)
    // Cumulative Quality Points = (3 * 4.00) + (3 * 3.00) = 12 + 9 = 21.00
    // Expected Cumulative IPK = 21.00 / 6 = 3.50
    $ipkResult = $this->gpaService->calculateIpk($this->student);

    expect($ipkResult['total_credits_attempted'])->toBe(6)
        ->and($ipkResult['total_credits_passed'])->toBe(6)
        ->and($ipkResult['total_quality_points'])->toBe(21.00)
        ->and($ipkResult['ipk'])->toBe(3.50)
        ->and($ipkResult['semesters'])->toHaveCount(2);

    // Verify historical records remain intact in database
    expect(Grade::where('student_id', $this->student->id)->count())->toBe(3);
});

test('gpa calculation safely handles zero published credits without division by zero error', function () {
    $resultIps = $this->gpaService->calculateIps($this->student, $this->period1);
    expect($resultIps['total_credits'])->toBe(0)
        ->and($resultIps['ips'])->toBe(0.00);

    $resultIpk = $this->gpaService->calculateIpk($this->student);
    expect($resultIpk['total_credits_attempted'])->toBe(0)
        ->and($resultIpk['ipk'])->toBe(0.00);
});
