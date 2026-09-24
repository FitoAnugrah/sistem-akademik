<?php

require __DIR__ . '/../services/api/vendor/autoload.php';
$app = require_once __DIR__ . '/../services/api/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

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

// Ensure base seeds
$roleSeeder = new RoleSeeder();
$roleSeeder->run();

$masterSeeder = new AcademicMasterDataSeeder();
$masterSeeder->run();

$studentRole = Role::where('name', 'student')->firstOrFail();
$program = Program::firstOrFail();
$period = AcademicPeriod::firstOrFail();

// Create or update E2E student user
$user = User::updateOrCreate(
    ['email' => 'student.e2e@academic.test'],
    [
        'name' => 'Budi Real E2E Student',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]
);
$user->roles()->syncWithoutDetaching([$studentRole->id]);

$student = Student::updateOrCreate(
    ['user_id' => $user->id],
    [
        'program_id' => $program->id,
        'nim' => '2024E2E001',
        'full_name' => 'Budi Real E2E Student',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]
);

// Delete prior test invoices for clean idempotent runs
$oldInvoices = Invoice::where('invoice_number', 'LIKE', 'INV-E2E-%')->get();
foreach ($oldInvoices as $old) {
    $old->items()->delete();
    \App\Models\PaymentTransaction::where('invoice_id', $old->id)->delete();
    $old->delete();
}
\App\Models\PaymentEvent::where('external_transaction_id', 'LIKE', 'PAY-%')->delete();


// 1. Payable invoice for positive E2E test
$invoice = Invoice::create([
    'student_id' => $student->id,
    'invoice_number' => 'INV-E2E-PAYABLE-01',
    'academic_period_id' => $period->id,
    'issued_at' => now(),
    'due_at' => now()->addDays(14),
    'status' => Invoice::STATUS_ISSUED,
    'subtotal' => 3500000.00,
    'discount' => 0.00,
    'total' => 3500000.00,
    'paid_total' => 0.00,
    'currency' => 'IDR',
]);

InvoiceItem::create([
    'invoice_id' => $invoice->id,
    'code' => 'TUITION_SEMESTER_2',
    'description' => 'Biaya Kuliah Pokok Semester 2',
    'quantity' => 1,
    'unit_price' => 3500000.00,
    'total' => 3500000.00,
]);

// 2. Already paid invoice for negative test (cannot pay paid invoice)
$paidInvoice = Invoice::create([
    'student_id' => $student->id,
    'invoice_number' => 'INV-E2E-PAID-01',
    'academic_period_id' => $period->id,
    'issued_at' => now()->subDays(5),
    'due_at' => now()->addDays(9),
    'paid_at' => now()->subDay(),
    'status' => Invoice::STATUS_PAID,
    'subtotal' => 1500000.00,
    'discount' => 0.00,
    'total' => 1500000.00,
    'paid_total' => 1500000.00,
    'currency' => 'IDR',
]);

// 3. Active invoice specifically for amount mismatch negative test
$mismatchInvoice = Invoice::create([
    'student_id' => $student->id,
    'invoice_number' => 'INV-E2E-MISMATCH-01',
    'academic_period_id' => $period->id,
    'issued_at' => now(),
    'due_at' => now()->addDays(14),
    'status' => Invoice::STATUS_ISSUED,
    'subtotal' => 2000000.00,
    'discount' => 0.00,
    'total' => 2000000.00,
    'paid_total' => 0.00,
    'currency' => 'IDR',
]);

InvoiceItem::create([
    'invoice_id' => $mismatchInvoice->id,
    'code' => 'LAB_FEE',
    'description' => 'Biaya Praktikum Laboratorium',
    'quantity' => 1,
    'unit_price' => 2000000.00,
    'total' => 2000000.00,
]);

// Generate persistent token for E2E testing
$user->tokens()->delete();
$token = $user->createToken('e2e-token')->plainTextToken;

echo json_encode([
    'success' => true,
    'user' => [
        'email' => $user->email,
        'password' => 'password123',
    ],
    'api_token' => $token,
    'student_id' => $student->id,
    'payable_invoice' => [
        'id' => $invoice->id,
        'invoice_number' => $invoice->invoice_number,
        'amount' => (float) $invoice->total,
        'status' => $invoice->status,
    ],
    'paid_invoice' => [
        'id' => $paidInvoice->id,
        'invoice_number' => $paidInvoice->invoice_number,
        'status' => $paidInvoice->status,
    ],
    'mismatch_invoice' => [
        'id' => $mismatchInvoice->id,
        'invoice_number' => $mismatchInvoice->invoice_number,
        'amount' => (float) $mismatchInvoice->total,
        'status' => $mismatchInvoice->status,
    ],
], JSON_PRETTY_PRINT);
