<?php

use App\Models\Faculty;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->superadmin = User::create([
        'name' => 'Sole Super Admin',
        'email' => 'sole.superadmin@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->superadmin->roles()->attach(Role::where('name', 'superadmin')->first());
});

test('superadmin can CRUD master data faculties', function () {
    $createRes = $this->actingAs($this->superadmin, 'web')
        ->postJson('/api/v1/admin/master/faculties', [
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
        ]);

    $createRes->assertStatus(201);
    $id = $createRes->json('data.id');

    $updateRes = $this->actingAs($this->superadmin, 'web')
        ->patchJson("/api/v1/admin/master/faculties/{$id}", [
            'name' => 'Fakultas Teknik & Informatika',
        ]);

    $updateRes->assertOk();
    expect(Faculty::find($id)->name)->toBe('Fakultas Teknik & Informatika');

    $deleteRes = $this->actingAs($this->superadmin, 'web')
        ->deleteJson("/api/v1/admin/master/faculties/{$id}");

    $deleteRes->assertOk();
    expect(Faculty::find($id))->toBeNull();
});

test('superadmin can create users but cannot create a second superadmin or delete self', function () {
    $res = $this->actingAs($this->superadmin, 'web')
        ->postJson('/api/v1/admin/users', [
            'name' => 'Second Superadmin Attempt',
            'email' => 'second@academic.test',
            'password' => 'password123',
            'role' => 'superadmin',
        ]);

    $res->assertStatus(422);

    $createFinance = $this->actingAs($this->superadmin, 'web')
        ->postJson('/api/v1/admin/users', [
            'name' => 'Finance Staff',
            'email' => 'finance.staff@academic.test',
            'password' => 'password123',
            'role' => 'finance',
        ]);

    $createFinance->assertStatus(201);

    $deleteSelf = $this->actingAs($this->superadmin, 'web')
        ->deleteJson("/api/v1/admin/users/{$this->superadmin->id}");

    $deleteSelf->assertStatus(422);

    $listUsers = $this->actingAs($this->superadmin, 'web')
        ->getJson('/api/v1/admin/users?role=finance');
    $listUsers->assertOk();

    $listDocs = $this->actingAs($this->superadmin, 'web')
        ->getJson('/api/v1/admin/documents');
    $listDocs->assertOk();

    $listGrades = $this->actingAs($this->superadmin, 'web')
        ->getJson('/api/v1/admin/grades');
    $listGrades->assertOk();
});
