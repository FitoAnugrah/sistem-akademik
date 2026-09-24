<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Role;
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

    $this->user = User::create([
        'name' => 'Mahasiswa Test',
        'email' => 'mahasiswa.api@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->user->roles()->attach($this->studentRole->id);
});

test('unauthenticated request to master-data endpoints returns 401', function () {
    $endpoints = [
        '/api/v1/faculties',
        '/api/v1/programs',
        '/api/v1/academic-periods',
        '/api/v1/courses',
        '/api/v1/lecturers',
        '/api/v1/course-classes',
        '/api/v1/rooms',
        '/api/v1/schedules',
    ];

    foreach ($endpoints as $endpoint) {
        $response = $this->getJson($endpoint);
        $response->assertStatus(401);
    }
});

test('authenticated user can list faculties', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/faculties');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => ['id', 'code', 'name', 'programs_count'],
            ],
        ])
        ->assertJson([
            'success' => true,
        ]);
});

test('authenticated user can list programs and filter by faculty', function () {
    $faculty = Faculty::where('code', 'FASILKOM')->first();

    $response = $this->actingAs($this->user)->getJson("/api/v1/programs?faculty_id={$faculty->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);
    foreach ($data as $item) {
        expect($item['faculty_id'])->toBe($faculty->id);
    }
});

test('authenticated user can list academic periods and filter by status', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/academic-periods?status=active');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);
    foreach ($data as $period) {
        expect($period['status'])->toBe('active');
    }
});

test('authenticated user can list courses with pagination', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/courses?per_page=2');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ])
        ->assertJson([
            'success' => true,
            'meta' => [
                'per_page' => 2,
            ],
        ]);
});

test('authenticated user can view course details with prerequisites', function () {
    $strukdat = Course::where('code', 'IF102')->first();

    $response = $this->actingAs($this->user)->getJson("/api/v1/courses/{$strukdat->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $strukdat->id,
                'code' => 'IF102',
                'name' => 'Struktur Data',
            ],
        ]);

    expect($response->json('data.prerequisites'))->toHaveCount(1)
        ->and($response->json('data.prerequisites.0.code'))->toBe('IF101');
});

test('viewing non-existent course returns 404', function () {
    $fakeId = '00000000-0000-0000-0000-000000000000';

    $response = $this->actingAs($this->user)->getJson("/api/v1/courses/{$fakeId}");

    $response->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'Mata kuliah tidak ditemukan.',
        ]);
});

test('authenticated user can list lecturers', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/lecturers');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                '*' => ['id', 'user_id', 'lecturer_number', 'full_name', 'email'],
            ],
            'meta',
        ]);
});

test('authenticated user can list course classes and filter by period', function () {
    $period = AcademicPeriod::where('status', 'active')->first();

    $response = $this->actingAs($this->user)->getJson("/api/v1/course-classes?academic_period_id={$period->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data');
    expect(count($data))->toBeGreaterThanOrEqual(1);
    foreach ($data as $class) {
        expect($class['academic_period_id'])->toBe($period->id);
    }
});

test('authenticated user can list rooms', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/rooms');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                '*' => ['id', 'code', 'name', 'building', 'capacity'],
            ],
        ]);
});

test('authenticated user can list schedules and filter by day of week', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/schedules?day_of_week=1');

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
