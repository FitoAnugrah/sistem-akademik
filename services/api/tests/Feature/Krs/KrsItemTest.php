<?php

use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('valid krs item can be created with snapshot credits', function () {
    $krs = Krs::factory()->create();
    $class = CourseClass::factory()->create();

    $item = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
    ]);

    expect($item->exists)->toBeTrue()
        ->and($item->krs->id)->toBe($krs->id)
        ->and($item->courseClass->id)->toBe($class->id)
        ->and($item->credits_snapshot)->toBe(3);
});

test('duplicate course class in the same krs is prevented by unique constraint', function () {
    $krs = Krs::factory()->create();
    $class = CourseClass::factory()->create();

    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
    ]);

    // Eloquent level
    expect(fn () => KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
    ]))->toThrow(QueryException::class);

    // Raw DB level
    expect(fn () => DB::table('krs_items')->insert([
        'id' => (string) Str::uuid(),
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('credits snapshot must be between 1 and 6', function () {
    $krs = Krs::factory()->create();
    $class1 = CourseClass::factory()->create();
    $class2 = CourseClass::factory()->create();

    // Valid bounds
    $item1 = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class1->id,
        'credits_snapshot' => 1,
    ]);
    expect($item1->credits_snapshot)->toBe(1);

    $item2 = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class2->id,
        'credits_snapshot' => 6,
    ]);
    expect($item2->credits_snapshot)->toBe(6);

    // Eloquent validation
    $class3 = CourseClass::factory()->create();
    expect(fn () => KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class3->id,
        'credits_snapshot' => 0,
    ]))->toThrow(InvalidArgumentException::class);

    $class4 = CourseClass::factory()->create();
    expect(fn () => KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class4->id,
        'credits_snapshot' => 7,
    ]))->toThrow(InvalidArgumentException::class);

    // Raw DB level (trigger or check constraint)
    $class5 = CourseClass::factory()->create();
    expect(fn () => DB::table('krs_items')->insert([
        'id' => (string) Str::uuid(),
        'krs_id' => $krs->id,
        'course_class_id' => $class5->id,
        'credits_snapshot' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    $class6 = CourseClass::factory()->create();
    expect(fn () => DB::table('krs_items')->insert([
        'id' => (string) Str::uuid(),
        'krs_id' => $krs->id,
        'course_class_id' => $class6->id,
        'credits_snapshot' => 8,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('deleting krs cascades to delete krs items', function () {
    $krs = Krs::factory()->create();
    $class = CourseClass::factory()->create();

    $item = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
    ]);

    expect(KrsItem::where('id', $item->id)->exists())->toBeTrue();

    $krs->delete();

    expect(KrsItem::where('id', $item->id)->exists())->toBeFalse();
});

test('deleting course class referenced by krs item is restricted', function () {
    $krs = Krs::factory()->create();
    $class = CourseClass::factory()->create();

    KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $class->id,
        'credits_snapshot' => 3,
    ]);

    expect(fn () => $class->delete())->toThrow(QueryException::class);
});
