<?php

use App\DTOs\Notification\NotificationPayload;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Services\Notification\Channels\InAppChannel;
use App\Services\Notification\NotificationDispatcherService;
use App\Services\Notification\NotificationPreferenceService;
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

    $this->user = User::create([
        'name'     => 'Integ Notif User',
        'email'    => 'integ.notif@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->user->roles()->attach($studentRole->id);

    $this->user2 = User::create([
        'name'     => 'Integ Notif User2',
        'email'    => 'integ2.notif@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->user2->roles()->attach($studentRole->id);

    $this->dispatcher    = app(NotificationDispatcherService::class);
    $this->prefService   = app(NotificationPreferenceService::class);
    $this->inAppChannel  = app(InAppChannel::class);
});

// ─────────────────────────────────────────────────────────────────────────────
// InAppChannel: persistence & deduplication
// ─────────────────────────────────────────────────────────────────────────────

test('InAppChannel persists a notification to the database', function () {
    $payload = NotificationPayload::create(
        category: Notification::CATEGORY_KRS,
        type: 'krs_submitted',
        title: 'KRS Diajukan',
        message: 'KRS Anda menunggu persetujuan.',
        actionUrl: '/krs',
    );

    $this->inAppChannel->send($this->user, $payload);

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(1);

    $notif = Notification::where('user_id', $this->user->id)->first();
    expect($notif->category)->toBe('krs');
    expect($notif->type)->toBe('krs_submitted');
    expect($notif->title)->toBe('KRS Diajukan');
    expect($notif->action_url)->toBe('/krs');
    expect($notif->read_at)->toBeNull();
});

test('InAppChannel is idempotent when idempotency_key is the same', function () {
    $key = 'krs_submitted_test123_' . $this->user->id;

    $payload = NotificationPayload::create(
        category: Notification::CATEGORY_KRS,
        type: 'krs_submitted',
        title: 'KRS Diajukan',
        message: 'KRS Anda menunggu persetujuan.',
        idempotencyKey: $key,
    );

    // Send twice
    $this->inAppChannel->send($this->user, $payload);
    $this->inAppChannel->send($this->user, $payload);

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(1);
});

test('InAppChannel creates separate notifications for different keys', function () {
    $payload1 = NotificationPayload::create(
        category: Notification::CATEGORY_KRS,
        type: 'krs_submitted',
        title: 'KRS Diajukan - 1',
        message: 'First.',
        idempotencyKey: 'krs_submitted_period1_' . $this->user->id,
    );

    $payload2 = NotificationPayload::create(
        category: Notification::CATEGORY_KRS,
        type: 'krs_submitted',
        title: 'KRS Diajukan - 2',
        message: 'Second.',
        idempotencyKey: 'krs_submitted_period2_' . $this->user->id,
    );

    $this->inAppChannel->send($this->user, $payload1);
    $this->inAppChannel->send($this->user, $payload2);

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(2);
});

// ─────────────────────────────────────────────────────────────────────────────
// NotificationDispatcherService: preference checking
// ─────────────────────────────────────────────────────────────────────────────

test('dispatcher delivers notification when preference is enabled (default)', function () {
    $payload = NotificationPayload::create(
        category: Notification::CATEGORY_GRADE,
        type: 'grades_published',
        title: 'Nilai Dipublikasikan',
        message: 'Nilai Algoritma telah tersedia.',
    );

    $this->dispatcher->dispatch($this->user, $payload);

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(1);
});

test('dispatcher suppresses notification when preference is disabled', function () {
    // Disable billing notifications for user
    NotificationPreference::create([
        'user_id'    => $this->user->id,
        'category'   => Notification::CATEGORY_BILLING,
        'channel'    => NotificationPreference::CHANNEL_IN_APP,
        'is_enabled' => false,
    ]);

    $payload = NotificationPayload::create(
        category: Notification::CATEGORY_BILLING,
        type: 'invoice_issued',
        title: 'Tagihan Baru',
        message: 'Tagihan semester diterbitkan.',
    );

    $this->dispatcher->dispatch($this->user, $payload);

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(0);
});

test('dispatcher failure isolation: exception does not propagate to caller', function () {
    // Bind a broken in-app channel
    $this->app->bind(InAppChannel::class, function () {
        return new class extends InAppChannel {
            public function send(User $recipient, NotificationPayload $payload): void
            {
                throw new \RuntimeException('Simulated notification failure');
            }
        };
    });

    $dispatcher = app(NotificationDispatcherService::class);

    $payload = NotificationPayload::create(
        category: Notification::CATEGORY_KRS,
        type: 'krs_submitted',
        title: 'Test',
        message: 'Test message',
    );

    // Must NOT throw
    expect(fn () => $dispatcher->dispatch($this->user, $payload))->not->toThrow(\Throwable::class);

    // Zero notifications created (the failed one)
    expect(Notification::where('user_id', $this->user->id)->count())->toBe(0);
});

// ─────────────────────────────────────────────────────────────────────────────
// NotificationPreferenceService
// ─────────────────────────────────────────────────────────────────────────────

test('isChannelEnabled returns true by default for unconfigured categories', function () {
    expect(
        $this->prefService->isChannelEnabled($this->user, 'krs', NotificationPreference::CHANNEL_IN_APP)
    )->toBeTrue();
});

test('isChannelEnabled returns false after preference set to disabled', function () {
    $this->prefService->setPreference($this->user, 'krs', false, NotificationPreference::CHANNEL_IN_APP);

    expect(
        $this->prefService->isChannelEnabled($this->user, 'krs', NotificationPreference::CHANNEL_IN_APP)
    )->toBeFalse();
});

test('setPreference upserts correctly (idempotent)', function () {
    $this->prefService->setPreference($this->user, 'grade', false, NotificationPreference::CHANNEL_IN_APP);
    $this->prefService->setPreference($this->user, 'grade', true, NotificationPreference::CHANNEL_IN_APP);

    $pref = NotificationPreference::where('user_id', $this->user->id)
        ->where('category', 'grade')
        ->where('channel', NotificationPreference::CHANNEL_IN_APP)
        ->first();

    expect($pref)->not->toBeNull();
    expect($pref->is_enabled)->toBeTrue();
    expect(NotificationPreference::where('user_id', $this->user->id)->where('category', 'grade')->count())->toBe(1);
});

test('getPreferencesForUser returns all categories with defaults', function () {
    $prefs = $this->prefService->getPreferencesForUser($this->user);

    $categories = collect($prefs)->pluck('category')->toArray();
    expect($categories)->toContain('krs');
    expect($categories)->toContain('grade');
    expect($categories)->toContain('billing');
    expect($categories)->toContain('document');
});

// ─────────────────────────────────────────────────────────────────────────────
// Notification model scopes
// ─────────────────────────────────────────────────────────────────────────────

test('Notification unread scope returns only unread', function () {
    $notif1 = Notification::create([
        'user_id'  => $this->user->id,
        'category' => 'krs',
        'type'     => 'test',
        'title'    => 'Unread',
        'message'  => 'Unread notification',
        'idempotency_key' => Str::uuid(),
    ]);

    $notif2 = Notification::create([
        'user_id'  => $this->user->id,
        'category' => 'grade',
        'type'     => 'test',
        'title'    => 'Read',
        'message'  => 'Read notification',
        'read_at'  => now(),
        'idempotency_key' => Str::uuid(),
    ]);

    $unread = Notification::where('user_id', $this->user->id)->unread()->get();
    expect($unread->count())->toBe(1);
    expect($unread->first()->title)->toBe('Unread');
});

test('Notification markAsRead sets read_at timestamp', function () {
    $notif = Notification::create([
        'user_id'  => $this->user->id,
        'category' => 'krs',
        'type'     => 'test',
        'title'    => 'Test',
        'message'  => 'Test',
        'idempotency_key' => Str::uuid(),
    ]);

    expect($notif->isRead())->toBeFalse();

    $notif->markAsRead();
    $notif->refresh();

    expect($notif->isRead())->toBeTrue();
    expect($notif->read_at)->not->toBeNull();
});

test('Notification category_label accessor returns localized label', function () {
    $notif = new Notification(['category' => 'billing']);
    expect($notif->category_label)->toBe('Pembayaran');

    $notif2 = new Notification(['category' => 'grade']);
    expect($notif2->category_label)->toBe('Nilai');

    $notif3 = new Notification(['category' => 'krs']);
    expect($notif3->category_label)->toBe('KRS & Akademik');
});
