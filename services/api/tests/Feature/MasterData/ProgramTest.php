<?php

use App\Models\Faculty;
use App\Models\Program;
use Illuminate\Database\QueryException;

test('program belongs to faculty', function () {
    $faculty = Faculty::create([
        'code' => 'FT-TEST',
        'name' => 'Fakultas Teknik',
    ]);

    $program = Program::create([
        'faculty_id' => $faculty->id,
        'code' => 'TE-S1',
        'name' => 'Teknik Elektro',
        'degree' => 'S1',
        'max_credits_per_term' => 24,
    ]);

    expect($program->faculty)->not->toBeNull()
        ->and($program->faculty->code)->toBe('FT-TEST')
        ->and($program->max_credits_per_term)->toBe(24);
});

test('program code must be unique', function () {
    $faculty = Faculty::create([
        'code' => 'FIK-UNIQUE',
        'name' => 'Fakultas Ilmu Keolahragaan',
    ]);

    Program::create([
        'faculty_id' => $faculty->id,
        'code' => 'PJKR-S1',
        'name' => 'Pendidikan Jasmani',
        'degree' => 'S1',
        'max_credits_per_term' => 24,
    ]);

    expect(fn () => Program::create([
        'faculty_id' => $faculty->id,
        'code' => 'PJKR-S1',
        'name' => 'Pendidikan Jasmani Duplikat',
        'degree' => 'S1',
        'max_credits_per_term' => 24,
    ]))->toThrow(QueryException::class);
});
