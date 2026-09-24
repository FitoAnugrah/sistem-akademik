<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('test@academic.ac.id|127.0.0.1');
});

test('user can authenticate with valid credentials via session cookie', function () {
    $role = Role::create(['name' => 'student']);

    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'test@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $user->roles()->attach($role);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'test@academic.ac.id',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Berhasil masuk ke sistem.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => 'Budi Santoso',
                    'email' => 'test@academic.ac.id',
                    'status' => 'active',
                    'roles' => [
                        [
                            'name' => 'student',
                            'slug' => 'student',
                        ],
                    ],
                ],
            ],
        ])
        ->assertJsonStructure([
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                    'roles',
                    'created_at',
                    'updated_at',
                ],
            ],
        ]);

    $this->assertAuthenticatedAs($user, 'web');
});

test('login fails with invalid credentials', function () {
    User::create([
        'name' => 'Budi Santoso',
        'email' => 'test@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'test@academic.ac.id',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Kredensial yang Anda masukkan salah.',
        ]);

    $this->assertGuest('web');
});

test('inactive user is forbidden from logging in', function () {
    User::create([
        'name' => 'Budi Santoso',
        'email' => 'inactive@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'inactive',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'inactive@academic.ac.id',
        'password' => 'password123',
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'success' => false,
            'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
        ]);

    $this->assertGuest('web');
});

test('login rate limiting blocks after 5 failed attempts', function () {
    User::create([
        'name' => 'Budi Santoso',
        'email' => 'throttle@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'throttle@academic.ac.id',
            'password' => 'wrong',
        ]);
    }

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'throttle@academic.ac.id',
        'password' => 'wrong',
    ]);

    $response->assertStatus(429);
});
