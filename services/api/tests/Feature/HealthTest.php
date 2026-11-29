<?php

use App\Contracts\StorageProviderInterface;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Tests\Fakes\FakeStorageProvider;

test('health endpoint returns healthy status and service diagnostics', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'System is healthy.',
            'data' => [
                'status' => 'healthy',
                'services' => [
                    'database' => 'ok',
                ],
            ],
        ]);
});

test('health storage endpoint is restricted to admin role only', function () {
    $this->seed(RoleSeeder::class);
    $this->app->instance(StorageProviderInterface::class, new FakeStorageProvider());

    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('name', 'superadmin')->first());

    $this->actingAs($admin)->getJson('/api/v1/health/storage')->assertOk();

    foreach (['finance', 'lecturer', 'student'] as $restrictedRole) {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', $restrictedRole)->first());
        $this->actingAs($user)->getJson('/api/v1/health/storage')->assertStatus(403);
    }
});
