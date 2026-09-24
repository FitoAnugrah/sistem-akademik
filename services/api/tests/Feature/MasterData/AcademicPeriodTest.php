<?php

use App\Models\AcademicPeriod;
use Illuminate\Database\QueryException;

test('academic period can be created with status and dates', function () {
    $period = AcademicPeriod::create([
        'code' => '20271',
        'name' => 'Semester Ganjil 2027/2028',
        'year' => 2027,
        'term' => 'ganjil',
        'starts_at' => '2027-09-01',
        'ends_at' => '2028-01-31',
        'status' => 'upcoming',
    ]);

    expect($period->id)->not->toBeNull()
        ->and($period->status)->toBe('upcoming')
        ->and($period->year)->toBe(2027)
        ->and($period->starts_at->format('Y-m-d'))->toBe('2027-09-01');
});

test('academic period code must be unique', function () {
    AcademicPeriod::create([
        'code' => '20281',
        'name' => 'Semester Ganjil 2028/2029',
        'year' => 2028,
        'term' => 'ganjil',
        'starts_at' => '2028-09-01',
        'ends_at' => '2029-01-31',
        'status' => 'upcoming',
    ]);

    expect(fn () => AcademicPeriod::create([
        'code' => '20281',
        'name' => 'Semester Ganjil 2028/2029 Duplikat',
        'year' => 2028,
        'term' => 'ganjil',
        'starts_at' => '2028-09-01',
        'ends_at' => '2029-01-31',
        'status' => 'upcoming',
    ]))->toThrow(QueryException::class);
});

test('academic period query scopes filter by status', function () {
    AcademicPeriod::create([
        'code' => '20241',
        'name' => '2024/2025 Ganjil',
        'year' => 2024,
        'term' => 'ganjil',
        'starts_at' => '2024-09-01',
        'ends_at' => '2025-01-31',
        'status' => 'closed',
    ]);

    AcademicPeriod::create([
        'code' => '20242',
        'name' => '2024/2025 Genap',
        'year' => 2024,
        'term' => 'genap',
        'starts_at' => '2025-02-01',
        'ends_at' => '2025-06-30',
        'status' => 'active',
    ]);

    expect(AcademicPeriod::active()->count())->toBeGreaterThanOrEqual(1)
        ->and(AcademicPeriod::closed()->count())->toBeGreaterThanOrEqual(1);
});
