<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('active academic period within date window is eligible for KRS', function () {
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => Carbon::now()->subDays(10)->toDateString(),
        'ends_at' => Carbon::now()->addDays(30)->toDateString(),
    ]);

    expect($period->isEligibleForKrs())->toBeTrue();
});

test('active academic period past its ends_at is not eligible for KRS', function () {
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => Carbon::now()->subDays(60)->toDateString(),
        'ends_at' => Carbon::now()->subDays(1)->toDateString(),
    ]);

    expect($period->isEligibleForKrs())->toBeFalse();
});

test('active academic period before its starts_at is not eligible for KRS', function () {
    $period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => Carbon::now()->addDays(5)->toDateString(),
        'ends_at' => Carbon::now()->addDays(60)->toDateString(),
    ]);

    expect($period->isEligibleForKrs())->toBeFalse();
});

test('upcoming academic period is never eligible for KRS regardless of dates', function () {
    $period = AcademicPeriod::factory()->create([
        'status' => 'upcoming',
        'starts_at' => Carbon::now()->subDays(5)->toDateString(),
        'ends_at' => Carbon::now()->addDays(60)->toDateString(),
    ]);

    expect($period->isEligibleForKrs())->toBeFalse();
});

test('krs add item is rejected when academic period is expired', function () {
    $expiredPeriod = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => Carbon::now()->subDays(60)->toDateString(),
        'ends_at' => Carbon::now()->subDays(5)->toDateString(),
    ]);

    $program = Program::factory()->create();
    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $user = User::factory()->create();
    $user->roles()->attach($studentRole);
    $student = Student::factory()->create(['user_id' => $user->id, 'program_id' => $program->id]);

    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $courseClass = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $expiredPeriod->id,
        'capacity' => 30,
        'enrolled_count' => 0,
    ]);

    $krs = Krs::factory()->create([
        'student_id' => $student->id,
        'academic_period_id' => $expiredPeriod->id,
        'status' => Krs::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/krs/items', [
        'course_class_id' => $courseClass->id,
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'PERIOD_NOT_ACTIVE',
            ],
        ]);
});
