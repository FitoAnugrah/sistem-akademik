<?php

use App\Contracts\PaymentGatewayInterface;
use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\Payment\ExistingVm3GatewayService;
use Database\Seeders\AcademicMasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        AcademicMasterDataSeeder::class,
    ]);

    $studentRole = Role::where('name', 'student')->first();
    $program = Program::first();
    $period = AcademicPeriod::first();

    $this->studentUser = User::create([
        'name' => 'Budi Gateway Tester',
        'email' => 'budi.gateway@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->studentUser->roles()->attach($studentRole->id);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'program_id' => $program->id,
        'nim' => '2024999001',
        'full_name' => 'Budi Gateway Tester',
        'gender' => 'L',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    $this->otherUser = User::create([
        'name' => 'Siti Gateway Tester',
        'email' => 'siti.gateway@academic.test',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);
    $this->otherUser->roles()->attach($studentRole->id);

    $this->otherStudent = Student::create([
        'user_id' => $this->otherUser->id,
        'program_id' => $program->id,
        'nim' => '2024999002',
        'full_name' => 'Siti Gateway Tester',
        'gender' => 'P',
        'entry_year' => 2024,
        'current_semester' => 2,
        'academic_status' => 'active',
    ]);

    $this->period = $period;
    $this->testSecret = 'test-secret-key-12345';

    config([
        'services.payment.webhook_secret' => $this->testSecret,
        'services.payment.base_url' => 'http://vm3-gateway.test:3001',
        'services.payment.checkout_base_url' => 'http://vm3-gateway.test:3000',
        'services.payment_gateway.webhook_secret' => $this->testSecret,
        'services.payment_gateway.base_url' => 'http://vm3-gateway.test:3001',
        'services.payment_gateway.checkout_url' => 'http://vm3-gateway.test:3000',
    ]);

    $gateway = new ExistingVm3GatewayService(
        'http://vm3-gateway.test:3001',
        'test-api-key',
        $this->testSecret,
        'http://vm3-gateway.test:3000'
    );
    $this->app->instance(PaymentGatewayInterface::class, $gateway);
});

test('unauthenticated user cannot initiate payment', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-TEST-001',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'discount' => 0.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $response = $this->postJson("/api/v1/invoices/{$invoice->id}/pay");

    $response->assertStatus(401);
});

test('student cannot initiate payment on another student invoice (IDOR prevented)', function () {
    $invoice = Invoice::create([
        'student_id' => $this->otherStudent->id,
        'invoice_number' => 'INV-TEST-002',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5000000.00,
        'discount' => 0.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $response = $this->actingAs($this->studentUser)
        ->postJson("/api/v1/invoices/{$invoice->id}/pay");

    $response->assertStatus(403)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Anda tidak memiliki otorisasi untuk membayar tagihan ini.');
});

test('cannot initiate payment on non-payable invoices (draft, paid, cancelled)', function () {
    $draftInvoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-TEST-DRAFT',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_DRAFT,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $paidInvoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-TEST-PAID',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_PAID,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 5000000.00,
        'currency' => 'IDR',
    ]);

    $cancelledInvoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-TEST-CANCELLED',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_CANCELLED,
        'subtotal' => 5000000.00,
        'total' => 5000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $this->actingAs($this->studentUser)
        ->postJson("/api/v1/invoices/{$draftInvoice->id}/pay")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tagihan belum diterbitkan.');

    $this->actingAs($this->studentUser)
        ->postJson("/api/v1/invoices/{$paidInvoice->id}/pay")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tagihan ini sudah lunas.');

    $this->actingAs($this->studentUser)
        ->postJson("/api/v1/invoices/{$cancelledInvoice->id}/pay")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tagihan ini telah dibatalkan.');
});

test('student successfully initiates payment with existing VM3 gateway adapter', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-PAY-01',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5500000.00,
        'total' => 5500000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    // Mock HTTP call to VM3 bridge server
    Http::fake([
        'http://vm3-gateway.test:3001/api/v1/payment' => Http::response([
            'success' => true,
            'data' => [
                'transaction_id' => 'PAY-20260923-001',
                'checkout_token' => 'tok_secure_random_abc123xyz789',
                'checkout_url' => 'http://vm3-gateway.test:3000/checkout?token=tok_secure_random_abc123xyz789',
                'status' => 'PENDING',
                'amount' => 5500000,
                'bill_code' => 'INV-2026-PAY-01',
                'expired_at' => now()->addHours(24)->toIso8601String(),
            ]
        ], 201),
    ]);

    $response = $this->actingAs($this->studentUser)
        ->postJson("/api/v1/invoices/{$invoice->id}/pay");

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.transaction_id', 'PAY-20260923-001')
        ->assertJsonPath('data.checkout_token', 'tok_secure_random_abc123xyz789')
        ->assertJsonPath('data.amount', 5500000);

    // Verify VM1 payment_transactions record created
    $this->assertDatabaseHas('payment_transactions', [
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-20260923-001',
        'checkout_token' => 'tok_secure_random_abc123xyz789',
        'status' => 'pending',
        'amount' => 5500000,
    ]);
});

test('webhook rejects invalid signature with 401', function () {
    $payload = [
        'event' => 'payment.success',
        'transaction_id' => 'PAY-20260923-001',
        'bill_code' => 'INV-2026-PAY-01',
        'amount' => 5500000,
        'status' => 'SUCCESS',
    ];

    $response = $this->postJson('/api/v1/webhooks/payment', $payload, [
        'X-Callback-Signature' => 'invalid-signature-hash',
    ]);

    $response->assertStatus(401)
        ->assertJsonPath('message', 'Invalid signature.');
});

test('webhook rejects unknown invoice with 404', function () {
    $payload = [
        'event' => 'payment.success',
        'transaction_id' => 'PAY-NONEXISTENT',
        'bill_code' => 'INV-NONEXISTENT',
        'amount' => 5500000,
        'status' => 'SUCCESS',
    ];

    $content = json_encode($payload);
    $signature = hash_hmac('sha256', $content, $this->testSecret);

    $response = $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => $signature,
        ],
        $content
    );

    $response->assertStatus(404);
});

test('webhook rejects amount mismatch with 422', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-MISMATCH',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 5500000.00,
        'total' => 5500000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    PaymentTransaction::create([
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-20260923-MISMATCH',
        'checkout_token' => 'tok_mismatch_123',
        'status' => 'pending',
        'amount' => 5500000,
    ]);

    $payload = [
        'event' => 'payment.success',
        'transaction_id' => 'PAY-20260923-MISMATCH',
        'bill_code' => 'INV-2026-MISMATCH',
        'amount' => 1000000, // Mismatched amount!
        'status' => 'SUCCESS',
    ];

    $content = json_encode($payload);
    $signature = hash_hmac('sha256', $content, $this->testSecret);

    $response = $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => $signature,
        ],
        $content
    );

    $response->assertStatus(422)
        ->assertJsonPath('success', false);
});

test('valid webhook settles payment transaction, records invoice payment, and updates invoice to paid', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-SETTLE-01',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 4500000.00,
        'total' => 4500000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $pt = PaymentTransaction::create([
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-20260923-SETTLE',
        'checkout_token' => 'tok_settle_abc',
        'status' => 'pending',
        'amount' => 4500000,
    ]);

    $payload = [
        'event' => 'payment.success',
        'transaction_id' => 'PAY-20260923-SETTLE',
        'bill_code' => 'INV-2026-SETTLE-01',
        'amount' => 4500000,
        'status' => 'SUCCESS',
        'payment_method' => 'VA BNI',
        'paid_at' => now()->toIso8601String(),
    ];

    $content = json_encode($payload);
    $signature = hash_hmac('sha256', $content, $this->testSecret);

    $response = $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => $signature,
        ],
        $content
    );

    $response->assertStatus(200)
        ->assertJsonPath('success', true);

    // Verify PaymentTransaction updated to paid
    $pt->refresh();
    expect($pt->status)->toBe('paid');
    expect($pt->payment_method)->toBe('VA BNI');

    // Verify Invoice updated to PAID
    $invoice->refresh();
    expect($invoice->status)->toBe(Invoice::STATUS_PAID);
    expect((float) $invoice->remaining_balance)->toEqual(0.0);
    expect((float) $invoice->paid_total)->toEqual(4500000.0);

    // Verify PaymentEvent recorded
    $this->assertDatabaseHas('payment_events', [
        'event_id' => 'PAY-20260923-SETTLE_SUCCESS',
        'external_transaction_id' => 'PAY-20260923-SETTLE',
        'status' => 'processed',
    ]);
});

test('webhook handles idempotency correctly on duplicate delivery', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-IDEM-01',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 3000000.00,
        'total' => 3000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $pt = PaymentTransaction::create([
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-20260923-IDEM',
        'checkout_token' => 'tok_idem_123',
        'status' => 'pending',
        'amount' => 3000000,
    ]);

    $payload = [
        'event' => 'payment.success',
        'transaction_id' => 'PAY-20260923-IDEM',
        'bill_code' => 'INV-2026-IDEM-01',
        'amount' => 3000000,
        'status' => 'SUCCESS',
        'payment_method' => 'QRIS',
    ];

    $content = json_encode($payload);
    $signature = hash_hmac('sha256', $content, $this->testSecret);

    // First delivery
    $r1 = $this->call('POST', '/api/v1/webhooks/payment', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CALLBACK_SIGNATURE' => $signature,
    ], $content);
    $r1->assertStatus(200);

    // Second delivery (duplicate)
    $r2 = $this->call('POST', '/api/v1/webhooks/payment', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CALLBACK_SIGNATURE' => $signature,
    ], $content);
    $r2->assertStatus(200)->assertJsonPath('success', true);

    // Ensure payment wasn't recorded twice
    $invoice->refresh();
    expect((float) $invoice->paid_total)->toEqual(3000000.0);
});

test('student can query own payment status with IDOR protection', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-STATUS-01',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 2000000.00,
        'total' => 2000000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $pt = PaymentTransaction::create([
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-STATUS-101',
        'checkout_token' => 'tok_status_101',
        'status' => 'pending',
        'amount' => 2000000,
    ]);

    // Student owner can query
    $resp = $this->actingAs($this->studentUser)
        ->getJson('/api/v1/payments/PAY-STATUS-101/status');

    $resp->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.transaction_id', 'PAY-STATUS-101')
        ->assertJsonPath('data.status', 'pending');

    // Other student is forbidden (IDOR protection)
    $respOther = $this->actingAs($this->otherUser)
        ->getJson('/api/v1/payments/PAY-STATUS-101/status');

    $respOther->assertStatus(403);
});

test('reconciliation command settles pending transactions when gateway confirms payment', function () {
    $invoice = Invoice::create([
        'student_id' => $this->student->id,
        'invoice_number' => 'INV-2026-RECON-01',
        'academic_period_id' => $this->period->id,
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'status' => Invoice::STATUS_ISSUED,
        'subtotal' => 4500000.00,
        'total' => 4500000.00,
        'paid_total' => 0.00,
        'currency' => 'IDR',
    ]);

    $pt = PaymentTransaction::create([
        'invoice_id' => $invoice->id,
        'external_transaction_id' => 'PAY-RECON-555',
        'checkout_token' => 'tok_recon_555',
        'status' => 'pending',
        'amount' => 4500000,
    ]);
    $pt->forceFill(['created_at' => now()->subMinutes(30)])->save();

    // Mock HTTP get to gateway status
    Http::fake([
        '*/api/v1/payment/PAY-RECON-555' => Http::response([
            'success' => true,
            'data' => [
                'transaction_id' => 'PAY-RECON-555',
                'status' => 'SUCCESS',
                'amount' => 4500000,
            ],
        ], 200),
    ]);

    $this->artisan('payments:reconcile', ['--minutes' => 15])
        ->expectsOutputToContain('Reconciliation complete')
        ->assertExitCode(0);

    $pt->refresh();
    $invoice->refresh();

    expect($pt->status)->toBe('paid');
    expect($invoice->status)->toBe(Invoice::STATUS_PAID);
    expect((float) $invoice->paid_total)->toEqual(4500000.0);
});
