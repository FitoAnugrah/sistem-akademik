<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('unauthenticated request to auth/me returns 401 unauthorized', function () {
    $response = $this->getJson('/api/v1/auth/me');

    $response->assertUnauthorized();
});

test('authenticated user can retrieve their profile via auth/me', function () {
    $role = Role::create(['name' => 'lecturer']);

    $user = User::create([
        'name' => 'Dr. Hendra Wijaya',
        'email' => 'hendra@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $user->roles()->attach($role);

    $response = $this->actingAs($user, 'web')
        ->getJson('/api/v1/auth/me');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => 'Dr. Hendra Wijaya',
                'email' => 'hendra@academic.ac.id',
                'roles' => [
                    [
                        'name' => 'lecturer',
                        'slug' => 'lecturer',
                    ],
                ],
            ],
        ]);
});

test('authenticated user can logout and clear session', function () {
    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $response = $this->actingAs($user, 'web')
        ->postJson('/api/v1/auth/logout');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Berhasil keluar dari sistem.',
        ]);

    $this->assertGuest('web');
});
