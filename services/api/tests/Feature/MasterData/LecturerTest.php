<?php

use App\Models\Lecturer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

test('lecturer belongs to user account', function () {
    $lecturerRole = Role::firstOrCreate(['name' => 'lecturer']);

    $user = User::create([
        'name' => 'Prof. Ir. Bambang, Ph.D.',
        'email' => 'bambang.prof@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $user->roles()->syncWithoutDetaching([$lecturerRole->id]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => '197001011995011001',
        'full_name' => 'Prof. Ir. Bambang, Ph.D.',
        'phone' => '081234567899',
    ]);

    expect($lecturer->user)->not->toBeNull()
        ->and($lecturer->user->email)->toBe('bambang.prof@academic.test')
        ->and($user->lecturer)->not->toBeNull()
        ->and($user->lecturer->lecturer_number)->toBe('197001011995011001');
});

test('lecturer number must be unique', function () {
    $user1 = User::create([
        'name' => 'Dosen Satu',
        'email' => 'dosen1@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $user2 = User::create([
        'name' => 'Dosen Dua',
        'email' => 'dosen2@academic.test',
        'password' => Hash::make('password123'),
    ]);

    Lecturer::create([
        'user_id' => $user1->id,
        'lecturer_number' => 'NIDN-DUPLICATE-CHECK',
        'full_name' => 'Dosen Satu',
    ]);

    expect(fn () => Lecturer::create([
        'user_id' => $user2->id,
        'lecturer_number' => 'NIDN-DUPLICATE-CHECK',
        'full_name' => 'Dosen Dua',
    ]))->toThrow(QueryException::class);
});
