<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserSeeder extends Seeder
{
    /**
     * Canonical development password for all seeded dev accounts.
     */
    public const DEV_PASSWORD = 'password123';

    /**
     * Run the database seeds.
     *
     * This seeder is dedicated strictly for local/development and testing environments
     * to facilitate manual UI and API verification across all system roles.
     * It is fully idempotent and safe to re-run.
     */
    public function run(): void
    {
        // Guard against execution in production environment
        if (app()->environment('production')) {
            $this->command?->warn('UserSeeder: Skipping development user seeding in production environment.');
            Log::warning('UserSeeder: Attempted to run development seeder in production environment. Aborted.');
            return;
        }

        // 1. Ensure prerequisite roles exist
        $roles = [
            'student' => Role::firstOrCreate(['name' => 'student']),
            'lecturer' => Role::firstOrCreate(['name' => 'lecturer']),
            'academic_admin' => Role::firstOrCreate(['name' => 'academic_admin']),
            'finance' => Role::firstOrCreate(['name' => 'finance']),
            'super_admin' => Role::firstOrCreate(['name' => 'super_admin']),
        ];

        // 2. Ensure study program exists for student linking
        $faculty = Faculty::firstOrCreate(
            ['code' => 'FASILKOM'],
            ['name' => 'Fakultas Ilmu Komputer']
        );

        $program = Program::firstOrCreate(
            ['code' => 'IF-S1'],
            [
                'faculty_id' => $faculty->id,
                'name' => 'Informatika',
                'degree' => 'S1',
                'max_credits_per_term' => 24,
            ]
        );

        $defaultPassword = Hash::make(self::DEV_PASSWORD);

        // 3. Student Development Account
        $studentUser = User::firstOrCreate(
            ['email' => 'student.dev@academic.test'],
            [
                'name' => 'Mahasiswa Development',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $studentUser->update([
            'name' => 'Mahasiswa Development',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $studentUser->roles()->syncWithoutDetaching([$roles['student']->id]);

        $student = Student::where('user_id', $studentUser->id)
            ->orWhere('nim', '2024099001')
            ->first();

        $studentData = [
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'nim' => '2024099001',
            'full_name' => 'Mahasiswa Development',
            'nik' => '3171019999990001',
            'gender' => 'L',
            'birth_date' => '2004-01-01',
            'phone' => '081234567899',
            'address' => 'Jl. Kampus Dev No. 1, Jakarta Selatan',
            'entry_year' => 2024,
            'current_semester' => 2,
            'academic_status' => Student::STATUS_ACTIVE,
        ];

        if ($student) {
            $student->update($studentData);
        } else {
            $student = Student::create($studentData);
        }

        // 4. Lecturer Development Account
        $lecturerUser = User::firstOrCreate(
            ['email' => 'lecturer.dev@academic.test'],
            [
                'name' => 'Dosen Development',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $lecturerUser->update([
            'name' => 'Dosen Development',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $lecturerUser->roles()->syncWithoutDetaching([$roles['lecturer']->id]);

        $lecturer = Lecturer::where('user_id', $lecturerUser->id)
            ->orWhere('lecturer_number', '198501012024011999')
            ->first();

        $lecturerData = [
            'user_id' => $lecturerUser->id,
            'lecturer_number' => '198501012024011999',
            'full_name' => 'Dr. Dosen Development, M.Kom.',
            'phone' => '081234567898',
        ];

        if ($lecturer) {
            $lecturer->update($lecturerData);
        } else {
            Lecturer::create($lecturerData);
        }

        // 5. Academic Admin Development Account
        $academicAdminUser = User::firstOrCreate(
            ['email' => 'academic_admin.dev@academic.test'],
            [
                'name' => 'Admin Akademik Development',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $academicAdminUser->update([
            'name' => 'Admin Akademik Development',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $academicAdminUser->roles()->syncWithoutDetaching([$roles['academic_admin']->id]);

        // Alias for convenience in manual UI testing
        $adminUser = User::firstOrCreate(
            ['email' => 'admin.dev@academic.test'],
            [
                'name' => 'Admin Akademik Dev (Alias)',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $adminUser->update([
            'name' => 'Admin Akademik Dev (Alias)',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $adminUser->roles()->syncWithoutDetaching([$roles['academic_admin']->id]);

        // 6. Finance Development Account
        $financeUser = User::firstOrCreate(
            ['email' => 'finance.dev@academic.test'],
            [
                'name' => 'Finance Development',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $financeUser->update([
            'name' => 'Finance Development',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $financeUser->roles()->syncWithoutDetaching([$roles['finance']->id]);

        // 7. Super Admin Development Account
        $superAdminUser = User::firstOrCreate(
            ['email' => 'super_admin.dev@academic.test'],
            [
                'name' => 'Super Admin Development',
                'password' => $defaultPassword,
                'status' => 'active',
            ]
        );
        $superAdminUser->update([
            'name' => 'Super Admin Development',
            'password' => $defaultPassword,
            'status' => 'active',
        ]);
        $superAdminUser->roles()->syncWithoutDetaching([$roles['super_admin']->id]);

        // 8. Seed Development Billing Records for student.dev
        $activePeriod = \App\Models\AcademicPeriod::active()->first();
        $previousPeriod = \App\Models\AcademicPeriod::where('status', '!=', 'active')->first();
        $student = $student ?? Student::where('user_id', $studentUser->id)->first();

        if ($student) {
            // 8.A Current Active Period Invoice (Issued - Belum Dibayar)
            $currentInvoice = \App\Models\Invoice::firstOrCreate(
                ['invoice_number' => 'INV/' . now()->format('Ym') . '/00001'],
                [
                    'student_id' => $student->id,
                'academic_period_id' => $activePeriod?->id,
                'issued_at' => now()->startOfMonth(),
                'due_at' => now()->addDays(20)->endOfDay(),
                'status' => \App\Models\Invoice::STATUS_ISSUED,
                'subtotal' => 5000000.00,
                'discount' => 0.00,
                'total' => 5000000.00,
                'paid_total' => 0.00,
                'currency' => 'IDR',
                'notes' => 'Tagihan UKT & Praktikum Semester Berjalan',
                'created_by' => $financeUser->id,
            ]
        );

        if ($currentInvoice->wasRecentlyCreated || $currentInvoice->items()->count() === 0) {
            $currentInvoice->items()->delete();
            $currentInvoice->items()->createMany([
                [
                    'code' => 'UKT',
                    'description' => 'Uang Kuliah Tunggal (UKT) Semester Berjalan',
                    'quantity' => 1,
                    'unit_price' => 4500000.00,
                    'total' => 4500000.00,
                ],
                [
                    'code' => 'LAB',
                    'description' => 'Biaya Praktikum Laboratorium Komputer',
                    'quantity' => 1,
                    'unit_price' => 500000.00,
                    'total' => 500000.00,
                ],
            ]);
        }

        // 8.B Previous Period Invoice (Settled - Lunas)
        $pastInvoice = \App\Models\Invoice::firstOrCreate(
            ['invoice_number' => 'INV/' . now()->subMonths(6)->format('Ym') . '/00001'],
            [
                'student_id' => $student->id,
                'academic_period_id' => $previousPeriod?->id,
                'issued_at' => now()->subMonths(6)->startOfMonth(),
                'due_at' => now()->subMonths(5)->endOfMonth(),
                'status' => \App\Models\Invoice::STATUS_PAID,
                'subtotal' => 4500000.00,
                'discount' => 0.00,
                'total' => 4500000.00,
                'paid_total' => 4500000.00,
                'paid_at' => now()->subMonths(5)->subDays(10),
                'currency' => 'IDR',
                'notes' => 'Tagihan UKT Semester Sebelumnya (Lunas)',
                'created_by' => $financeUser->id,
            ]
        );

        if ($pastInvoice->wasRecentlyCreated || $pastInvoice->items()->count() === 0) {
            $pastInvoice->items()->delete();
            $pastInvoice->items()->create([
                'code' => 'UKT',
                'description' => 'Uang Kuliah Tunggal (UKT) Semester Ganjil',
                'quantity' => 1,
                'unit_price' => 4500000.00,
                'total' => 4500000.00,
            ]);
        }
        }

        $this->command?->info('UserSeeder: Development accounts & billing data seeded successfully.');
    }
}
