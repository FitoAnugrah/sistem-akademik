<?php

use App\Models\Room;
use Illuminate\Database\QueryException;

test('room can be created with valid code and positive capacity', function () {
    $room = Room::create([
        'code' => 'ROOM-101',
        'name' => 'Ruang Teori 101',
        'building' => 'Gedung A',
        'capacity' => 45,
    ]);

    expect($room->id)->not->toBeNull()
        ->and($room->capacity)->toBe(45);
});

test('room code must be unique', function () {
    Room::create([
        'code' => 'ROOM-UNIQUE-TEST',
        'name' => 'Ruang Teori',
        'building' => 'Gedung A',
        'capacity' => 30,
    ]);

    expect(fn () => Room::create([
        'code' => 'ROOM-UNIQUE-TEST',
        'name' => 'Ruang Teori Duplikat',
        'building' => 'Gedung B',
        'capacity' => 30,
    ]))->toThrow(QueryException::class);
});

test('room capacity must be greater than zero', function () {
    expect(fn () => Room::create([
        'code' => 'ROOM-ZERO-CAPACITY',
        'name' => 'Ruang Kosong',
        'building' => 'Gedung C',
        'capacity' => 0,
    ]))->toThrow(InvalidArgumentException::class);
});
