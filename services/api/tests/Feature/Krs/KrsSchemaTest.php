<?php

use App\Models\AcademicPeriod;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('valid krs can be created in draft state', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create();

    $krs = Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_DRAFT,
    ]);

    expect($krs->exists)->toBeTrue()
        ->and($krs->id)->toBeString()
        ->and($krs->status)->toBe('draft')
        ->and($krs->submitted_at)->toBeNull()
        ->and($krs->approved_at)->toBeNull()
        ->and($krs->approved_by)->toBeNull();
});

test('duplicate krs for same student and academic period is prevented by unique constraint', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create();

    Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_DRAFT,
    ]);

    // Eloquent level
    expect(fn () => Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_DRAFT,
    ]))->toThrow(QueryException::class);

    // Raw DB level (bypassing Eloquent)
    expect(fn () => DB::table('krs')->insert([
        'id' => (string) Str::uuid(),
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => 'draft',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('krs allows only valid persisted statuses: draft, submitted, approved, rejected', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create();

    $krs = Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_DRAFT,
    ]);

    foreach ([Krs::STATUS_SUBMITTED, Krs::STATUS_APPROVED, Krs::STATUS_REJECTED, Krs::STATUS_DRAFT] as $validStatus) {
        $krs->status = $validStatus;
        $krs->save();
        expect($krs->fresh()->status)->toBe($validStatus);
    }
});

test('invalid krs status is rejected by both model hook and database constraint', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create();

    // Eloquent model hook rejects 'cancelled' and random strings
    expect(fn () => Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => 'cancelled',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => 'unknown_state',
    ]))->toThrow(InvalidArgumentException::class);

    // Raw DB level rejects invalid status via check constraint / trigger
    expect(fn () => DB::table('krs')->insert([
        'id' => (string) Str::uuid(),
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => 'cancelled',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('krs relationships function correctly', function () {
    $approver = User::factory()->create();
    $student = Student::factory()->create();
    $period = AcademicPeriod::factory()->create();

    $krs = Krs::create([
        'student_id' => $student->id,
        'academic_period_id' => $period->id,
        'status' => Krs::STATUS_APPROVED,
        'submitted_at' => now()->subHour(),
        'approved_at' => now(),
        'approved_by' => $approver->id,
    ]);

    // BelongsTo relationships
    expect($krs->student->id)->toBe($student->id)
        ->and($krs->academicPeriod->id)->toBe($period->id)
        ->and($krs->approvedBy->id)->toBe($approver->id);

    // Reverse relationships
    expect($student->krs->pluck('id'))->toContain($krs->id)
        ->and($period->krs->pluck('id'))->toContain($krs->id)
        ->and($approver->approvedKrs->pluck('id'))->toContain($krs->id);
});
