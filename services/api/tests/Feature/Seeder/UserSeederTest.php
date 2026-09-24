<?php

use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('user seeder creates all required development accounts with matching roles', function () {
    $this->seed(UserSeeder::class);

    $accounts = [
        'student' => 'student.dev@academic.test',
        'lecturer' => 'lecturer.dev@academic.test',
        'academic_admin' => 'academic_admin.dev@academic.test',
        'finance' => 'finance.dev@academic.test',
        'super_admin' => 'super_admin.dev@academic.test',
    ];

    foreach ($accounts as $role => $email) {
        $user = User::where('email', $email)->first();
        expect($user)->not->toBeNull()
            ->and($user->isActive())->toBeTrue()
            ->and($user->hasRole($role))->toBeTrue()
            ->and(Hash::check('password123', $user->password))->toBeTrue();
    }
});

test('student account has a valid student profile connected to a program', function () {
    $this->seed(UserSeeder::class);

    $studentUser = User::where('email', 'student.dev@academic.test')->first();
    expect($studentUser)->not->toBeNull();

    $student = Student::where('user_id', $studentUser->id)->first();
    expect($student)->not->toBeNull()
        ->and($student->nim)->toBe('2024099001')
        ->and($student->full_name)->toBe('Mahasiswa Development')
        ->and($student->academic_status)->toBe(Student::STATUS_ACTIVE)
        ->and($student->program_id)->not->toBeNull();

    $program = Program::find($student->program_id);
    expect($program)->not->toBeNull()
        ->and($program->code)->toBe('IF-S1');
});

test('lecturer account has a valid lecturer profile', function () {
    $this->seed(UserSeeder::class);

    $lecturerUser = User::where('email', 'lecturer.dev@academic.test')->first();
    expect($lecturerUser)->not->toBeNull();

    $lecturer = Lecturer::where('user_id', $lecturerUser->id)->first();
    expect($lecturer)->not->toBeNull()
        ->and($lecturer->lecturer_number)->toBe('198501012024011999')
        ->and($lecturer->full_name)->toBe('Dr. Dosen Development, M.Kom.');
});

test('user seeder is idempotent and safe to run multiple times', function () {
    $this->seed(UserSeeder::class);
    $initialUserCount = User::count();
    $initialStudentCount = Student::count();
    $initialLecturerCount = Lecturer::count();

    // Run a second time
    $this->seed(UserSeeder::class);

    expect(User::count())->toBe($initialUserCount)
        ->and(Student::count())->toBe($initialStudentCount)
        ->and(Lecturer::count())->toBe($initialLecturerCount);
});

test('all seeded development users can authenticate via login endpoint', function () {
    $this->seed(UserSeeder::class);

    $credentials = [
        'student.dev@academic.test',
        'lecturer.dev@academic.test',
        'academic_admin.dev@academic.test',
        'admin.dev@academic.test',
        'finance.dev@academic.test',
        'super_admin.dev@academic.test',
    ];

    foreach ($credentials as $email) {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => $email,
                        'status' => 'active',
                    ],
                ],
            ]);
    }
});

test('user seeder does not seed development accounts in production environment', function () {
    // Force environment to production
    app()->detectEnvironment(fn () => 'production');

    // Remove any existing dev accounts if in testing db
    User::where('email', 'like', '%.dev@academic.test')->delete();

    (new UserSeeder)->run();

    $devUsers = User::where('email', 'like', '%.dev@academic.test')->get();
    expect($devUsers)->toBeEmpty();
});
