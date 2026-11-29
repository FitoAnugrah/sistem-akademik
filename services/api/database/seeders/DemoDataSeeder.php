<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Faculty;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed interconnected DEMO-* data for production verification without touching existing Admin accounts.
     *
     * Requires exact string DEMO_DATA_SEEDING=true when running in production environment.
     */
    public function run(): void
    {
        $rawFlag = getenv('DEMO_DATA_SEEDING');
        if ($rawFlag === false) {
            $rawFlag = $_ENV['DEMO_DATA_SEEDING'] ?? $_SERVER['DEMO_DATA_SEEDING'] ?? null;
        }
        $isExplicitlyApproved = $rawFlag === 'true';

        if (app()->environment('production') && !$isExplicitlyApproved) {
            throw new \RuntimeException(
                'DemoDataSeeder diblokir pada environment production. Set DEMO_DATA_SEEDING=true (string persis "true") untuk menjalankan.'
            );
        }

        $createdCredentials = [];

        DB::transaction(function () use (&$createdCredentials): void {
            // 1. Ensure canonical roles exist (never creates or modifies admin users)
            $lecturerRole = Role::firstOrCreate(['name' => 'lecturer']);
            $studentRole = Role::firstOrCreate(['name' => 'student']);
            $financeRole = Role::firstOrCreate(['name' => 'finance']);
            Role::firstOrCreate(['name' => 'superadmin']);

            // 2. Guard against conflicting active non-demo academic period
            $conflictingActivePeriod = AcademicPeriod::where('status', 'active')
                ->where('code', '!=', 'DEMO-20261')
                ->first();

            if ($conflictingActivePeriod) {
                throw new \RuntimeException(
                    "Sudah ada periode akademik active non-demo ({$conflictingActivePeriod->code}). DemoDataSeeder dibatalkan."
                );
            }

            // 3. Faculty & Study Programs
            $faculty = Faculty::firstOrCreate(
                ['code' => 'DEMO-FASILKOM'],
                ['name' => 'Fakultas Ilmu Komputer (Demo)']
            );

            $programIf = Program::firstOrCreate(
                ['code' => 'DEMO-IF-S1'],
                [
                    'faculty_id' => $faculty->id,
                    'name' => 'Informatika (Demo)',
                    'degree' => 'S1',
                    'max_credits_per_term' => 24,
                ]
            );

            Program::firstOrCreate(
                ['code' => 'DEMO-SI-S1'],
                [
                    'faculty_id' => $faculty->id,
                    'name' => 'Sistem Informasi (Demo)',
                    'degree' => 'S1',
                    'max_credits_per_term' => 24,
                ]
            );

            // 4. Academic Periods (aligned with November 2026)
            $closedPeriod = AcademicPeriod::firstOrCreate(
                ['code' => 'DEMO-20252'],
                [
                    'name' => 'Semester Genap 2025/2026 (Demo)',
                    'year' => 2025,
                    'term' => 'genap',
                    'starts_at' => '2026-02-01',
                    'ends_at' => '2026-06-30',
                    'status' => 'closed',
                ]
            );

            $activePeriod = AcademicPeriod::firstOrCreate(
                ['code' => 'DEMO-20261'],
                [
                    'name' => 'Semester Ganjil 2026/2027 (Demo)',
                    'year' => 2026,
                    'term' => 'ganjil',
                    'starts_at' => '2026-09-01',
                    'ends_at' => '2027-01-31',
                    'status' => 'active',
                ]
            );

            // 5. Courses & Prerequisite
            $alpro = Course::firstOrCreate(
                ['code' => 'DEMO-IF101'],
                [
                    'name' => 'Algoritma dan Pemrograman (Demo)',
                    'credits' => 4,
                    'description' => 'Data demo mata kuliah dasar pemrograman.',
                    'is_active' => true,
                ]
            );

            $strukdat = Course::firstOrCreate(
                ['code' => 'DEMO-IF102'],
                [
                    'name' => 'Struktur Data (Demo)',
                    'credits' => 3,
                    'description' => 'Data demo mata kuliah struktur data.',
                    'is_active' => true,
                ]
            );

            $basdat = Course::firstOrCreate(
                ['code' => 'DEMO-IF201'],
                [
                    'name' => 'Basis Data (Demo)',
                    'credits' => 3,
                    'description' => 'Data demo mata kuliah basis data relasional.',
                    'is_active' => true,
                ]
            );

            CoursePrerequisite::firstOrCreate(
                [
                    'course_id' => $strukdat->id,
                    'prerequisite_course_id' => $alpro->id,
                ],
                [
                    'minimum_grade' => 'C',
                ]
            );

            // 6. Three Dummy Lecturers & Login Accounts (with strict identity verification)
            $lecturersSpec = [
                [
                    'email' => 'demo.lecturer1@academic.test',
                    'name' => 'Dr. Budi Santoso (Demo)',
                    'number' => 'DEMO-LEC-001',
                    'phone' => '081200000001',
                ],
                [
                    'email' => 'demo.lecturer2@academic.test',
                    'name' => 'Dewi Lestari, M.T. (Demo)',
                    'number' => 'DEMO-LEC-002',
                    'phone' => '081200000002',
                ],
                [
                    'email' => 'demo.lecturer3@academic.test',
                    'name' => 'Ahmad Fauzi, Ph.D. (Demo)',
                    'number' => 'DEMO-LEC-003',
                    'phone' => '081200000003',
                ],
            ];

            $lecturers = [];
            foreach ($lecturersSpec as $spec) {
                [$user, $plainPassword] = $this->resolveOrCreateDummyUser(
                    email: $spec['email'],
                    name: $spec['name'],
                    role: $lecturerRole
                );
                if ($plainPassword !== null) {
                    $createdCredentials[] = ['role' => 'lecturer', 'email' => $spec['email'], 'password' => $plainPassword];
                }

                $lecturers[] = $this->resolveOrCreateLecturer(
                    user: $user,
                    lecturerNumber: $spec['number'],
                    fullName: $spec['name'],
                    phone: $spec['phone']
                );
            }

            // 7. Rooms
            $lab301 = Room::firstOrCreate(
                ['code' => 'DEMO-LAB-301'],
                [
                    'name' => 'Lab RPL (Demo)',
                    'building' => 'Gedung Demo Lt. 3',
                    'capacity' => 35,
                ]
            );

            $lab302 = Room::firstOrCreate(
                ['code' => 'DEMO-LAB-302'],
                [
                    'name' => 'Lab Basis Data (Demo)',
                    'building' => 'Gedung Demo Lt. 3',
                    'capacity' => 35,
                ]
            );

            $rk201 = Room::firstOrCreate(
                ['code' => 'DEMO-RK-201'],
                [
                    'name' => 'Ruang Kuliah 201 (Demo)',
                    'building' => 'Gedung Demo Lt. 2',
                    'capacity' => 50,
                ]
            );

            // 8. Course Classes & Schedules
            // 8a. Closed period class (for official enrollment + published grade)
            $closedAlproClass = CourseClass::firstOrCreate(
                [
                    'course_id' => $alpro->id,
                    'academic_period_id' => $closedPeriod->id,
                    'class_code' => 'A',
                ],
                [
                    'lecturer_id' => $lecturers[0]->id,
                    'capacity' => 35,
                    'enrolled_count' => 1,
                    'reserved_count' => 0,
                    'status' => 'open',
                ]
            );

            // 8b. Active period classes (DEMO-20261)
            $classAlpro = CourseClass::firstOrCreate(
                [
                    'course_id' => $alpro->id,
                    'academic_period_id' => $activePeriod->id,
                    'class_code' => 'A',
                ],
                [
                    'lecturer_id' => $lecturers[0]->id,
                    'capacity' => 35,
                    'enrolled_count' => 0,
                    'reserved_count' => 0,
                    'status' => 'open',
                ]
            );

            $classStrukdat = CourseClass::firstOrCreate(
                [
                    'course_id' => $strukdat->id,
                    'academic_period_id' => $activePeriod->id,
                    'class_code' => 'A',
                ],
                [
                    'lecturer_id' => $lecturers[1]->id,
                    'capacity' => 35,
                    'enrolled_count' => 0,
                    'reserved_count' => 1,
                    'status' => 'open',
                ]
            );

            $classBasdat = CourseClass::firstOrCreate(
                [
                    'course_id' => $basdat->id,
                    'academic_period_id' => $activePeriod->id,
                    'class_code' => 'A',
                ],
                [
                    'lecturer_id' => $lecturers[2]->id,
                    'capacity' => 50,
                    'enrolled_count' => 0,
                    'reserved_count' => 0,
                    'status' => 'open',
                ]
            );

            Schedule::firstOrCreate(
                [
                    'course_class_id' => $classAlpro->id,
                    'room_id' => $lab301->id,
                    'day_of_week' => 1,
                ],
                [
                    'starts_at' => '08:00:00',
                    'ends_at' => '11:20:00',
                ]
            );

            Schedule::firstOrCreate(
                [
                    'course_class_id' => $classStrukdat->id,
                    'room_id' => $lab302->id,
                    'day_of_week' => 2,
                ],
                [
                    'starts_at' => '10:00:00',
                    'ends_at' => '12:30:00',
                ]
            );

            Schedule::firstOrCreate(
                [
                    'course_class_id' => $classBasdat->id,
                    'room_id' => $rk201->id,
                    'day_of_week' => 3,
                ],
                [
                    'starts_at' => '13:00:00',
                    'ends_at' => '15:30:00',
                ]
            );

            // 9. One Dummy Student & Login Account (with strict identity verification)
            [$studentUser, $studentPlainPassword] = $this->resolveOrCreateDummyUser(
                email: 'demo.student@academic.test',
                name: 'Mahasiswa Demo',
                role: $studentRole
            );
            if ($studentPlainPassword !== null) {
                $createdCredentials[] = ['role' => 'student', 'email' => 'demo.student@academic.test', 'password' => $studentPlainPassword];
            }

            $student = $this->resolveOrCreateStudent(
                user: $studentUser,
                program: $programIf,
                nim: 'DEMO-2026001',
                fullName: 'Mahasiswa Demo'
            );

            // 10. KRS, Enrollment, and Published Grade (business-rule compliant)
            // 10a. Closed period: Approved KRS + Published Grade (satisfies IF101 prerequisite)
            $approvedKrs = Krs::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $closedPeriod->id,
                ],
                [
                    'status' => Krs::STATUS_APPROVED,
                    'submitted_at' => '2026-02-05 09:00:00',
                    'approved_at' => '2026-02-06 10:00:00',
                    'approved_by' => null,
                ]
            );

            KrsItem::firstOrCreate(
                [
                    'krs_id' => $approvedKrs->id,
                    'course_class_id' => $closedAlproClass->id,
                ],
                [
                    'credits_snapshot' => $alpro->credits,
                ]
            );

            Grade::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'course_class_id' => $closedAlproClass->id,
                ],
                [
                    'numeric_value' => 88.00,
                    'letter_value' => 'A',
                    'grade_point' => 4.00,
                    'status' => Grade::STATUS_PUBLISHED,
                    'published_at' => '2026-06-25 14:00:00',
                    'published_by' => $lecturers[0]->user_id,
                ]
            );

            // 10b. Active period: Submitted KRS for Admin review
            $submittedKrs = Krs::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $activePeriod->id,
                ],
                [
                    'status' => Krs::STATUS_SUBMITTED,
                    'submitted_at' => '2026-11-10 09:00:00',
                ]
            );

            KrsItem::firstOrCreate(
                [
                    'krs_id' => $submittedKrs->id,
                    'course_class_id' => $classStrukdat->id,
                ],
                [
                    'credits_snapshot' => $strukdat->credits,
                ]
            );

            // 11. One Dummy Finance Account (with strict identity verification)
            [$financeUser, $financePlainPassword] = $this->resolveOrCreateDummyUser(
                email: 'demo.finance@academic.test',
                name: 'Finance Demo',
                role: $financeRole
            );
            if ($financePlainPassword !== null) {
                $createdCredentials[] = ['role' => 'finance', 'email' => 'demo.finance@academic.test', 'password' => $financePlainPassword];
            }

            // 12. Dummy Invoices (Issued/Unpaid & Paid — no fake gateway transactions)
            $unpaidInvoice = Invoice::firstOrCreate(
                ['invoice_number' => 'DEMO-INV-202611-001'],
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $activePeriod->id,
                    'issued_at' => '2026-11-01 08:00:00',
                    'due_at' => '2026-12-15 23:59:59',
                    'status' => Invoice::STATUS_ISSUED,
                    'subtotal' => 5000000.00,
                    'discount' => 0.00,
                    'total' => 5000000.00,
                    'paid_total' => 0.00,
                    'currency' => 'IDR',
                    'notes' => 'Tagihan Demo UKT & Praktikum Semester Ganjil 2026/2027',
                    'created_by' => $financeUser->id,
                ]
            );

            if ($unpaidInvoice->wasRecentlyCreated || $unpaidInvoice->items()->count() === 0) {
                $unpaidInvoice->items()->createMany([
                    [
                        'code' => 'DEMO-UKT',
                        'description' => 'UKT Semester Ganjil 2026/2027 (Demo)',
                        'quantity' => 1,
                        'unit_price' => 4500000.00,
                        'total' => 4500000.00,
                    ],
                    [
                        'code' => 'DEMO-LAB',
                        'description' => 'Biaya Praktikum Laboratorium (Demo)',
                        'quantity' => 1,
                        'unit_price' => 500000.00,
                        'total' => 500000.00,
                    ],
                ]);
            }

            $paidInvoice = Invoice::firstOrCreate(
                ['invoice_number' => 'DEMO-INV-20252-001'],
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $closedPeriod->id,
                    'issued_at' => '2026-02-01 08:00:00',
                    'due_at' => '2026-02-28 23:59:59',
                    'status' => Invoice::STATUS_PAID,
                    'subtotal' => 4500000.00,
                    'discount' => 0.00,
                    'total' => 4500000.00,
                    'paid_total' => 4500000.00,
                    'paid_at' => '2026-02-15 10:00:00',
                    'currency' => 'IDR',
                    'notes' => 'Tagihan Demo UKT Semester Genap 2025/2026 (Lunas)',
                    'created_by' => $financeUser->id,
                ]
            );

            if ($paidInvoice->wasRecentlyCreated || $paidInvoice->items()->count() === 0) {
                $paidInvoice->items()->create([
                    'code' => 'DEMO-UKT',
                    'description' => 'UKT Semester Genap 2025/2026 (Demo)',
                    'quantity' => 1,
                    'unit_price' => 4500000.00,
                    'total' => 4500000.00,
                ]);
            }
        });

        // Print newly generated credentials ONCE to terminal stdout (never logged or stored in plaintext)
        if ($this->command) {
            $this->command->info('DemoDataSeeder: Data dummy DEMO-* berhasil diproses.');
            if (count($createdCredentials) > 0) {
                $this->command->warn('=== KREDENSIAL AKUN DEMO (TAMPIL SATU KALI — SIMPAN SECARA AMAN) ===');
                foreach ($createdCredentials as $cred) {
                    $this->command->line(sprintf(
                        '[%s] %s | password: %s',
                        strtoupper($cred['role']),
                        $cred['email'],
                        $cred['password']
                    ));
                }
            } else {
                $this->command->line('Semua akun demo sudah ada sebelumnya; password existing tidak diubah.');
            }
        }
    }

    /**
     * Resolve an existing dummy user after strict identity verification, or create a new one.
     *
     * @return array{0: User, 1: string|null}
     */
    private function resolveOrCreateDummyUser(string $email, string $name, Role $role): array
    {
        $existing = User::with('roles')->where('email', $email)->first();

        if ($existing) {
            $hasExactRole = $existing->hasRole($role->name) && $existing->roles->count() === 1;
            if ($existing->name !== $name || $existing->status !== 'active' || !$hasExactRole) {
                throw new \RuntimeException(
                    "Konflik identitas akun demo untuk email '{$email}'. Akun existing tidak sesuai dan tidak diubah."
                );
            }

            return [$existing, null];
        }

        $plainPassword = Str::password(20);
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'status' => 'active',
        ]);
        $user->roles()->sync([$role->id]);

        return [$user, $plainPassword];
    }

    /**
     * Resolve or create a Lecturer profile, verifying both lecturer_number and user_id ownership.
     */
    private function resolveOrCreateLecturer(User $user, string $lecturerNumber, string $fullName, string $phone): Lecturer
    {
        $byNumber = Lecturer::where('lecturer_number', $lecturerNumber)->first();
        $byUser = Lecturer::where('user_id', $user->id)->first();

        if ($byNumber && $byNumber->user_id !== $user->id) {
            throw new \RuntimeException(
                "Konflik profil dosen: lecturer_number '{$lecturerNumber}' sudah terhubung ke user lain."
            );
        }

        if ($byUser && $byUser->lecturer_number !== $lecturerNumber) {
            throw new \RuntimeException(
                "Konflik profil dosen: user '{$user->email}' sudah terhubung ke lecturer_number '{$byUser->lecturer_number}'."
            );
        }

        if ($byNumber) {
            return $byNumber;
        }

        return Lecturer::create([
            'lecturer_number' => $lecturerNumber,
            'user_id' => $user->id,
            'full_name' => $fullName,
            'phone' => $phone,
        ]);
    }

    /**
     * Resolve or create a Student profile, verifying both nim and user_id ownership.
     */
    private function resolveOrCreateStudent(User $user, Program $program, string $nim, string $fullName): Student
    {
        $byNim = Student::where('nim', $nim)->first();
        $byUser = Student::where('user_id', $user->id)->first();

        if ($byNim && $byNim->user_id !== $user->id) {
            throw new \RuntimeException(
                "Konflik profil mahasiswa: NIM '{$nim}' sudah terhubung ke user lain."
            );
        }

        if ($byUser && $byUser->nim !== $nim) {
            throw new \RuntimeException(
                "Konflik profil mahasiswa: user '{$user->email}' sudah terhubung ke NIM '{$byUser->nim}'."
            );
        }

        if ($byNim) {
            return $byNim;
        }

        return Student::create([
            'nim' => $nim,
            'user_id' => $user->id,
            'program_id' => $program->id,
            'full_name' => $fullName,
            'nik' => 'DEMO-NIK-0000001',
            'gender' => 'L',
            'birth_date' => '2005-03-15',
            'phone' => '081200000099',
            'address' => 'Jl. Demo Akademik No. 1',
            'entry_year' => 2026,
            'current_semester' => 1,
            'academic_status' => Student::STATUS_ACTIVE,
        ]);
    }
}
