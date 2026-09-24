<?php

use App\Models\AcademicPeriod;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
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
        'name' => 'Doni Mahasiswa Test',
        'email' => 'doni.mahasiswa@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->user->roles()->attach($this->studentRole->id);

    $this->student = Student::create([
        'user_id' => $this->user->id,
        'program_id' => $this->program->id,
        'nim' => '2024999003',
        'full_name' => 'Doni Mahasiswa Test',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    // Section 14: Populate Doni's approved KRS for active period
    $period = AcademicPeriod::where('code', '20252')->first();
    $this->approvedKrs = Krs::create([
        'student_id' => $this->student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_APPROVED,
        'approved_at' => now(),
    ]);

    $classes = CourseClass::where('academic_period_id', $period->id)->get();
    foreach ($classes as $class) {
        KrsItem::create([
            'krs_id' => $this->approvedKrs->id,
            'course_class_id' => $class->id,
            'credits_snapshot' => $class->course->credits,
        ]);
    }
});

test('unauthenticated request to student schedules returns 401', function () {
    $response = $this->getJson('/api/v1/student/schedules');
    $response->assertStatus(401);
});

test('authenticated student can retrieve schedules for active period', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/student/schedules');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id',
                    'day_of_week',
                    'day_name',
                    'starts_at',
                    'ends_at',
                    'course' => ['id', 'code', 'name', 'credits'],
                    'class' => ['id', 'class_code', 'capacity'],
                    'lecturer' => ['id', 'full_name'],
                    'room' => ['id', 'code', 'name', 'building'],
                ],
            ],
        ])
        ->assertJson([
            'success' => true,
        ]);

    expect(count($response->json('data')))->toBeGreaterThanOrEqual(1);
});

test('student schedule can be filtered by day of week', function () {
    // Day 1 = Senin
    $response = $this->actingAs($this->user)->getJson('/api/v1/student/schedules?day_of_week=1');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);
    foreach ($data as $sch) {
        expect($sch['day_of_week'])->toBe(1)
            ->and($sch['day_name'])->toBe('Senin');
    }
});

test('student schedule can be filtered by academic period', function () {
    $period = AcademicPeriod::where('code', '20252')->first();

    $response = $this->actingAs($this->user)->getJson("/api/v1/student/schedules?academic_period_id={$period->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);
    foreach ($data as $sch) {
        expect($sch['academic_period']['id'])->toBe($period->id);
    }
});

test('student without approved krs receives empty schedule with Section 14 notification message', function () {
    // Student without approved KRS
    $unapprovedUser = User::create([
        'name' => 'Bambang Mahasiswa Test',
        'email' => 'bambang.mahasiswa@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $unapprovedUser->roles()->attach($this->studentRole->id);

    Student::create([
        'user_id' => $unapprovedUser->id,
        'program_id' => $this->program->id,
        'nim' => '2024999004',
        'full_name' => 'Bambang Mahasiswa Test',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    $response = $this->actingAs($unapprovedUser)->getJson('/api/v1/student/schedules');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [],
            'message' => 'Jadwal resmi belum tersedia. Silakan lengkapi dan tunggu persetujuan KRS untuk periode aktif.',
        ]);
});

test('student with approved krs receives scoped official schedule without leakage', function () {
    $period = AcademicPeriod::active()->first();
    $classes = CourseClass::where('academic_period_id', $period->id)->take(2)->get();
    expect($classes->count())->toBeGreaterThanOrEqual(2);

    $chosenClass = $classes->first();
    $unchosenClass = $classes->last();

    // Create a new student with approved KRS containing ONLY $chosenClass
    $singleClassUser = User::create([
        'name' => 'Rina Mahasiswi Test',
        'email' => 'rina.mahasiswi@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $singleClassUser->roles()->attach($this->studentRole->id);

    $singleStudent = Student::create([
        'user_id' => $singleClassUser->id,
        'program_id' => $this->program->id,
        'nim' => '2024999005',
        'full_name' => 'Rina Mahasiswi Test',
        'gender' => 'P',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    $krs = Krs::create([
        'student_id' => $singleStudent->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_APPROVED,
        'approved_at' => now(),
    ]);

    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $chosenClass->id,
        'credits_snapshot' => $chosenClass->course->credits,
    ]);

    $response = $this->actingAs($singleClassUser)->getJson('/api/v1/student/schedules');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Jadwal perkuliahan mahasiswa berhasil diambil.',
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);

    // Verify all returned schedules belong ONLY to the chosen class
    foreach ($data as $sch) {
        expect($sch['class']['id'])->toBe($chosenClass->id)
            ->and($sch['class']['id'])->not->toBe($unchosenClass->id);
    }
});
