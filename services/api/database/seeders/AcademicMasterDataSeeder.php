<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use Illuminate\Support\Carbon;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicMasterDataSeeder extends Seeder
{
    /**
     * Run the academic master data seeds with realistic, fictional data.
     */
    public function run(): void
    {
        // 1. Faculties
        $fasilkom = Faculty::firstOrCreate(
            ['code' => 'FASILKOM'],
            ['name' => 'Fakultas Ilmu Komputer']
        );

        $feb = Faculty::firstOrCreate(
            ['code' => 'FEB'],
            ['name' => 'Fakultas Ekonomi dan Bisnis']
        );

        // 2. Programs
        $informatika = Program::firstOrCreate(
            ['code' => 'IF-S1'],
            [
                'faculty_id' => $fasilkom->id,
                'name' => 'Informatika',
                'degree' => 'S1',
                'max_credits_per_term' => 24,
            ]
        );

        $sistemInformasi = Program::firstOrCreate(
            ['code' => 'SI-S1'],
            [
                'faculty_id' => $fasilkom->id,
                'name' => 'Sistem Informasi',
                'degree' => 'S1',
                'max_credits_per_term' => 24,
            ]
        );

        Program::firstOrCreate(
            ['code' => 'MN-S1'],
            [
                'faculty_id' => $feb->id,
                'name' => 'Manajemen',
                'degree' => 'S1',
                'max_credits_per_term' => 24,
            ]
        );

        // 3. Academic Periods
        // NOTE: Relative dates ensure periods remain valid whenever the seeder runs.
        // Period 20251 uses fixed historical dates (it is 'closed', so date precision is irrelevant).
        AcademicPeriod::firstOrCreate(
            ['code' => '20251'],
            [
                'name' => 'Semester Ganjil 2025/2026',
                'year' => 2025,
                'term' => 'ganjil',
                'starts_at' => '2025-09-01',
                'ends_at' => '2026-01-31',
                'status' => 'closed',
            ]
        );

        // Active period: window runs from 30 days ago to 365 days from now.
        // On subsequent seeder runs (firstOrCreate), dates are NOT re-applied because the
        // record already exists. Use `php artisan academic:extend-active-period` to update
        // an already-created active period without touching student/KRS/grade data.
        $activePeriod = AcademicPeriod::firstOrCreate(
            ['code' => '20252'],
            [
                'name' => 'Semester Genap 2025/2026',
                'year' => 2025,
                'term' => 'genap',
                'starts_at' => Carbon::now()->subDays(30)->toDateString(),
                'ends_at' => Carbon::now()->addDays(365)->toDateString(),
                'status' => 'active',
            ]
        );

        AcademicPeriod::firstOrCreate(
            ['code' => '20261'],
            [
                'name' => 'Semester Ganjil 2026/2027',
                'year' => 2026,
                'term' => 'ganjil',
                'starts_at' => Carbon::now()->addDays(366)->toDateString(),
                'ends_at' => Carbon::now()->addDays(730)->toDateString(),
                'status' => 'upcoming',
            ]
        );

        // 4. Courses
        $alpro = Course::firstOrCreate(
            ['code' => 'IF101'],
            [
                'name' => 'Algoritma dan Pemrograman',
                'credits' => 4,
                'description' => 'Konsep dasar algoritma, tipe data, struktur kontrol alur, dan modularitas.',
                'is_active' => true,
            ]
        );

        $strukdat = Course::firstOrCreate(
            ['code' => 'IF102'],
            [
                'name' => 'Struktur Data',
                'credits' => 3,
                'description' => 'Representasi data abstrak, linked list, tree, graph, serta algoritma sorting & searching.',
                'is_active' => true,
            ]
        );

        $basdat = Course::firstOrCreate(
            ['code' => 'IF201'],
            [
                'name' => 'Basis Data',
                'credits' => 3,
                'description' => 'Model data relasional, perancangan ERD, normalisasi, dan implementasi SQL.',
                'is_active' => true,
            ]
        );

        $rpl = Course::firstOrCreate(
            ['code' => 'IF202'],
            [
                'name' => 'Rekayasa Perangkat Lunak',
                'credits' => 3,
                'description' => 'Metodologi rekayasa sistem, pemodelan berorientasi objek, agile development, dan QA.',
                'is_active' => true,
            ]
        );

        $jarkom = Course::firstOrCreate(
            ['code' => 'IF301'],
            [
                'name' => 'Jaringan Komputer',
                'credits' => 3,
                'description' => 'Arsitektur komunikasi data, model TCP/IP, subnetting, dan keamanan jaringan.',
                'is_active' => true,
            ]
        );

        // 5. Course Prerequisites
        // IF102 (Struktur Data) requires IF101 (Alpro)
        CoursePrerequisite::firstOrCreate(
            [
                'course_id' => $strukdat->id,
                'prerequisite_course_id' => $alpro->id,
            ],
            ['minimum_grade' => 'C']
        );

        // IF202 (RPL) requires IF102 (Struktur Data) and IF201 (Basis Data)
        CoursePrerequisite::firstOrCreate(
            [
                'course_id' => $rpl->id,
                'prerequisite_course_id' => $strukdat->id,
            ],
            ['minimum_grade' => 'C']
        );

        CoursePrerequisite::firstOrCreate(
            [
                'course_id' => $rpl->id,
                'prerequisite_course_id' => $basdat->id,
            ],
            ['minimum_grade' => 'C']
        );

        // 6. Lecturers & Associated Users
        $lecturerRole = Role::firstOrCreate(['name' => 'lecturer']);

        $userBudi = User::firstOrCreate(
            ['email' => 'dosen.budi@academic.test'],
            [
                'name' => 'Dr. Budi Santoso, M.Kom.',
                'password' => Hash::make('password123'),
                'status' => 'active',
            ]
        );
        $userBudi->roles()->syncWithoutDetaching([$lecturerRole->id]);

        $lecturerBudi = Lecturer::firstOrCreate(
            ['lecturer_number' => '198501012010121001'],
            [
                'user_id' => $userBudi->id,
                'full_name' => 'Dr. Budi Santoso, M.Kom.',
                'phone' => '081234567801',
            ]
        );

        $userDewi = User::firstOrCreate(
            ['email' => 'dosen.dewi@academic.test'],
            [
                'name' => 'Dewi Lestari, S.Kom., M.T.',
                'password' => Hash::make('password123'),
                'status' => 'active',
            ]
        );
        $userDewi->roles()->syncWithoutDetaching([$lecturerRole->id]);

        $lecturerDewi = Lecturer::firstOrCreate(
            ['lecturer_number' => '198805152014042002'],
            [
                'user_id' => $userDewi->id,
                'full_name' => 'Dewi Lestari, S.Kom., M.T.',
                'phone' => '081234567802',
            ]
        );

        $userAhmad = User::firstOrCreate(
            ['email' => 'dosen.ahmad@academic.test'],
            [
                'name' => 'Ahmad Fauzi, Ph.D.',
                'password' => Hash::make('password123'),
                'status' => 'active',
            ]
        );
        $userAhmad->roles()->syncWithoutDetaching([$lecturerRole->id]);

        $lecturerAhmad = Lecturer::firstOrCreate(
            ['lecturer_number' => '197903202005011003'],
            [
                'user_id' => $userAhmad->id,
                'full_name' => 'Ahmad Fauzi, Ph.D.',
                'phone' => '081234567803',
            ]
        );

        // 7. Rooms
        $lab301 = Room::firstOrCreate(
            ['code' => 'LAB-301'],
            [
                'name' => 'Laboratorium Rekayasa Perangkat Lunak',
                'building' => 'Gedung FASILKOM Lt. 3',
                'capacity' => 35,
            ]
        );

        $lab302 = Room::firstOrCreate(
            ['code' => 'LAB-302'],
            [
                'name' => 'Laboratorium Jaringan & Basis Data',
                'building' => 'Gedung FASILKOM Lt. 3',
                'capacity' => 35,
            ]
        );

        $rk201 = Room::firstOrCreate(
            ['code' => 'RK-201'],
            [
                'name' => 'Ruang Kuliah Teori A',
                'building' => 'Gedung Kuliah Bersama Lt. 2',
                'capacity' => 50,
            ]
        );

        // 8. Course Classes (linked to active academic period)
        $classAlproA = CourseClass::firstOrCreate(
            [
                'course_id' => $alpro->id,
                'academic_period_id' => $activePeriod->id,
                'class_code' => 'A',
            ],
            [
                'lecturer_id' => $lecturerBudi->id,
                'capacity' => 35,
                'enrolled_count' => 0,
                'status' => 'open',
            ]
        );

        $classStrukdatA = CourseClass::firstOrCreate(
            [
                'course_id' => $strukdat->id,
                'academic_period_id' => $activePeriod->id,
                'class_code' => 'A',
            ],
            [
                'lecturer_id' => $lecturerDewi->id,
                'capacity' => 35,
                'enrolled_count' => 0,
                'status' => 'open',
            ]
        );

        $classBasdatA = CourseClass::firstOrCreate(
            [
                'course_id' => $basdat->id,
                'academic_period_id' => $activePeriod->id,
                'class_code' => 'A',
            ],
            [
                'lecturer_id' => $lecturerAhmad->id,
                'capacity' => 35,
                'enrolled_count' => 0,
                'status' => 'open',
            ]
        );

        // 9. Schedules
        Schedule::firstOrCreate(
            [
                'course_class_id' => $classAlproA->id,
                'room_id' => $lab301->id,
                'day_of_week' => 1, // Senin
            ],
            [
                'starts_at' => '08:00:00',
                'ends_at' => '11:20:00',
            ]
        );

        Schedule::firstOrCreate(
            [
                'course_class_id' => $classStrukdatA->id,
                'room_id' => $lab302->id,
                'day_of_week' => 2, // Selasa
            ],
            [
                'starts_at' => '10:00:00',
                'ends_at' => '12:30:00',
            ]
        );

        Schedule::firstOrCreate(
            [
                'course_class_id' => $classBasdatA->id,
                'room_id' => $rk201->id,
                'day_of_week' => 3, // Rabu
            ],
            [
                'starts_at' => '13:00:00',
                'ends_at' => '15:30:00',
            ]
        );

        // 10. Student & User
        $studentRole = Role::firstOrCreate(['name' => 'student']);

        $userStudent = User::firstOrCreate(
            ['email' => 'mahasiswa@academic.test'],
            [
                'name' => 'Ahmad Pratama',
                'password' => Hash::make('password123'),
                'status' => 'active',
            ]
        );
        $userStudent->roles()->syncWithoutDetaching([$studentRole->id]);

        Student::firstOrCreate(
            ['nim' => '2024001001'],
            [
                'user_id' => $userStudent->id,
                'program_id' => $informatika->id,
                'full_name' => 'Ahmad Pratama',
                'nik' => '3171012345670001',
                'gender' => 'L',
                'birth_date' => '2004-05-12',
                'phone' => '081234567890',
                'address' => 'Jl. Mahasiswa No. 10, Jakarta Selatan',
                'entry_year' => 2024,
                'current_semester' => 2,
                'academic_status' => 'active',
            ]
        );
    }
}
