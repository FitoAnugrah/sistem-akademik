<?php

use App\Models\Faculty;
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
        'name' => 'Budi Mahasiswa Test',
        'email' => 'budi.mahasiswa@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->user->roles()->attach($this->studentRole->id);

    $this->student = Student::create([
        'user_id' => $this->user->id,
        'program_id' => $this->program->id,
        'nim' => '2024999001',
        'full_name' => 'Budi Mahasiswa Test',
        'gender' => 'L',
        'phone' => '08111222333',
        'address' => 'Jl. Kampus No. 1',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);
});

test('student belongs to user and program', function () {
    expect($this->student->user->id)->toBe($this->user->id)
        ->and($this->student->program->id)->toBe($this->program->id)
        ->and($this->user->student->id)->toBe($this->student->id);
});

test('unauthenticated request to student profile returns 401', function () {
    $response = $this->getJson('/api/v1/student/profile');
    $response->assertStatus(401);
});

test('authenticated student can retrieve own profile', function () {
    $response = $this->actingAs($this->user)->getJson('/api/v1/student/profile');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                'id',
                'nim',
                'full_name',
                'email',
                'gender',
                'phone',
                'address',
                'entry_year',
                'current_semester',
                'academic_status',
                'program' => [
                    'id',
                    'code',
                    'name',
                    'degree',
                    'faculty',
                ],
            ],
        ])
        ->assertJson([
            'success' => true,
            'data' => [
                'nim' => '2024999001',
                'full_name' => 'Budi Mahasiswa Test',
                'email' => 'budi.mahasiswa@academic.test',
                'current_semester' => 2,
                'academic_status' => 'active',
            ],
        ]);
});

test('user without student profile receives 404 on profile endpoint', function () {
    $studentWithoutProfile = User::create([
        'name' => 'Student No Profile',
        'email' => 'student.nostudent@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $studentWithoutProfile->roles()->attach(Role::firstOrCreate(['name' => 'student'])->id);

    $response = $this->actingAs($studentWithoutProfile)->getJson('/api/v1/student/profile');
    $response->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'Profil mahasiswa tidak ditemukan untuk akun ini.',
        ]);
});

test('authenticated student can update editable contact fields', function () {
    $response = $this->actingAs($this->user)->patchJson('/api/v1/student/profile', [
        'phone' => '08999888777',
        'address' => 'Jl. Baru No. 99, Bandung',
        'gender' => 'L',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Profil mahasiswa berhasil diperbarui.',
            'data' => [
                'phone' => '08999888777',
                'address' => 'Jl. Baru No. 99, Bandung',
            ],
        ]);

    $this->student->refresh();
    expect($this->student->phone)->toBe('08999888777')
        ->and($this->student->address)->toBe('Jl. Baru No. 99, Bandung');
});

test('protected academic fields cannot be altered via student profile update', function () {
    // Attempt to tamper with protected fields
    $response = $this->actingAs($this->user)->patchJson('/api/v1/student/profile', [
        'nim' => 'HACKED-NIM',
        'current_semester' => 8,
        'academic_status' => 'graduated',
        'entry_year' => 2020,
        'phone' => '081234567890',
    ]);

    $response->assertStatus(200);

    $this->student->refresh();
    // Verify protected fields remained unchanged
    expect($this->student->nim)->toBe('2024999001')
        ->and($this->student->current_semester)->toBe(2)
        ->and($this->student->academic_status)->toBe('active')
        ->and($this->student->entry_year)->toBe(2024)
        // Whitelisted field was updated
        ->and($this->student->phone)->toBe('081234567890');
});
