<?php

use App\Contracts\StorageProviderInterface;
use App\Models\Document;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\Fakes\FakeStorageProvider;

// ─────────────────────────────────────────────────────────────────────────────
// Test Setup
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Bind FakeStorageProvider before each test so that all document operations
 * go through the fake — no filesystem, no VM2 network calls.
 */
beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);

    // Bind fake storage provider
    $this->fakeStorage = new FakeStorageProvider();
    $this->app->instance(StorageProviderInterface::class, $this->fakeStorage);

    $program      = Program::first();
    $studentRole  = Role::where('name', 'student')->first();
    $adminRole    = Role::where('name', 'superadmin')->first();
    $financeRole  = Role::where('name', 'finance')->first();

    // Primary test student
    $this->studentUser = User::create([
        'name'     => 'Ahmad Dokumen Test',
        'email'    => 'ahmad.dokumen@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->studentUser->roles()->attach($studentRole->id);
    $this->student = Student::create([
        'user_id'         => $this->studentUser->id,
        'program_id'      => $program->id,
        'nim'             => '2024777001',
        'full_name'       => 'Ahmad Dokumen Test',
        'gender'          => 'L',
        'entry_year'      => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    // Secondary student for IDOR testing
    $this->otherUser = User::create([
        'name'     => 'Budi Lain Test',
        'email'    => 'budi.lain@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->otherUser->roles()->attach($studentRole->id);
    $this->otherStudent = Student::create([
        'user_id'         => $this->otherUser->id,
        'program_id'      => $program->id,
        'nim'             => '2024777002',
        'full_name'       => 'Budi Lain Test',
        'gender'          => 'L',
        'entry_year'      => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    // Academic admin
    $this->adminUser = User::create([
        'name'     => 'Admin Akademik',
        'email'    => 'admin.akademik@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->adminUser->roles()->attach($adminRole->id);

    // Finance
    $this->financeUser = User::create([
        'name'     => 'Admin Keuangan',
        'email'    => 'admin.keuangan@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->financeUser->roles()->attach($financeRole->id);

    // Lecturer
    $lecturerRole = Role::where('name', 'lecturer')->first();
    $this->lecturerUser = User::create([
        'name'     => 'Dosen Test',
        'email'    => 'dosen.dokumen@academic.test',
        'password' => Hash::make('password123'),
        'status'   => 'active',
    ]);
    $this->lecturerUser->roles()->attach($lecturerRole->id);
});

// ─────────────────────────────────────────────────────────────────────────────
// Authentication guard
// ─────────────────────────────────────────────────────────────────────────────

test('unauthenticated requests to document endpoints return 401', function () {
    $this->getJson('/api/v1/documents')->assertStatus(401);
    $this->getJson('/api/v1/documents/some-uuid')->assertStatus(401);
    $this->getJson('/api/v1/documents/some-uuid/download')->assertStatus(401);
    $this->postJson('/api/v1/admin/documents')->assertStatus(401);
});

// ─────────────────────────────────────────────────────────────────────────────
// Student — list own documents
// ─────────────────────────────────────────────────────────────────────────────

test('student can list their own documents', function () {
    Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->student->id . '/khs/test.pdf',
        'title'              => 'KHS Semester 1',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->studentUser)
        ->getJson('/api/v1/documents')
        ->assertStatus(200)
        ->assertJsonPath('data.0.title', 'KHS Semester 1')
        ->assertJsonMissing(['storage_object_key'])
        ->assertJsonMissing(['storage_scope']);
});

test('student cannot see documents belonging to another student', function () {
    Document::create([
        'student_id'         => $this->otherStudent->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->otherStudent->id . '/khs/other.pdf',
        'title'              => 'KHS Mahasiswa Lain',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $response = $this->actingAs($this->studentUser)
        ->getJson('/api/v1/documents')
        ->assertStatus(200);

    expect($response->json('data'))->toBeEmpty();
});

test('response never exposes storage_object_key or storage_scope', function () {
    Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->student->id . '/khs/secret.pdf',
        'title'              => 'Secret Doc',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $response = $this->actingAs($this->studentUser)
        ->getJson('/api/v1/documents')
        ->assertStatus(200);

    $responseBody = json_encode($response->json());
    expect($responseBody)->not->toContain('storage_object_key');
    expect($responseBody)->not->toContain('storage_scope');
    expect($responseBody)->not->toContain('secret.pdf');
});

// ─────────────────────────────────────────────────────────────────────────────
// Student — show document
// ─────────────────────────────────────────────────────────────────────────────

test('student can view their own document metadata', function () {
    $doc = Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->student->id . '/khs/uuid1.pdf',
        'title'              => 'KHS S1',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->studentUser)
        ->getJson("/api/v1/documents/{$doc->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $doc->id);
});

test('student gets 403 when accessing another students document', function () {
    $doc = Document::create([
        'student_id'         => $this->otherStudent->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->otherStudent->id . '/khs/other2.pdf',
        'title'              => 'KHS Lain',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->studentUser)
        ->getJson("/api/v1/documents/{$doc->id}")
        ->assertStatus(403);
});

// ─────────────────────────────────────────────────────────────────────────────
// Student — download (signed URL)
// ─────────────────────────────────────────────────────────────────────────────

test('student gets a signed URL when downloading their own private document', function () {
    $objectKey = 'documents/' . $this->student->id . '/khs/signed-test.pdf';
    // Pre-populate fake storage so temporaryUrl can find the object
    $this->fakeStorage->upload($objectKey, '%PDF fake content', 'application/pdf');

    $doc = Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => $objectKey,
        'title'              => 'KHS Download Test',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $response = $this->actingAs($this->studentUser)
        ->getJson("/api/v1/documents/{$doc->id}/download")
        ->assertStatus(200);

    $data = $response->json('data');
    expect($data)->toHaveKey('url');
    expect($data)->toHaveKey('expires_at');
    expect($data['is_temporary'])->toBeTrue();
    expect($data['url'])->toContain('fake-storage.test');
    // Ensure raw storage object key is NOT in the response
    expect(json_encode($data))->not->toContain($objectKey);
});

test('student gets 403 when attempting to download another students document', function () {
    $doc = Document::create([
        'student_id'         => $this->otherStudent->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->otherStudent->id . '/khs/idor.pdf',
        'title'              => 'IDOR Target',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->studentUser)
        ->getJson("/api/v1/documents/{$doc->id}/download")
        ->assertStatus(403);
});

// ─────────────────────────────────────────────────────────────────────────────
// Admin — upload document
// ─────────────────────────────────────────────────────────────────────────────

test('academic admin can upload a document for a student', function () {
    $fakeFile = UploadedFile::fake()->create('khs.pdf', 512, 'application/pdf');

    $this->actingAs($this->adminUser)
        ->postJson('/api/v1/admin/documents', [
            'student_id' => $this->student->id,
            'category'   => 'khs',
            'title'      => 'KHS Semester 1 Upload',
            'file'       => $fakeFile,
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.title', 'KHS Semester 1 Upload')
        ->assertJsonPath('data.category', 'khs');

    expect(Document::where('student_id', $this->student->id)->count())->toBe(1);
    $this->fakeStorage->assertStoredCount(1);
});

test('upload is rejected with invalid MIME type', function () {
    $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

    $this->actingAs($this->adminUser)
        ->postJson('/api/v1/admin/documents', [
            'student_id' => $this->student->id,
            'category'   => 'khs',
            'title'      => 'Bad File',
            'file'       => $badFile,
        ])
        ->assertStatus(422);

    $this->fakeStorage->assertStoredCount(0);
});

test('upload is rejected when file exceeds 20MB', function () {
    $bigFile = UploadedFile::fake()->create('huge.pdf', 21000, 'application/pdf');

    $this->actingAs($this->adminUser)
        ->postJson('/api/v1/admin/documents', [
            'student_id' => $this->student->id,
            'category'   => 'khs',
            'title'      => 'Huge File',
            'file'       => $bigFile,
        ])
        ->assertStatus(422);
});

test('student and lecturer cannot upload documents', function () {
    $fakeFile = UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf');

    foreach ([$this->studentUser, $this->lecturerUser] as $unauthorizedUser) {
        $this->actingAs($unauthorizedUser)
            ->postJson('/api/v1/admin/documents', [
                'student_id' => $this->student->id,
                'category'   => Document::CATEGORY_KHS,
                'title'      => 'Unauthorized Upload',
                'file'       => $fakeFile,
            ])
            ->assertStatus(403);
    }

    $this->fakeStorage->assertStoredCount(0);
});

test('admin can upload payment_proof and every allowed document category', function () {
    foreach (Document::ALLOWED_CATEGORIES as $index => $category) {
        $fakeFile = UploadedFile::fake()->create("{$category}.pdf", 100, 'application/pdf');

        $this->actingAs($this->adminUser)
            ->postJson('/api/v1/admin/documents', [
                'student_id' => $this->student->id,
                'category'   => $category,
                'title'      => "Dokumen {$category}",
                'file'       => $fakeFile,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.category', $category);

        $this->fakeStorage->assertStoredCount($index + 1);
    }

    expect(Document::where('student_id', $this->student->id)->count())
        ->toBe(count(Document::ALLOWED_CATEGORIES));
});

test('finance can upload payment_proof document', function () {
    $fakeFile = UploadedFile::fake()->create('bukti-bayar.pdf', 100, 'application/pdf');

    $this->actingAs($this->financeUser)
        ->postJson('/api/v1/admin/documents', [
            'student_id' => $this->student->id,
            'category'   => Document::CATEGORY_PAYMENT_PROOF,
            'title'      => 'Bukti Pembayaran UKT',
            'file'       => $fakeFile,
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.category', Document::CATEGORY_PAYMENT_PROOF);

    $this->fakeStorage->assertStoredCount(1);
});

test('finance receives 403 when uploading khs, transcript, or other non-payment categories', function () {
    $forbiddenCategories = [
        Document::CATEGORY_KHS,
        Document::CATEGORY_TRANSCRIPT,
        Document::CATEGORY_LETTER,
        Document::CATEGORY_OTHER,
    ];

    foreach ($forbiddenCategories as $category) {
        $fakeFile = UploadedFile::fake()->create("{$category}.pdf", 100, 'application/pdf');

        $this->actingAs($this->financeUser)
            ->postJson('/api/v1/admin/documents', [
                'student_id' => $this->student->id,
                'category'   => $category,
                'title'      => "Forbidden {$category}",
                'file'       => $fakeFile,
            ])
            ->assertStatus(403);
    }

    $this->fakeStorage->assertStoredCount(0);
    expect(Document::where('student_id', $this->student->id)->count())->toBe(0);
});

test('DocumentPolicy create enforces category rules directly via Gate including null category', function () {
    // Finance: allowed only for payment_proof, denied for null and non-payment categories
    expect(Gate::forUser($this->financeUser)->allows('create', [Document::class, Document::CATEGORY_PAYMENT_PROOF]))->toBeTrue();
    expect(Gate::forUser($this->financeUser)->allows('create', Document::class))->toBeFalse();
    expect(Gate::forUser($this->financeUser)->allows('create', [Document::class, null]))->toBeFalse();

    foreach ([
        Document::CATEGORY_KHS,
        Document::CATEGORY_TRANSCRIPT,
        Document::CATEGORY_LETTER,
        Document::CATEGORY_OTHER,
    ] as $forbiddenCategory) {
        expect(Gate::forUser($this->financeUser)->allows('create', [Document::class, $forbiddenCategory]))->toBeFalse();
    }

    // Admin: allowed for all valid categories and without category (null)
    expect(Gate::forUser($this->adminUser)->allows('create', Document::class))->toBeTrue();
    expect(Gate::forUser($this->adminUser)->allows('create', [Document::class, null]))->toBeTrue();

    foreach (Document::ALLOWED_CATEGORIES as $allowedCategory) {
        expect(Gate::forUser($this->adminUser)->allows('create', [Document::class, $allowedCategory]))->toBeTrue();
    }

    // Student & lecturer: denied with or without category
    foreach ([$this->studentUser, $this->lecturerUser] as $unauthorizedUser) {
        expect(Gate::forUser($unauthorizedUser)->allows('create', Document::class))->toBeFalse();
        expect(Gate::forUser($unauthorizedUser)->allows('create', [Document::class, Document::CATEGORY_PAYMENT_PROOF]))->toBeFalse();
    }
});

// ─────────────────────────────────────────────────────────────────────────────
// Admin — delete document
// ─────────────────────────────────────────────────────────────────────────────

test('academic admin can soft-delete a document', function () {
    $objectKey = 'documents/' . $this->student->id . '/khs/delete-me.pdf';
    $this->fakeStorage->upload($objectKey, 'pdf content', 'application/pdf');

    $doc = Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => $objectKey,
        'title'              => 'Delete Me',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->adminUser)
        ->deleteJson("/api/v1/admin/documents/{$doc->id}")
        ->assertStatus(200);

    // Document is soft-deleted (not hard-deleted)
    expect(Document::withTrashed()->find($doc->id))->not->toBeNull();
    expect(Document::find($doc->id))->toBeNull();
    // Object removed from storage
    $this->fakeStorage->assertNotStored($objectKey);
});

test('student cannot delete documents', function () {
    $doc = Document::create([
        'student_id'         => $this->student->id,
        'category'           => Document::CATEGORY_KHS,
        'storage_scope'      => Document::SCOPE_PRIVATE,
        'storage_object_key' => 'documents/' . $this->student->id . '/khs/nodelete.pdf',
        'title'              => 'No Delete',
        'status'             => Document::STATUS_ACTIVE,
    ]);

    $this->actingAs($this->studentUser)
        ->deleteJson("/api/v1/admin/documents/{$doc->id}")
        ->assertStatus(403);
});

// ─────────────────────────────────────────────────────────────────────────────
// Storage isolation from document logic
// ─────────────────────────────────────────────────────────────────────────────

test('document domain uses FakeStorageProvider not real storage', function () {
    // This test verifies that the storage interface binding in tests
    // points to FakeStorageProvider and not any real adapter.
    $resolved = app(StorageProviderInterface::class);
    expect($resolved)->toBeInstanceOf(FakeStorageProvider::class);
    expect($resolved->driverName())->toBe('fake');
});

test('DocumentService upload calls storage provider once per upload', function () {
    $fakeFile = UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf');

    $this->actingAs($this->adminUser)
        ->postJson('/api/v1/admin/documents', [
            'student_id' => $this->student->id,
            'category'   => 'khs',
            'title'      => 'Count Upload Test',
            'file'       => $fakeFile,
        ])
        ->assertStatus(201);

    // Exactly one object stored in fake provider
    $this->fakeStorage->assertStoredCount(1);
});
