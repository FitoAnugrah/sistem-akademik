<?php

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// ─────────────────────────────────────────────────────────────────────────────
// Test Setup
// ─────────────────────────────────────────────────────────────────────────────

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);

    $studentRole = Role::where('name', 'student')->first();
    $adminRole   = Role::where('name', 'academic_admin')->first();

    // Primary test student
    $this->user = User::create([
        'name'     => 'Budi Notif Test',
        'email'    => 'budi.notif@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->user->roles()->attach($studentRole->id);

    // Another student (for IDOR tests)
    $this->otherUser = User::create([
        'name'     => 'Sari Notif Other',
        'email'    => 'sari.notif@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->otherUser->roles()->attach($studentRole->id);

    // An admin user
    $this->adminUser = User::create([
        'name'     => 'Admin Notif Test',
        'email'    => 'admin.notif@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->adminUser->roles()->attach($adminRole->id);

    // Helper to create a notification
    $this->createNotification = function (User $user, array $overrides = []): Notification {
        return Notification::create(array_merge([
            'user_id'         => $user->id,
            'category'        => Notification::CATEGORY_KRS,
            'type'            => 'krs_submitted',
            'title'           => 'KRS Anda Telah Diajukan',
            'message'         => 'KRS Anda menunggu persetujuan dosen pembimbing.',
            'idempotency_key' => Str::uuid(),
        ], $overrides));
    };
});

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/notifications
// ─────────────────────────────────────────────────────────────────────────────

test('unauthenticated request is rejected', function () {
    $this->getJson('/api/v1/notifications')
        ->assertStatus(401);
});

test('authenticated user receives their notifications', function () {
    ($this->createNotification)($this->user, ['title' => 'Notif 1']);
    ($this->createNotification)($this->user, ['title' => 'Notif 2']);
    // Other user's notification — should NOT appear
    ($this->createNotification)($this->otherUser, ['title' => 'Other Notif']);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications')
        ->assertStatus(200);

    $data = $response->json('data');
    expect(count($data))->toBe(2);
    $titles = collect($data)->pluck('title')->toArray();
    expect($titles)->toContain('Notif 1');
    expect($titles)->toContain('Notif 2');
    expect($titles)->not->toContain('Other Notif');
});

test('response includes unread_count in meta', function () {
    ($this->createNotification)($this->user);
    ($this->createNotification)($this->user);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications')
        ->assertStatus(200);

    expect($response->json('meta.unread_count'))->toBe(2);
});

test('can filter notifications by category', function () {
    ($this->createNotification)($this->user, ['category' => 'krs', 'title' => 'KRS Notif']);
    ($this->createNotification)($this->user, ['category' => 'billing', 'title' => 'Billing Notif']);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications?category=krs')
        ->assertStatus(200);

    $data = $response->json('data');
    expect(count($data))->toBe(1);
    expect($data[0]['category'])->toBe('krs');
    expect($data[0]['title'])->toBe('KRS Notif');
});

test('can filter notifications by status=unread', function () {
    $readNotif = ($this->createNotification)($this->user, ['title' => 'Read Notif']);
    $readNotif->markAsRead();
    ($this->createNotification)($this->user, ['title' => 'Unread Notif']);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications?status=unread')
        ->assertStatus(200);

    $data = $response->json('data');
    expect(count($data))->toBe(1);
    expect($data[0]['is_read'])->toBeFalse();
    expect($data[0]['title'])->toBe('Unread Notif');
});

test('can filter notifications by status=read', function () {
    $readNotif = ($this->createNotification)($this->user, ['title' => 'Read Notif']);
    $readNotif->markAsRead();
    ($this->createNotification)($this->user, ['title' => 'Unread Notif']);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications?status=read')
        ->assertStatus(200);

    $data = $response->json('data');
    expect(count($data))->toBe(1);
    expect($data[0]['is_read'])->toBeTrue();
    expect($data[0]['title'])->toBe('Read Notif');
});

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/notifications/unread-count
// ─────────────────────────────────────────────────────────────────────────────

test('unread-count returns correct count', function () {
    ($this->createNotification)($this->user);
    ($this->createNotification)($this->user);
    $read = ($this->createNotification)($this->user);
    $read->markAsRead();

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications/unread-count')
        ->assertStatus(200);

    expect($response->json('data.unread_count'))->toBe(2);
});

test('unread-count is isolated per user', function () {
    ($this->createNotification)($this->otherUser);
    ($this->createNotification)($this->otherUser);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications/unread-count')
        ->assertStatus(200);

    expect($response->json('data.unread_count'))->toBe(0);
});

// ─────────────────────────────────────────────────────────────────────────────
// PATCH /api/v1/notifications/{id}/read
// ─────────────────────────────────────────────────────────────────────────────

test('can mark own notification as read', function () {
    $notif = ($this->createNotification)($this->user);

    $response = $this->actingAs($this->user)
        ->patchJson("/api/v1/notifications/{$notif->id}/read")
        ->assertStatus(200);

    expect($response->json('data.is_read'))->toBeTrue();
    expect($notif->fresh()->read_at)->not->toBeNull();
});

test('IDOR: cannot mark another users notification as read', function () {
    $otherNotif = ($this->createNotification)($this->otherUser);

    $this->actingAs($this->user)
        ->patchJson("/api/v1/notifications/{$otherNotif->id}/read")
        ->assertStatus(403);

    expect($otherNotif->fresh()->read_at)->toBeNull();
});

test('returns 404 for non-existent notification', function () {
    $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/' . Str::uuid() . '/read')
        ->assertStatus(404);
});

test('marking already-read notification is idempotent', function () {
    $notif = ($this->createNotification)($this->user);
    $notif->markAsRead();
    $firstReadAt = $notif->read_at;

    $response = $this->actingAs($this->user)
        ->patchJson("/api/v1/notifications/{$notif->id}/read")
        ->assertStatus(200);

    expect($response->json('data.is_read'))->toBeTrue();
});

// ─────────────────────────────────────────────────────────────────────────────
// POST /api/v1/notifications/mark-all-read
// ─────────────────────────────────────────────────────────────────────────────

test('mark-all-read marks all unread notifications for current user', function () {
    ($this->createNotification)($this->user);
    ($this->createNotification)($this->user);
    ($this->createNotification)($this->user);
    // Other user — must NOT be affected
    ($this->createNotification)($this->otherUser);

    $response = $this->actingAs($this->user)
        ->postJson('/api/v1/notifications/mark-all-read')
        ->assertStatus(200);

    expect($response->json('data.updated_count'))->toBe(3);

    // Verify in DB
    expect(
        Notification::where('user_id', $this->user->id)->unread()->count()
    )->toBe(0);

    // Other user's notifications must be untouched
    expect(
        Notification::where('user_id', $this->otherUser->id)->unread()->count()
    )->toBe(1);
});

test('mark-all-read returns 0 when no unread notifications', function () {
    $response = $this->actingAs($this->user)
        ->postJson('/api/v1/notifications/mark-all-read')
        ->assertStatus(200);

    expect($response->json('data.updated_count'))->toBe(0);
});

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/notifications/preferences
// ─────────────────────────────────────────────────────────────────────────────

test('preferences returns all categories with default enabled=true', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications/preferences')
        ->assertStatus(200);

    $data = $response->json('data');
    expect($data)->not->toBeEmpty();

    // All default to enabled
    foreach ($data as $pref) {
        expect($pref['is_enabled'])->toBeTrue();
        expect($pref)->toHaveKeys(['category', 'category_label', 'channel', 'is_enabled']);
    }
});

// ─────────────────────────────────────────────────────────────────────────────
// PATCH /api/v1/notifications/preferences
// ─────────────────────────────────────────────────────────────────────────────

test('can update notification preference to disabled', function () {
    $response = $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/preferences', [
            'category'   => 'billing',
            'is_enabled' => false,
            'channel'    => 'in_app',
        ])
        ->assertStatus(200);

    // Returns updated list
    $data = $response->json('data');
    $billingPref = collect($data)->firstWhere('category', 'billing');
    expect($billingPref['is_enabled'])->toBeFalse();

    // Verify DB
    expect(
        NotificationPreference::where('user_id', $this->user->id)
            ->where('category', 'billing')
            ->where('channel', 'in_app')
            ->value('is_enabled')
    )->toBeFalse();
});

test('can re-enable a previously disabled preference', function () {
    // First disable
    NotificationPreference::create([
        'user_id'    => $this->user->id,
        'category'   => 'krs',
        'channel'    => 'in_app',
        'is_enabled' => false,
    ]);

    $response = $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/preferences', [
            'category'   => 'krs',
            'is_enabled' => true,
            'channel'    => 'in_app',
        ])
        ->assertStatus(200);

    $data = $response->json('data');
    $krsPref = collect($data)->firstWhere('category', 'krs');
    expect($krsPref['is_enabled'])->toBeTrue();
});

test('preference update requires valid category', function () {
    $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/preferences', [
            'category'   => 'invalid_category',
            'is_enabled' => false,
        ])
        ->assertStatus(422);
});

test('preference update requires is_enabled field', function () {
    $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/preferences', [
            'category' => 'krs',
        ])
        ->assertStatus(422);
});

test('preferences are isolated per user', function () {
    // User disables krs
    $this->actingAs($this->user)
        ->patchJson('/api/v1/notifications/preferences', [
            'category'   => 'krs',
            'is_enabled' => false,
            'channel'    => 'in_app',
        ])
        ->assertStatus(200);

    // Other user still has krs enabled (default)
    $response = $this->actingAs($this->otherUser)
        ->getJson('/api/v1/notifications/preferences')
        ->assertStatus(200);

    $krsPref = collect($response->json('data'))->firstWhere('category', 'krs');
    expect($krsPref['is_enabled'])->toBeTrue();
});

// ─────────────────────────────────────────────────────────────────────────────
// Notification resource shape
// ─────────────────────────────────────────────────────────────────────────────

test('notification resource contains all expected fields', function () {
    ($this->createNotification)($this->user, [
        'category'   => 'grade',
        'title'      => 'Nilai Diterbitkan',
        'message'    => 'Nilai Algoritma telah dipublikasikan.',
        'action_url' => '/grades',
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/api/v1/notifications')
        ->assertStatus(200);

    $item = $response->json('data.0');
    expect($item)->toHaveKeys([
        'id', 'category', 'category_label', 'type',
        'title', 'message', 'data', 'action_url',
        'is_read', 'read_at', 'created_at',
    ]);
    expect($item['category'])->toBe('grade');
    expect($item['title'])->toBe('Nilai Diterbitkan');
    expect($item['action_url'])->toBe('/grades');
    expect($item['is_read'])->toBeFalse();
    expect($item['read_at'])->toBeNull();
});
