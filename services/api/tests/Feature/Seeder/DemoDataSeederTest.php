<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Faculty;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Krs;
use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Hash;

afterEach(function () {
    putenv('DEMO_DATA_SEEDING');
    unset($_ENV['DEMO_DATA_SEEDING'], $_SERVER['DEMO_DATA_SEEDING']);
});

test('DemoDataSeeder rejects execution in production without exact string DEMO_DATA_SEEDING=true', function () {
    app()->detectEnvironment(fn () => 'production');

    foreach ([null, '', '1', 'yes', 'on', 'TRUE', 'false'] as $invalidFlag) {
        if ($invalidFlag === null) {
            putenv('DEMO_DATA_SEEDING');
        } else {
            putenv("DEMO_DATA_SEEDING={$invalidFlag}");
        }

        expect(fn () => (new DemoDataSeeder())->run())
            ->toThrow(\RuntimeException::class);
    }

    expect(Faculty::where('code', 'DEMO-FASILKOM')->count())->toBe(0);
    expect(User::where('email', 'like', 'demo.%')->count())->toBe(0);
});

test('DemoDataSeeder aborts when a non-demo active academic period already exists', function () {
    AcademicPeriod::create([
        'code' => '20261',
        'name' => 'Semester Ganjil 2026/2027 Asli',
        'year' => 2026,
        'term' => 'ganjil',
        'starts_at' => '2026-09-01',
        'ends_at' => '2027-01-31',
        'status' => 'active',
    ]);

    putenv('DEMO_DATA_SEEDING=true');

    expect(fn () => (new DemoDataSeeder())->run())
        ->toThrow(\RuntimeException::class);

    expect(AcademicPeriod::where('code', 'DEMO-20261')->exists())->toBeFalse();
    expect(AcademicPeriod::where('code', '20261')->first()->status)->toBe('active');
});

test('DemoDataSeeder aborts when a demo email is already used by another account', function () {
    $adminRole = Role::firstOrCreate(['name' => 'superadmin']);
    $otherUser = User::create([
        'name' => 'Akun Asli',
        'email' => 'demo.student@academic.test',
        'password' => Hash::make('RealSecretPass!1'),
        'status' => 'active',
    ]);
    $otherUser->roles()->attach($adminRole->id);

    putenv('DEMO_DATA_SEEDING=true');

    expect(fn () => (new DemoDataSeeder())->run())
        ->toThrow(\RuntimeException::class);

    expect($otherUser->fresh()->roles()->pluck('name')->all())->toBe(['superadmin']);
    expect(Faculty::where('code', 'DEMO-FASILKOM')->exists())->toBeFalse();
});

test('DemoDataSeeder aborts when lecturer_number is already linked to a different user', function () {
    $lecturerRole = Role::firstOrCreate(['name' => 'lecturer']);
    $otherUser = User::create([
        'name' => 'Dosen Lain',
        'email' => 'dosen.lain@kampus.ac.id',
        'password' => Hash::make('RealSecretPass!2'),
        'status' => 'active',
    ]);
    $otherUser->roles()->attach($lecturerRole->id);

    Lecturer::create([
        'lecturer_number' => 'DEMO-LEC-001',
        'user_id' => $otherUser->id,
        'full_name' => 'Dosen Lain',
    ]);

    putenv('DEMO_DATA_SEEDING=true');

    expect(fn () => (new DemoDataSeeder())->run())
        ->toThrow(\RuntimeException::class);

    expect(User::where('email', 'demo.lecturer1@academic.test')->exists())->toBeFalse();
});

test('DemoDataSeeder aborts when student NIM is already linked to a different user', function () {
    $studentRole = Role::firstOrCreate(['name' => 'student']);
    $faculty = Faculty::create(['code' => 'REAL-FAK', 'name' => 'Fakultas Asli']);
    $program = Program::create([
        'faculty_id' => $faculty->id,
        'code' => 'REAL-IF',
        'name' => 'Informatika Asli',
        'degree' => 'S1',
        'max_credits_per_term' => 24,
    ]);

    $otherUser = User::create([
        'name' => 'Mahasiswa Asli',
        'email' => 'mhs.asli@kampus.ac.id',
        'password' => Hash::make('RealSecretPass!3'),
        'status' => 'active',
    ]);
    $otherUser->roles()->attach($studentRole->id);

    Student::create([
        'nim' => 'DEMO-2026001',
        'user_id' => $otherUser->id,
        'program_id' => $program->id,
        'full_name' => 'Mahasiswa Asli',
        'entry_year' => 2026,
        'current_semester' => 1,
        'academic_status' => 'active',
    ]);

    putenv('DEMO_DATA_SEEDING=true');

    expect(fn () => (new DemoDataSeeder())->run())
        ->toThrow(\RuntimeException::class);

    expect(User::where('email', 'demo.student@academic.test')->exists())->toBeFalse();
});

test('DemoDataSeeder seeds valid KRS, enrollment, grades, and role-scoped API access in production with DEMO_DATA_SEEDING=true', function () {
    $adminRole = Role::firstOrCreate(['name' => 'superadmin']);
    $existingAdmin = User::create([
        'name' => 'Production Admin',
        'email' => 'admin.prod@kampus.ac.id',
        'password' => Hash::make('SuperSecretProdKey!99'),
        'status' => 'active',
    ]);
    $existingAdmin->roles()->attach($adminRole->id);
    $originalAdminHash = $existingAdmin->password;

    app()->detectEnvironment(fn () => 'production');
    putenv('DEMO_DATA_SEEDING=true');

    (new DemoDataSeeder())->run();

    // Existing admin untouched
    $refreshedAdmin = User::where('email', 'admin.prod@kampus.ac.id')->first();
    expect($refreshedAdmin->password)->toBe($originalAdminHash);
    expect(User::whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->count())->toBe(1);

    // Master & accounts
    $activePeriod = AcademicPeriod::where('code', 'DEMO-20261')->first();
    $closedPeriod = AcademicPeriod::where('code', 'DEMO-20252')->first();
    $student = Student::where('nim', 'DEMO-2026001')->first();
    $lecturer1User = User::where('email', 'demo.lecturer1@academic.test')->first();
    $lecturer2User = User::where('email', 'demo.lecturer2@academic.test')->first();

    // Strong random passwords (never 'password123')
    expect(Hash::check('password123', $student->user->password))->toBeFalse();
    expect(Hash::check('password123', $lecturer1User->password))->toBeFalse();

    // KRS & enrollment: submitted in active period, approved + published grade in closed period
    $submittedKrs = Krs::where('student_id', $student->id)
        ->where('academic_period_id', $activePeriod->id)
        ->first();
    $approvedKrs = Krs::where('student_id', $student->id)
        ->where('academic_period_id', $closedPeriod->id)
        ->first();

    expect($submittedKrs->status)->toBe(Krs::STATUS_SUBMITTED)
        ->and($submittedKrs->krsItems()->count())->toBe(1);
    expect($approvedKrs->status)->toBe(Krs::STATUS_APPROVED)
        ->and($approvedKrs->krsItems()->count())->toBe(1);

    $closedClass = $approvedKrs->krsItems()->first()->courseClass;
    expect(Grade::where('student_id', $student->id)
        ->where('course_class_id', $closedClass->id)
        ->where('status', Grade::STATUS_PUBLISHED)
        ->exists())->toBeTrue();

    // Role-scoped API verification:
    // 1. Admin sees submitted KRS for review
    $this->actingAs($existingAdmin)
        ->getJson('/api/v1/admin/krs?status=submitted')
        ->assertOk()
        ->assertJsonCount(1, 'data.data');

    // 2. Lecturer 1 sees enrolled student in their closed class; Lecturer 2 cannot access Lecturer 1's class
    $this->actingAs($lecturer1User)
        ->getJson("/api/v1/lecturer/classes/{$closedClass->id}/grades")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', 'DEMO-2026001');

    $this->actingAs($lecturer2User)
        ->getJson("/api/v1/lecturer/classes/{$closedClass->id}/grades")
        ->assertStatus(403);

    // 3. Student sees published grade in KHS & summary; Admin/Lecturer get 403 on student grades
    $this->actingAs($student->user)
        ->getJson("/api/v1/grades?academic_period_id={$closedPeriod->id}")
        ->assertOk()
        ->assertJsonPath('data.grades.0.letter_value', 'A');

    $this->actingAs($student->user)
        ->getJson('/api/v1/grades/summary')
        ->assertOk()
        ->assertJsonPath('data.ipk', 4);

    $this->actingAs($existingAdmin)->getJson('/api/v1/grades')->assertStatus(403);
    $this->actingAs($lecturer1User)->getJson('/api/v1/grades')->assertStatus(403);
});

test('DemoDataSeeder is idempotent and does not duplicate records or overwrite passwords on re-run', function () {
    putenv('DEMO_DATA_SEEDING=true');

    (new DemoDataSeeder())->run();

    $studentPassBefore = User::where('email', 'demo.student@academic.test')->value('password');
    $countsBefore = [
        'users' => User::count(),
        'faculties' => Faculty::count(),
        'programs' => Program::count(),
        'periods' => AcademicPeriod::count(),
        'courses' => Course::count(),
        'lecturers' => Lecturer::count(),
        'rooms' => Room::count(),
        'classes' => CourseClass::count(),
        'schedules' => Schedule::count(),
        'students' => Student::count(),
        'krs' => Krs::count(),
        'grades' => Grade::count(),
        'invoices' => Invoice::count(),
    ];

    (new DemoDataSeeder())->run();

    expect(User::where('email', 'demo.student@academic.test')->value('password'))->toBe($studentPassBefore);
    expect([
        'users' => User::count(),
        'faculties' => Faculty::count(),
        'programs' => Program::count(),
        'periods' => AcademicPeriod::count(),
        'courses' => Course::count(),
        'lecturers' => Lecturer::count(),
        'rooms' => Room::count(),
        'classes' => CourseClass::count(),
        'schedules' => Schedule::count(),
        'students' => Student::count(),
        'krs' => Krs::count(),
        'grades' => Grade::count(),
        'invoices' => Invoice::count(),
    ])->toBe($countsBefore);
});
