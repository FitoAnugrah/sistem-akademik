<?php

use App\Services\Academic\GradeScaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->scale = app(GradeScaleService::class);
});

// ─────────────────────────────────────────────────────────────────────────────
// resolveFromLetter — all 9 confirmed grade letters
// ─────────────────────────────────────────────────────────────────────────────

test('resolveFromLetter returns correct grade_point for A (4.00)', function () {
    $result = $this->scale->resolveFromLetter('A');
    expect($result['letter_value'])->toBe('A')
        ->and($result['grade_point'])->toBe(4.00);
});

test('resolveFromLetter returns correct grade_point for A- (3.75)', function () {
    $result = $this->scale->resolveFromLetter('A-');
    expect($result['letter_value'])->toBe('A-')
        ->and($result['grade_point'])->toBe(3.75);
});

test('resolveFromLetter returns correct grade_point for B+ (3.50)', function () {
    $result = $this->scale->resolveFromLetter('B+');
    expect($result['letter_value'])->toBe('B+')
        ->and($result['grade_point'])->toBe(3.50);
});

test('resolveFromLetter returns correct grade_point for B (3.00)', function () {
    $result = $this->scale->resolveFromLetter('B');
    expect($result['letter_value'])->toBe('B')
        ->and($result['grade_point'])->toBe(3.00);
});

test('resolveFromLetter returns correct grade_point for B- (2.75)', function () {
    $result = $this->scale->resolveFromLetter('B-');
    expect($result['letter_value'])->toBe('B-')
        ->and($result['grade_point'])->toBe(2.75);
});

test('resolveFromLetter returns correct grade_point for C+ (2.50)', function () {
    $result = $this->scale->resolveFromLetter('C+');
    expect($result['letter_value'])->toBe('C+')
        ->and($result['grade_point'])->toBe(2.50);
});

test('resolveFromLetter returns correct grade_point for C (2.00)', function () {
    $result = $this->scale->resolveFromLetter('C');
    expect($result['letter_value'])->toBe('C')
        ->and($result['grade_point'])->toBe(2.00);
});

test('resolveFromLetter returns correct grade_point for D (1.00)', function () {
    $result = $this->scale->resolveFromLetter('D');
    expect($result['letter_value'])->toBe('D')
        ->and($result['grade_point'])->toBe(1.00);
});

test('resolveFromLetter returns correct grade_point for E (0.00)', function () {
    $result = $this->scale->resolveFromLetter('E');
    expect($result['letter_value'])->toBe('E')
        ->and($result['grade_point'])->toBe(0.00);
});

test('resolveFromLetter is case-insensitive', function () {
    expect($this->scale->resolveFromLetter('a')['letter_value'])->toBe('A');
    expect($this->scale->resolveFromLetter('b')['letter_value'])->toBe('B');
    expect($this->scale->resolveFromLetter('e')['letter_value'])->toBe('E');
});

test('resolveFromLetter throws InvalidArgumentException for invalid letter', function () {
    expect(fn () => $this->scale->resolveFromLetter('F'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $this->scale->resolveFromLetter('S'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $this->scale->resolveFromLetter(''))->toThrow(InvalidArgumentException::class);
});

// ─────────────────────────────────────────────────────────────────────────────
// resolveFromNumeric — confirmed boundary values
// ─────────────────────────────────────────────────────────────────────────────

test('resolveFromNumeric: 100.00 → A', function () {
    $r = $this->scale->resolveFromNumeric(100.00);
    expect($r['letter_value'])->toBe('A')->and($r['grade_point'])->toBe(4.00);
});

test('resolveFromNumeric: 85.00 → A', function () {
    $r = $this->scale->resolveFromNumeric(85.00);
    expect($r['letter_value'])->toBe('A')->and($r['grade_point'])->toBe(4.00);
});

test('resolveFromNumeric: 84.99 → A-', function () {
    $r = $this->scale->resolveFromNumeric(84.99);
    expect($r['letter_value'])->toBe('A-')->and($r['grade_point'])->toBe(3.75);
});

test('resolveFromNumeric: 80.00 → A-', function () {
    $r = $this->scale->resolveFromNumeric(80.00);
    expect($r['letter_value'])->toBe('A-')->and($r['grade_point'])->toBe(3.75);
});

test('resolveFromNumeric: 79.99 → B+', function () {
    $r = $this->scale->resolveFromNumeric(79.99);
    expect($r['letter_value'])->toBe('B+')->and($r['grade_point'])->toBe(3.50);
});

test('resolveFromNumeric: 75.00 → B+', function () {
    $r = $this->scale->resolveFromNumeric(75.00);
    expect($r['letter_value'])->toBe('B+')->and($r['grade_point'])->toBe(3.50);
});

test('resolveFromNumeric: 74.99 → B', function () {
    $r = $this->scale->resolveFromNumeric(74.99);
    expect($r['letter_value'])->toBe('B')->and($r['grade_point'])->toBe(3.00);
});

test('resolveFromNumeric: 70.00 → B', function () {
    $r = $this->scale->resolveFromNumeric(70.00);
    expect($r['letter_value'])->toBe('B')->and($r['grade_point'])->toBe(3.00);
});

test('resolveFromNumeric: 69.99 → B-', function () {
    $r = $this->scale->resolveFromNumeric(69.99);
    expect($r['letter_value'])->toBe('B-')->and($r['grade_point'])->toBe(2.75);
});

test('resolveFromNumeric: 65.00 → B-', function () {
    $r = $this->scale->resolveFromNumeric(65.00);
    expect($r['letter_value'])->toBe('B-')->and($r['grade_point'])->toBe(2.75);
});

test('resolveFromNumeric: 64.99 → C+', function () {
    $r = $this->scale->resolveFromNumeric(64.99);
    expect($r['letter_value'])->toBe('C+')->and($r['grade_point'])->toBe(2.50);
});

test('resolveFromNumeric: 60.00 → C+', function () {
    $r = $this->scale->resolveFromNumeric(60.00);
    expect($r['letter_value'])->toBe('C+')->and($r['grade_point'])->toBe(2.50);
});

test('resolveFromNumeric: 59.99 → C', function () {
    $r = $this->scale->resolveFromNumeric(59.99);
    expect($r['letter_value'])->toBe('C')->and($r['grade_point'])->toBe(2.00);
});

test('resolveFromNumeric: 55.00 → C', function () {
    $r = $this->scale->resolveFromNumeric(55.00);
    expect($r['letter_value'])->toBe('C')->and($r['grade_point'])->toBe(2.00);
});

test('resolveFromNumeric: 54.99 → D', function () {
    $r = $this->scale->resolveFromNumeric(54.99);
    expect($r['letter_value'])->toBe('D')->and($r['grade_point'])->toBe(1.00);
});

test('resolveFromNumeric: 40.00 → D', function () {
    $r = $this->scale->resolveFromNumeric(40.00);
    expect($r['letter_value'])->toBe('D')->and($r['grade_point'])->toBe(1.00);
});

test('resolveFromNumeric: 39.99 → E', function () {
    $r = $this->scale->resolveFromNumeric(39.99);
    expect($r['letter_value'])->toBe('E')->and($r['grade_point'])->toBe(0.00);
});

test('resolveFromNumeric: 0.00 → E', function () {
    $r = $this->scale->resolveFromNumeric(0.00);
    expect($r['letter_value'])->toBe('E')->and($r['grade_point'])->toBe(0.00);
});

test('resolveFromNumeric throws InvalidArgumentException for score below 0', function () {
    expect(fn () => $this->scale->resolveFromNumeric(-1.00))->toThrow(InvalidArgumentException::class);
});

test('resolveFromNumeric throws InvalidArgumentException for score above 100', function () {
    expect(fn () => $this->scale->resolveFromNumeric(100.01))->toThrow(InvalidArgumentException::class);
});

// ─────────────────────────────────────────────────────────────────────────────
// isPassing — D (1.00) passes, E (0.00) fails; all other letters pass
// ─────────────────────────────────────────────────────────────────────────────

test('isPassing: A, A-, B+, B, B-, C+, C, D all pass', function () {
    foreach (['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D'] as $letter) {
        expect($this->scale->isPassing($letter))->toBeTrue("Expected {$letter} to pass");
    }
});

test('isPassing: E does not pass', function () {
    expect($this->scale->isPassing('E'))->toBeFalse();
});
