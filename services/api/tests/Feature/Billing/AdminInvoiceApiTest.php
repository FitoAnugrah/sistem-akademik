<?php

use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);

    $this->financeRole = Role::where('name', 'finance')->first();
    $this->adminRole = Role::where('name', 'superadmin')->first();
    $this->studentRole = Role::where('name', 'student')->first();
    $this->lecturerRole = Role::where('name', 'lecturer')->first();

    // 1. Finance User
    $this->financeUser = User::create([
        'name' => 'Finance Staff',
        'email' => 'finance.staff@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->financeUser->roles()->attach($this->financeRole->id);

    // 2. Admin User (has full access including invoices)
    $this->adminUser = User::create([
        'name' => 'Admin Staff',
        'email' => 'admin.staff@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->adminUser->roles()->attach($this->adminRole->id);

    // 3. Unauthorized Users

    $this->studentUser = User::create([
        'name' => 'Student User',
        'email' => 'student.user@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->studentUser->roles()->attach($this->studentRole->id);

    $this->lecturerUser = User::create([
        'name' => 'Lecturer User',
        'email' => 'lecturer.user@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->lecturerUser->roles()->attach($this->lecturerRole->id);

    // Test Student
    $program = Program::first();
    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'program_id' => $program->id,
        'nim' => '2024777001',
        'full_name' => 'Student Test Billing',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);
});

test('non-finance users receive 403 on admin invoice endpoints', function () {
    $endpoints = [
        ['GET', '/api/v1/admin/invoices'],
        ['POST', '/api/v1/admin/invoices'],
        ['GET', '/api/v1/admin/invoices/any-uuid'],
        ['PATCH', '/api/v1/admin/invoices/any-uuid'],
        ['POST', '/api/v1/admin/invoices/any-uuid/cancel'],
        ['POST', '/api/v1/admin/invoices/any-uuid/payments'],
    ];

    foreach ([$this->studentUser, $this->lecturerUser] as $unauthorizedUser) {
        foreach ($endpoints as [$method, $uri]) {
            $response = $this->actingAs($unauthorizedUser)->json($method, $uri, []);
            $response->assertStatus(403);
        }
    }
});

test('admin user can access admin invoice endpoints', function () {
    $this->actingAs($this->adminUser)
        ->getJson('/api/v1/admin/invoices')
        ->assertStatus(200)
        ->assertJson(['success' => true]);
});

test('admin invoice summary aggregates all invoices beyond first page and excludes draft and cancelled from official totals', function () {
    $period = AcademicPeriod::active()->first();

    // 12 paid (12 * 1.000.000 = 12.000.000 billed & paid)
    for ($i = 1; $i <= 12; $i++) {
        Invoice::create([
            'student_id' => $this->student->id,
            'invoice_number' => sprintf('INV/202602/SUM-PAID-%02d', $i),
            'academic_period_id' => $period->id,
            'issued_at' => now()->subDays(10),
            'due_at' => now()->addDays(10),
            'status' => Invoice::STATUS_PAID,
            'subtotal' => 1000000.00,
            'total' => 1000000.00,
            'paid_total' => 1000000.00,
        ]);
    }

    // 8 issued (8 * 2.000.000 = 16.000.000 billed, 0 paid, 16.000.000 remaining)
    for ($i = 1; $i <= 8; $i++) {
        Invoice::create([
            'student_id' => $this->student->id,
            'invoice_number' => sprintf('INV/202602/SUM-ISS-%02d', $i),
            'academic_period_id' => $period->id,
            'issued_at' => now()->subDays(5),
            'due_at' => now()->addDays(15),
            'status' => Invoice::STATUS_ISSUED,
            'subtotal' => 2000000.00,
            'total' => 2000000.00,
            'paid_total' => 0.00,
        ]);
    }

    // 1 partially_paid overdue (3.000.000 billed, 1.000.000 paid, 2.000.000 remaining)
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/SUM-PART-01',
        'academic_period_id' => $period->id,
        'issued_at' => now()->subDays(30),
        'due_at' => now()->subDays(2),
        'status' => Invoice::STATUS_PARTIALLY_PAID,
        'subtotal' => 3000000.00,
        'total' => 3000000.00,
        'paid_total' => 1000000.00,
    ]);

    // 1 overdue (4.000.000 billed, 500.000 paid, 3.500.000 remaining)
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/SUM-OVD-01',
        'academic_period_id' => $period->id,
        'issued_at' => now()->subDays(40),
        'due_at' => now()->subDays(5),
        'status' => Invoice::STATUS_OVERDUE,
        'subtotal' => 4000000.00,
        'total' => 4000000.00,
        'paid_total' => 500000.00,
    ]);

    // 1 draft (must NOT count in billed, paid, remaining, or overdue)
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/SUM-DRF-01',
        'academic_period_id' => $period->id,
        'issued_at' => now()->subDays(20),
        'due_at' => now()->subDays(1),
        'status' => Invoice::STATUS_DRAFT,
        'subtotal' => 7000000.00,
        'total' => 7000000.00,
        'paid_total' => 1000000.00,
    ]);

    // 1 cancelled (must NOT count in billed, paid, remaining, or overdue)
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/SUM-CAN-01',
        'academic_period_id' => $period->id,
        'issued_at' => now()->subDays(5),
        'due_at' => now()->subDays(1),
        'status' => Invoice::STATUS_CANCELLED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 500000.00,
    ]);

    // Finance and Admin are allowed
    foreach ([$this->financeUser, $this->adminUser] as $authorizedUser) {
        $this->actingAs($authorizedUser)
            ->getJson('/api/v1/admin/invoices/summary')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_invoices' => 24,
                    'paid_count' => 12,
                    'unpaid_count' => 10,
                    'overdue_count' => 2,
                    'draft_count' => 1,
                    'cancelled_count' => 1,
                    'total_billed_amount' => 35000000,
                    'total_paid_amount' => 13500000,
                    'total_remaining_balance' => 21500000,
                ],
            ]);
    }

    // Student and Lecturer are forbidden
    foreach ([$this->studentUser, $this->lecturerUser] as $unauthorizedUser) {
        $this->actingAs($unauthorizedUser)
            ->getJson('/api/v1/admin/invoices/summary')
            ->assertStatus(403);
    }
});

test('finance user can list all invoices with filters', function () {
    $period = AcademicPeriod::active()->first();

    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/70001',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
    ]);

    $response = $this->actingAs($this->financeUser)->getJson('/api/v1/admin/invoices');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                '*' => ['id', 'invoice_number', 'status', 'total', 'remaining_balance'],
            ],
            'meta' => ['current_page', 'per_page', 'total'],
        ]);
});

test('finance user can create invoice with items', function () {
    $period = AcademicPeriod::active()->first();

    $payload = [
        'student_id' => $this->student->id,
        'academic_period_id' => $period->id,
        'issued_at' => now()->toDateString(),
        'due_at' => now()->addDays(30)->toDateString(),
        'discount' => 500000.00,
        'notes' => 'Tagihan semester genap',
        'items' => [
            [
                'code' => 'UKT',
                'description' => 'Uang Kuliah Tunggal Golongan 3',
                'quantity' => 1,
                'unit_price' => 5000000.00,
            ],
            [
                'code' => 'LAB',
                'description' => 'Praktikum Cloud Computing',
                'quantity' => 1,
                'unit_price' => 750000.00,
            ],
        ],
    ];

    $response = $this->actingAs($this->financeUser)->postJson('/api/v1/admin/invoices', $payload);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'data' => [
                'subtotal' => 5750000.00,
                'discount' => 500000.00,
                'total' => 5250000.00,
                'status' => 'issued',
                'status_label' => 'Belum Dibayar',
            ],
        ]);

    $this->assertDatabaseHas('invoices', [
        'student_id' => $this->student->id,
        'total' => 5250000.00,
    ]);

    $this->assertDatabaseHas('invoice_items', [
        'code' => 'UKT',
        'unit_price' => 5000000.00,
    ]);
});

test('invoice creation validates required items and positive values', function () {
    // Missing items
    $response = $this->actingAs($this->financeUser)->postJson('/api/v1/admin/invoices', [
        'student_id' => $this->student->id,
        'items' => [],
    ]);
    $response->assertStatus(422);

    // Negative unit price
    $responseNegative = $this->actingAs($this->financeUser)->postJson('/api/v1/admin/invoices', [
        'student_id' => $this->student->id,
        'items' => [
            [
                'code' => 'UKT',
                'description' => 'UKT',
                'quantity' => 1,
                'unit_price' => -1000.00,
            ],
        ],
    ]);
    $responseNegative->assertStatus(422);
});

test('finance user can cancel an invoice with reason', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/70002',
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 3000000.00,
        'total' => 3000000.00,
    ]);

    $response = $this->actingAs($this->financeUser)->postJson("/api/v1/admin/invoices/{$invoice->id}/cancel", [
        'reason' => 'Salah penetapan golongan UKT',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'cancelled',
                'status_label' => 'Dibatalkan',
                'cancellation_reason' => 'Salah penetapan golongan UKT',
            ],
        ]);

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'status' => 'cancelled',
        'cancellation_reason' => 'Salah penetapan golongan UKT',
    ]);
});

test('paid invoice cannot be cancelled without refund process', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/70003',
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_PAID,
        'subtotal' => 3000000.00,
        'total' => 3000000.00,
        'paid_total' => 3000000.00,
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($this->financeUser)->postJson("/api/v1/admin/invoices/{$invoice->id}/cancel", [
        'reason' => 'Mencoba membatalkan invoice lunas',
    ]);

    $response->assertStatus(422);
});

test('finance user can record manual payment verification', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/70004',
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
    ]);

    // 1. Partial payment
    $partialResponse = $this->actingAs($this->financeUser)->postJson("/api/v1/admin/invoices/{$invoice->id}/payments", [
        'amount' => 2000000.00,
        'note' => 'Cicilan pertama via teller bank',
    ]);

    $partialResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'partially_paid',
                'status_label' => 'Dibayar Sebagian',
                'paid_total' => 2000000.00,
                'remaining_balance' => 3000000.00,
            ],
        ]);

    // 2. Full settlement
    $settlementResponse = $this->actingAs($this->financeUser)->postJson("/api/v1/admin/invoices/{$invoice->id}/payments", [
        'amount' => 3000000.00,
        'note' => 'Pelunasan cicilan kedua',
    ]);

    $settlementResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'paid',
                'status_label' => 'Lunas',
                'paid_total' => 5000000.00,
                'remaining_balance' => 0.00,
            ],
        ]);

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'status' => 'paid',
        'paid_total' => 5000000.00,
    ]);
});
