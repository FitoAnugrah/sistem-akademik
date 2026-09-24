<?php

use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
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

    $studentRole = Role::where('name', 'student')->first();
    $program = Program::first();

    // Primary test student
    $this->studentUser = User::create([
        'name' => 'Ahmad Mahasiswa Billing',
        'email' => 'ahmad.billing@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->studentUser->roles()->attach($studentRole->id);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'program_id' => $program->id,
        'nim' => '2024888001',
        'full_name' => 'Ahmad Mahasiswa Billing',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    // Secondary student for IDOR testing
    $this->otherUser = User::create([
        'name' => 'Budi Mahasiswa Lain',
        'email' => 'budi.lain@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->otherUser->roles()->attach($studentRole->id);

    $this->otherStudent = Student::create([
        'user_id' => $this->otherUser->id,
        'program_id' => $program->id,
        'nim' => '2024888002',
        'full_name' => 'Budi Mahasiswa Lain',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);
});

test('unauthenticated request to billing endpoints returns 401', function () {
    $this->getJson('/api/v1/invoices')->assertStatus(401);
    $this->getJson('/api/v1/invoices/any-uuid')->assertStatus(401);
    $this->getJson('/api/v1/invoices/any-uuid/items')->assertStatus(401);
});

test('authenticated student can list own invoices and drafts are excluded', function () {
    $period = AcademicPeriod::active()->first();

    // 1. Issued invoice for primary student
    $invoice1 = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/10001',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'discount' => 0.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
    ]);
    $invoice1->items()->create([
        'code' => 'UKT',
        'description' => 'Uang Kuliah Tunggal Semester 2',
        'quantity' => 1,
        'unit_price' => 5000000.00,
        'total' => 5000000.00,
    ]);

    // 2. Draft invoice for primary student (must NOT be returned)
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/10002',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_DRAFT,
        'subtotal' => 1000000.00,
        'total' => 1000000.00,
    ]);

    // 3. Invoice belonging to other student (must NOT be returned)
    Invoice::create([
        'student_id' => $this->otherStudent->id,
        'invoice_number' => 'INV/202602/10003',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(20),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
    ]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/invoices');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $items = $response->json('data');
    expect($items)->toHaveCount(1)
        ->and($items[0]['invoice_number'])->toBe('INV/202602/10001')
        ->and($items[0]['status'])->toBe('issued')
        ->and($items[0]['status_label'])->toBe('Belum Dibayar')
        ->and($items[0]['remaining_balance'])->toEqual(5000000.00);

    $meta = $response->json('meta');
    expect($meta['total_unpaid'])->toEqual(5000000.00)
        ->and($meta['formatted_total_unpaid'])->toBe('Rp 5.000.000');
});

test('student can view own invoice detail with items', function () {
    $period = AcademicPeriod::active()->first();

    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/20001',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(25),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5500000.00,
        'discount' => 500000.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
        'notes' => 'Catatan tagihan',
    ]);

    $invoice->items()->createMany([
        [
            'code' => 'UKT',
            'description' => 'Uang Kuliah Tunggal (UKT)',
            'quantity' => 1,
            'unit_price' => 5000000.00,
            'total' => 5000000.00,
        ],
        [
            'code' => 'LAB',
            'description' => 'Biaya Praktikum Lab',
            'quantity' => 1,
            'unit_price' => 500000.00,
            'total' => 500000.00,
        ],
    ]);

    $response = $this->actingAs($this->studentUser)->getJson("/api/v1/invoices/{$invoice->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $invoice->id,
                'invoice_number' => 'INV/202602/20001',
                'status' => 'issued',
                'status_label' => 'Belum Dibayar',
                'total' => 5000000.00,
                'formatted_total' => 'Rp 5.000.000',
                'is_payable' => true,
            ],
        ]);

    $items = $response->json('data.items');
    expect($items)->toHaveCount(2);

    // Also test separate items endpoint
    $itemsResponse = $this->actingAs($this->studentUser)->getJson("/api/v1/invoices/{$invoice->id}/items");
    $itemsResponse->assertStatus(200);
    expect($itemsResponse->json('data'))->toHaveCount(2);
});

test('IDOR protection: student cannot view another student invoice', function () {
    $period = AcademicPeriod::active()->first();

    $otherInvoice = Invoice::create([
        'student_id' => $this->otherStudent->id,
        'invoice_number' => 'INV/202602/30001',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(15),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 4500000.00,
        'total' => 4500000.00,
    ]);

    // Primary student attempts to view other student's invoice
    $response = $this->actingAs($this->studentUser)->getJson("/api/v1/invoices/{$otherInvoice->id}");
    $response->assertStatus(403);

    // Primary student attempts to view other student's invoice items
    $itemsResponse = $this->actingAs($this->studentUser)->getJson("/api/v1/invoices/{$otherInvoice->id}/items");
    $itemsResponse->assertStatus(403);
});

test('student cannot view draft invoice detail', function () {
    $draftInvoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/40001',
        'issued_at' => now(),
        'due_at' => now()->addDays(30),
        'status' => Invoice::STATUS_DRAFT,
        'subtotal' => 2000000.00,
        'total' => 2000000.00,
    ]);

    $response = $this->actingAs($this->studentUser)->getJson("/api/v1/invoices/{$draftInvoice->id}");
    $response->assertStatus(403);
});

test('student invoices can be filtered by status and period', function () {
    $period1 = AcademicPeriod::active()->first();
    $period2 = AcademicPeriod::where('id', '!=', $period1->id)->first();

    // Active period issued invoice
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/50001',
        'academic_period_id' => $period1->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(10),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
    ]);

    // Older period paid invoice
    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202509/50002',
        'academic_period_id' => $period2?->id,
        'issued_at' => now()->subMonths(6),
        'due_at' => now()->subMonths(5),
        'status' => Invoice::STATUS_PAID,
        'subtotal' => 4500000.00,
        'total' => 4500000.00,
        'paid_total' => 4500000.00,
        'paid_at' => now()->subMonths(5),
    ]);

    // Filter by status=paid
    $responsePaid = $this->actingAs($this->studentUser)->getJson('/api/v1/invoices?status=paid');
    $responsePaid->assertStatus(200);
    expect($responsePaid->json('data'))->toHaveCount(1)
        ->and($responsePaid->json('data.0.status'))->toBe('paid');

    // Filter by status=issued
    $responseIssued = $this->actingAs($this->studentUser)->getJson('/api/v1/invoices?status=issued');
    $responseIssued->assertStatus(200);
    expect($responseIssued->json('data'))->toHaveCount(1)
        ->and($responseIssued->json('data.0.status'))->toBe('issued');
});

test('student dashboard reflects live billing data when invoice exists', function () {
    $period = AcademicPeriod::active()->first();

    Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV/202602/60001',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(15),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
    ]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/dashboard/summary');

    $response->assertStatus(200);
    $kpi = $response->json('data.kpi');
    expect($kpi['active_billing']['is_available'])->toBeTrue()
        ->and($kpi['active_billing']['value'])->toBe('Rp 5.000.000');

    $billing = $response->json('data.billing');
    expect($billing['is_available'])->toBeTrue()
        ->and($billing['status'])->toBe('issued');
});
