<?php

use App\Models\Faculty;
use App\Models\Program;
use Illuminate\Database\QueryException;

test('faculty can be created and has programs relationship', function () {
    $faculty = Faculty::create([
        'code' => 'FTIK',
        'name' => 'Fakultas Teknologi Informasi dan Komunikasi',
    ]);

    expect($faculty->id)->not->toBeNull()
        ->and($faculty->code)->toBe('FTIK');

    $program = Program::create([
        'faculty_id' => $faculty->id,
        'code' => 'TI-S1',
        'name' => 'Teknologi Informasi',
        'degree' => 'S1',
        'max_credits_per_term' => 24,
    ]);

    expect($faculty->programs)->toHaveCount(1)
        ->and($faculty->programs->first()->name)->toBe('Teknologi Informasi');
});

test('faculty code must be unique', function () {
    Faculty::create([
        'code' => 'FASILKOM-TEST',
        'name' => 'Fakultas Ilmu Komputer',
    ]);

    expect(fn () => Faculty::create([
        'code' => 'FASILKOM-TEST',
        'name' => 'Fakultas Ilmu Komputer Duplikat',
    ]))->toThrow(QueryException::class);
});
