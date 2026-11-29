<?php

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

    $this->adminUser = User::create([
        'name' => 'Admin Role Test',
        'email' => 'admin.roleguard@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->adminUser->roles()->attach(Role::where('name', 'superadmin')->first()->id);

    $this->financeUser = User::create([
        'name' => 'Finance Role Test',
        'email' => 'finance.roleguard@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->financeUser->roles()->attach(Role::where('name', 'finance')->first()->id);

    $this->lecturerUser = User::create([
        'name' => 'Lecturer Role Test',
        'email' => 'lecturer.roleguard@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->lecturerUser->roles()->attach(Role::where('name', 'lecturer')->first()->id);

    $this->studentUser = User::create([
        'name' => 'Student Role Test',
        'email' => 'student.roleguard@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->studentUser->roles()->attach(Role::where('name', 'student')->first()->id);

    Student::create([
        'user_id' => $this->studentUser->id,
        'program_id' => Program::first()->id,
        'nim' => '2024999001',
        'full_name' => 'Student Role Test',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);
});

test('admin, finance, and lecturer receive 403 on all student-only endpoints', function () {
    $studentOnlyEndpoints = [
        ['GET', '/api/v1/dashboard/summary'],
        ['GET', '/api/v1/student/profile'],
        ['PATCH', '/api/v1/student/profile'],
        ['GET', '/api/v1/student/schedules'],
        ['GET', '/api/v1/krs/current'],
        ['GET', '/api/v1/grades'],
        ['GET', '/api/v1/grades/summary'],
        ['GET', '/api/v1/invoices'],
        ['GET', '/api/v1/payments/trx-nonexistent/status'],
        ['GET', '/api/v1/documents'],
    ];

    foreach ([$this->adminUser, $this->financeUser, $this->lecturerUser] as $nonStudent) {
        foreach ($studentOnlyEndpoints as [$method, $uri]) {
            $this->actingAs($nonStudent)
                ->json($method, $uri, [])
                ->assertStatus(403);
        }
    }
});

test('student can access student-only endpoints', function () {
    $endpoints = [
        '/api/v1/dashboard/summary',
        '/api/v1/student/profile',
        '/api/v1/student/schedules',
        '/api/v1/krs/current',
        '/api/v1/grades',
        '/api/v1/grades/summary',
        '/api/v1/invoices',
        '/api/v1/documents',
    ];

    foreach ($endpoints as $uri) {
        $this->actingAs($this->studentUser)
            ->getJson($uri)
            ->assertStatus(200);
    }
});

test('shared master data endpoints remain accessible to all authenticated roles', function () {
    $sharedEndpoints = [
        '/api/v1/academic-periods',
        '/api/v1/courses',
        '/api/v1/lecturers',
        '/api/v1/course-classes',
    ];

    foreach ([$this->adminUser, $this->financeUser, $this->lecturerUser, $this->studentUser] as $user) {
        foreach ($sharedEndpoints as $uri) {
            $this->actingAs($user)
                ->getJson($uri)
                ->assertStatus(200);
        }
    }
});
