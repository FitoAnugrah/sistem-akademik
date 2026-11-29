<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    // Register a temporary test route to verify the role middleware
    Route::get('/test-role-protected', function () {
        return response()->json(['message' => 'allowed']);
    })->middleware(['auth:sanctum', 'role:superadmin']);
});

test('role seeder creates all 4 core roles', function () {
    $expectedRoles = [
        'student',
        'lecturer',
        'superadmin',
        'finance',
    ];

    expect(Role::count())->toBe(4);

    foreach ($expectedRoles as $roleName) {
        $this->assertDatabaseHas('roles', ['name' => $roleName]);
    }
});

test('user hasRole and hasAnyRole methods evaluate correctly', function () {
    $user = User::create([
        'name' => 'Admin User',
        'email' => 'admin@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $adminRole = Role::where('name', 'superadmin')->first();
    $user->roles()->attach($adminRole);

    $user->load('roles');

    $this->assertTrue($user->hasRole('superadmin'));
    $this->assertFalse($user->hasRole('student'));
    $this->assertTrue($user->hasAnyRole(['student', 'superadmin']));
    $this->assertFalse($user->hasAnyRole(['finance', 'lecturer']));
});

test('role middleware allows users with the required role', function () {
    $user = User::create([
        'name' => 'Admin User',
        'email' => 'admin@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $adminRole = Role::where('name', 'superadmin')->first();
    $user->roles()->attach($adminRole);

    $response = $this->actingAs($user, 'web')
        ->getJson('/test-role-protected');

    $response->assertOk()
        ->assertJson(['message' => 'allowed']);
});

test('role middleware forbids users without the required role', function () {
    $user = User::create([
        'name' => 'Student User',
        'email' => 'student@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $studentRole = Role::where('name', 'student')->first();
    $user->roles()->attach($studentRole);

    $response = $this->actingAs($user, 'web')
        ->getJson('/test-role-protected');

    $response->assertStatus(403)
        ->assertJson([
            'success' => false,
            'message' => 'Anda tidak memiliki izin untuk mengakses sumber daya ini.',
        ]);
});
