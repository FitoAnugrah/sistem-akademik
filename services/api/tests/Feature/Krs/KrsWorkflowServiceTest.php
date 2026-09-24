<?php

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\Exceptions\KrsStatusConflictException;
use App\Exceptions\UnauthorizedAdvisorException;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\KrsWorkflowService;
use Tests\Fakes\FakeAcademicHistoryService;

beforeEach(function () {
    $this->fakeHistory = new FakeAcademicHistoryService();
    $this->app->instance(StudentAcademicHistoryInterface::class, $this->fakeHistory);
    $this->workflow = app(KrsWorkflowService::class);

    $this->period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addMonths(3),
    ]);

    // Setup roles
    Role::firstOrCreate(['name' => 'student'], ['description' => 'Student']);
    Role::firstOrCreate(['name' => 'lecturer'], ['description' => 'Lecturer']);
    Role::firstOrCreate(['name' => 'academic_admin'], ['description' => 'Academic Admin']);
    Role::firstOrCreate(['name' => 'super_admin'], ['description' => 'Super Admin']);
});

test('getOrCreateDraft initializes a new draft krs and audits creation', function () {
    $student = Student::factory()->create();

    $krs = $this->workflow->getOrCreateDraft($student, $this->period);

    expect($krs->status)->toBe(Krs::STATUS_DRAFT)
        ->and($krs->student_id)->toBe($student->id)
        ->and($krs->academic_period_id)->toBe($this->period->id);

    expect(AuditLog::where('action', 'krs.created')->where('entity_id', $krs->id)->exists())->toBeTrue();
});

test('addItem validates and adds course class to draft krs with audit', function () {
    $student = Student::factory()->create();
    $course = Course::factory()->create(['credits' => 3]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id]);

    $item = $this->workflow->addItem($student, $class);

    expect($item->course_class_id)->toBe($class->id)
        ->and($item->credits_snapshot)->toBe(3);

    expect(AuditLog::where('action', 'krs.item_added')->where('entity_id', $item->id)->exists())->toBeTrue();
});

test('removeItem deletes item from draft krs with audit', function () {
    $student = Student::factory()->create();
    $course = Course::factory()->create(['credits' => 3]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id]);

    $item = $this->workflow->addItem($student, $class);
    $itemId = $item->id;

    $this->workflow->removeItem($student, $itemId);

    expect(KrsItem::where('id', $itemId)->exists())->toBeFalse();
    expect(AuditLog::where('action', 'krs.item_removed')->where('entity_id', $itemId)->exists())->toBeTrue();
});

test('submit transitions draft to submitted, reserves seats, and writes audit', function () {
    $student = Student::factory()->create();
    $class = CourseClass::factory()->create([
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'enrolled_count' => 0,
        'reserved_count' => 0,
    ]);

    $this->workflow->addItem($student, $class);

    $submittedKrs = $this->workflow->submit($student, $this->period);

    expect($submittedKrs->status)->toBe(Krs::STATUS_SUBMITTED)
        ->and($submittedKrs->submitted_at)->not->toBeNull();

    // Check that reserved_count was incremented
    expect($class->fresh()->reserved_count)->toBe(1)
        ->and($class->fresh()->enrolled_count)->toBe(0);

    expect(AuditLog::where('action', 'krs.submitted')->where('entity_id', $submittedKrs->id)->exists())->toBeTrue();
});

test('cancel transitions submitted krs back to draft, releases seats, and writes audit', function () {
    $student = Student::factory()->create();
    $class = CourseClass::factory()->create([
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'enrolled_count' => 0,
        'reserved_count' => 0,
    ]);

    $this->workflow->addItem($student, $class);
    $this->workflow->submit($student, $this->period);
    expect($class->fresh()->reserved_count)->toBe(1);

    // Student cancels submission
    $cancelledKrs = $this->workflow->cancel($student, $this->period);

    expect($cancelledKrs->status)->toBe(Krs::STATUS_DRAFT)
        ->and($cancelledKrs->submitted_at)->toBeNull();

    // Seat reservation released
    expect($class->fresh()->reserved_count)->toBe(0);

    expect(AuditLog::where('action', 'krs.cancelled')->where('entity_id', $cancelledKrs->id)->exists())->toBeTrue();
});

test('approve transitions submitted krs to approved, converts reservation to enrollment', function () {
    $adminUser = User::factory()->create();
    $adminUser->roles()->attach(Role::where('name', 'academic_admin')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create([
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'enrolled_count' => 5,
        'reserved_count' => 0,
    ]);

    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    expect($class->fresh()->reserved_count)->toBe(1)
        ->and($class->fresh()->enrolled_count)->toBe(5);

    // Admin approves
    $approvedKrs = $this->workflow->approve($adminUser, $krs);

    expect($approvedKrs->status)->toBe(Krs::STATUS_APPROVED)
        ->and($approvedKrs->approved_at)->not->toBeNull()
        ->and($approvedKrs->approved_by)->toBe($adminUser->id);

    // Reservation converted to confirmed enrollment
    expect($class->fresh()->reserved_count)->toBe(0)
        ->and($class->fresh()->enrolled_count)->toBe(6);

    expect(AuditLog::where('action', 'krs.approved')->where('entity_id', $approvedKrs->id)->exists())->toBeTrue();
});

test('reject transitions submitted krs to rejected, releases seats, and records reason', function () {
    $adminUser = User::factory()->create();
    $adminUser->roles()->attach(Role::where('name', 'academic_admin')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create([
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'enrolled_count' => 0,
        'reserved_count' => 0,
    ]);

    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    $rejectedKrs = $this->workflow->reject($adminUser, $krs, 'Beban SKS terlalu banyak untuk semester ini.');

    expect($rejectedKrs->status)->toBe(Krs::STATUS_REJECTED)
        ->and($rejectedKrs->rejection_reason)->toBe('Beban SKS terlalu banyak untuk semester ini.');

    // Seat reservation released
    expect($class->fresh()->reserved_count)->toBe(0);

    expect(AuditLog::where('action', 'krs.rejected')->where('entity_id', $rejectedKrs->id)->exists())->toBeTrue();
});

test('rejected krs prevents direct item addition and requires explicit reopen back to draft', function () {
    $adminUser = User::factory()->create();
    $adminUser->roles()->attach(Role::where('name', 'academic_admin')->first());

    $student = Student::factory()->create();
    $classA = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $classB = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);

    $this->workflow->addItem($student, $classA);
    $krs = $this->workflow->submit($student, $this->period);
    $this->workflow->reject($adminUser, $krs, 'Kurangi 1 mata kuliah.');

    expect($krs->fresh()->status)->toBe(Krs::STATUS_REJECTED);

    // Direct addition while rejected must be blocked
    expect(fn () => $this->workflow->addItem($student, $classB))
        ->toThrow(KrsStatusConflictException::class);

    // Explicit reopen back to draft
    $reopened = $this->workflow->reopen($student, $this->period);
    expect($reopened->status)->toBe(Krs::STATUS_DRAFT)
        ->and($reopened->rejection_reason)->toBe('Kurangi 1 mata kuliah.');

    expect(AuditLog::where('action', 'krs.reopened')->where('entity_id', $krs->id)->exists())->toBeTrue();

    // Now adding items is allowed
    $item = $this->workflow->addItem($student, $classB);
    expect($item)->toBeInstanceOf(KrsItem::class);
});

test('generic lecturer cannot approve krs and receives 403 unauthorized advisor error', function () {
    $lecturerUser = User::factory()->create();
    $lecturerUser->roles()->attach(Role::where('name', 'lecturer')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    try {
        $this->workflow->approve($lecturerUser, $krs);
        $this->fail('Expected UnauthorizedAdvisorException on approve');
    } catch (UnauthorizedAdvisorException $e) {
        expect($e->statusCode)->toBe(403)
            ->and($e->errorCode)->toBe('UNAUTHORIZED_ADVISOR');
    }
});

test('generic lecturer cannot reject krs and receives 403 unauthorized advisor error', function () {
    $lecturerUser = User::factory()->create();
    $lecturerUser->roles()->attach(Role::where('name', 'lecturer')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    try {
        $this->workflow->reject($lecturerUser, $krs, 'Alasan penolakan dari dosen');
        $this->fail('Expected UnauthorizedAdvisorException on reject');
    } catch (UnauthorizedAdvisorException $e) {
        expect($e->statusCode)->toBe(403)
            ->and($e->errorCode)->toBe('UNAUTHORIZED_ADVISOR');
    }
});

test('academic_admin can approve and reject krs', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('name', 'academic_admin')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    $approved = $this->workflow->approve($admin, $krs);
    expect($approved->status)->toBe(Krs::STATUS_APPROVED)
        ->and($approved->approved_by)->toBe($admin->id);

    // Test rejection flow on another submission
    $student2 = Student::factory()->create();
    $this->workflow->addItem($student2, $class);
    $krs2 = $this->workflow->submit($student2, $this->period);

    $rejected = $this->workflow->reject($admin, $krs2, 'Penolakan oleh academic admin');
    expect($rejected->status)->toBe(Krs::STATUS_REJECTED)
        ->and($rejected->rejection_reason)->toBe('Penolakan oleh academic admin');
});

test('super_admin can approve and reject krs', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->roles()->attach(Role::where('name', 'super_admin')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    $approved = $this->workflow->approve($superAdmin, $krs);
    expect($approved->status)->toBe(Krs::STATUS_APPROVED)
        ->and($approved->approved_by)->toBe($superAdmin->id);

    // Test rejection by super admin
    $student2 = Student::factory()->create();
    $this->workflow->addItem($student2, $class);
    $krs2 = $this->workflow->submit($student2, $this->period);

    $rejected = $this->workflow->reject($superAdmin, $krs2, 'Penolakan oleh super admin');
    expect($rejected->status)->toBe(Krs::STATUS_REJECTED)
        ->and($rejected->rejection_reason)->toBe('Penolakan oleh super admin');
});

test('student cannot approve or reject krs', function () {
    $studentUser = User::factory()->create();
    $studentUser->roles()->attach(Role::where('name', 'student')->first());

    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    expect(fn () => $this->workflow->approve($studentUser, $krs))
        ->toThrow(UnauthorizedAdvisorException::class);

    expect(fn () => $this->workflow->reject($studentUser, $krs, 'Student cannot self-reject'))
        ->toThrow(UnauthorizedAdvisorException::class);
});

test('finance user cannot approve or reject krs', function () {
    $financeUser = User::factory()->create();
    $financeUser->roles()->attach(Role::where('name', 'finance_admin')->first());

    $student = Student::factory()->create();
    $class = CourseClass::factory()->create(['academic_period_id' => $this->period->id]);
    $this->workflow->addItem($student, $class);
    $krs = $this->workflow->submit($student, $this->period);

    expect(fn () => $this->workflow->approve($financeUser, $krs))
        ->toThrow(UnauthorizedAdvisorException::class);

    expect(fn () => $this->workflow->reject($financeUser, $krs, 'Finance cannot reject KRS'))
        ->toThrow(UnauthorizedAdvisorException::class);
});

test('invalid state transition is prevented and throws conflict exception', function () {
    $student = Student::factory()->create();
    $krs = $this->workflow->getOrCreateDraft($student, $this->period);

    // Cancelling a draft KRS fails
    expect(fn () => $this->workflow->cancel($student, $this->period))
        ->toThrow(KrsStatusConflictException::class);
});
