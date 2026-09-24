<?php

use App\Models\AcademicPeriod;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Krs;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);

    $this->studentRole = Role::where('name', 'student')->first();
    $this->program = Program::where('code', 'IF-S1')->first();

    $this->user = User::create([
        'name' => 'Siti Mahasiswi Test',
        'email' => 'siti.mahasiswi@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->user->roles()->attach($this->studentRole->id);

    $this->student = Student::create([
        'user_id' => $this->user->id,
        'program_id' => $this->program->id,
        'nim' => '2024999002',
        'full_name' => 'Siti Mahasiswi Test',
        'gender' => 'P',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);
});

test('unauthenticated request to dashboard summary returns 401', function () {
    $response = $this->getJson('/api/v1/dashboard/summary');
    $response->assertStatus(401);
});

test('authenticated student can retrieve dashboard summary with active period', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/dashboard/summary');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                'student' => ['id', 'nim', 'full_name', 'current_semester', 'academic_status', 'program'],
                'academic_period' => ['id', 'code', 'name', 'status'],
                'kpi' => ['semester', 'academic_status', 'gpa', 'total_credits', 'active_billing'],
                'next_schedule',
                'krs',
                'billing',
                'recent_documents',
                'recent_notifications',
            ],
        ])
        ->assertJson([
            'success' => true,
            'data' => [
                'student' => [
                    'nim' => '2024999002',
                    'full_name' => 'Siti Mahasiswi Test',
                ],
                'academic_period' => [
                    'code' => '20252',
                    'status' => 'active',
                ],
                'kpi' => [
                    'semester' => [
                        'value' => 2,
                        'is_available' => true,
                    ],
                    'academic_status' => [
                        'value' => 'active',
                        'is_available' => true,
                    ],
                ],
            ],
        ]);
});

test('future features in dashboard return safe unavailable placeholders when no data', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/dashboard/summary');

    $response->assertStatus(200);

    $kpi = $response->json('data.kpi');
    expect($kpi['gpa']['value'])->toBeNull()
        ->and($kpi['gpa']['is_available'])->toBeFalse()
        ->and($kpi['total_credits']['value'])->toBeNull()
        ->and($kpi['total_credits']['is_available'])->toBeFalse()
        ->and($kpi['active_billing']['value'])->toBeNull()
        ->and($kpi['active_billing']['is_available'])->toBeFalse();

    $krs = $response->json('data.krs');
    expect($krs['status'])->toBe('unavailable')
        ->and($krs['is_available'])->toBeFalse();

    expect($response->json('data.recent_documents'))->toBeArray()
        ->and($response->json('data.recent_notifications'))->toBeArray();
});

test('student with published grades has live gpa and total credits in dashboard', function () {
    $class = CourseClass::first();

    Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $class->id,
        'numeric_value' => 85.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
        'status' => Grade::STATUS_PUBLISHED,
        'published_at' => now(),
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/v1/dashboard/summary');

    $response->assertStatus(200);
    $kpi = $response->json('data.kpi');
    expect($kpi['gpa']['is_available'])->toBeTrue()
        ->and($kpi['gpa']['value'])->toBe('4.00')
        ->and($kpi['total_credits']['is_available'])->toBeTrue()
        ->and($kpi['total_credits']['value'])->toBe($class->course->credits);
});

test('student sees live krs status for active period', function () {
    $period = AcademicPeriod::active()->first();

    Krs::create([
        'student_id' => $this->student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/v1/dashboard/summary');

    $response->assertStatus(200);
    $krsData = $response->json('data.krs');
    expect($krsData['status'])->toBe('submitted')
        ->and($krsData['label'])->toBe('Menunggu Persetujuan')
        ->and($krsData['is_available'])->toBeTrue();
});
