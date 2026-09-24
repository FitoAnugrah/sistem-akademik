<?php

use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);
});

test('invoice can be created with valid attributes and has items relationship', function () {
    $student = Student::factory()->create();
    $period = AcademicPeriod::active()->first();

    $invoice = Invoice::create([
        'student_id' => $student->id,
        'invoice_number' => 'INV/' . now()->format('Ym') . '/99991',
        'academic_period_id' => $period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(30),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'discount' => 500000.00,
        'total' => 4500000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
        'notes' => 'Test invoice note',
    ]);

    $invoice->items()->create([
        'code' => 'UKT',
        'description' => 'Uang Kuliah Tunggal Semester 2',
        'quantity' => 1,
        'unit_price' => 5000000.00,
        'total' => 5000000.00,
    ]);

    expect(Str::isUuid($invoice->id))->toBeTrue()
        ->and($invoice->student_id)->toBe($student->id)
        ->and($invoice->remaining_balance)->toBe(4500000.00)
        ->and($invoice->isPayable())->toBeTrue()
        ->and($invoice->isOverdue())->toBeFalse()
        ->and($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->code)->toBe('UKT');
});

test('invoice remaining balance accurately computes partial payments', function () {
    $student = Student::factory()->create();

    $invoice = Invoice::create([
        'student_id' => $student->id,
        'invoice_number' => 'INV/' . now()->format('Ym') . '/99992',
        'issued_at' => now(),
        'due_at' => now()->addDays(30),
        'status' => Invoice::STATUS_PARTIALLY_PAID,
        'subtotal' => 4000000.00,
        'discount' => 0.00,
        'total' => 4000000.00,
        'paid_total' => 1500000.00,
        'currency' => 'IDR',
    ]);

    expect($invoice->remaining_balance)->toBe(2500000.00)
        ->and($invoice->isPayable())->toBeTrue()
        ->and($invoice->status)->toBe(Invoice::STATUS_PARTIALLY_PAID);
});

test('invoice overdue detection identifies past due date unpaid invoices', function () {
    $student = Student::factory()->create();

    $overdueInvoice = Invoice::create([
        'student_id' => $student->id,
        'invoice_number' => 'INV/' . now()->subMonths(2)->format('Ym') . '/99993',
        'issued_at' => now()->subDays(60),
        'due_at' => now()->subDays(10),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 3000000.00,
        'discount' => 0.00,
        'total' => 3000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    expect($overdueInvoice->isOverdue())->toBeTrue()
        ->and($overdueInvoice->getStatusLabel())->toBe('Jatuh Tempo');
});

test('invalid invoice status is rejected by model validation', function () {
    $student = Student::factory()->create();

    expect(fn () => Invoice::create([
        'student_id' => $student->id,
        'invoice_number' => 'INV/' . now()->format('Ym') . '/99994',
        'issued_at' => now(),
        'due_at' => now()->addDays(30),
        'status' => 'bogus_status',
        'subtotal' => 1000.00,
        'total' => 1000.00,
    ]))->toThrow(InvalidArgumentException::class);
});
