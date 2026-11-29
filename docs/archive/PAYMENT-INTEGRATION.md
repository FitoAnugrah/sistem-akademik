# Payment Gateway Integration Contract

## 0. Domain Separation: Phase 7 (Billing & Invoicing) vs Phase 8 (Payment Gateway)

- **Phase 7 (Implemented)**:
  - Establishes the authoritative `Invoice` and `InvoiceItem` schema, lifecycle states (`draft`, `issued`, `partially_paid`, `paid`, `overdue`, `cancelled`), and balance calculations.
  - Implements administrative creation, updating, cancellation, and manual settlement verification.
  - Implements student invoice listing, detail viewing, itemization, and IDOR protection.
  - No payment gateway credentials, endpoints, or webhooks are active in Phase 7.
- **Phase 8 (Pending Implementation)**:
  - Integrates `PaymentGatewayInterface` with the project owner's existing payment gateway.
  - Creates online payment transactions, renders checkout instructions (VA/QRIS), receives signed webhooks, and settles invoices automatically.

## 1. Important

Payment gateway sudah dibuat oleh project owner.

AI Agent **dilarang menebak endpoint, signature, payload, response, header, atau status code gateway**.

Masukkan detail gateway aktual di bagian "Provider Mapping" sebelum production.

## 2. Internal abstraction

Backend harus punya interface/service seperti:

```php
interface PaymentGatewayInterface
{
    public function createPayment(PaymentRequest $request): PaymentResult;

    public function getPaymentStatus(string $externalId): PaymentStatus;

    public function cancelPayment(string $externalId): void;

    public function verifyWebhook(array $headers, string $rawBody): bool;

    public function parseWebhook(array $headers, string $rawBody): PaymentWebhookEvent;
}
```

Implementasi:
```text
PaymentGatewayInterface
       |
       +--> ExistingGatewayService
```

Jangan menyebarkan logic provider-specific ke controller.

## 3. Payment lifecycle

```text
Invoice issued
   |
   v
Student clicks Pay
   |
   v
Backend validates invoice
   |
   v
Create local payment transaction
   |
   v
Call existing gateway
   |
   v
Store external transaction ID
   |
   v
Return checkout/instruction
   |
   v
Student pays
   |
   v
Gateway webhook
   |
   v
Verify signature
   |
   v
Check event idempotency
   |
   v
Update transaction
   |
   v
Update invoice
   |
   v
Create audit event
   |
   v
Notify student
```

## 4. Do not trust redirect

Redirect callback dari browser hanya untuk UX.

Sumber kebenaran:
1. verified webhook
2. backend status query ke gateway sebagai fallback/reconciliation

## 5. Idempotency

Webhook:
- provider event ID unique.
- Jika event sudah diproses, jangan apply mutation kedua kali.
- Simpan payload audit/reconciliation sesuai kebutuhan.

Payment creation:
- client request dapat memiliki idempotency key.
- Jangan membuat duplicate transaction ketika retry terjadi.

## 6. Security

Webhook wajib:
- HTTPS production
- signature verification
- timestamp/replay protection jika provider mendukung
- raw body verification
- allowlist IP hanya bila provider menyediakan IP range resmi dan pemeliharaannya jelas

Jangan:
- menerima status `paid` dari frontend
- percaya amount dari browser tanpa membandingkan invoice
- menaruh secret di frontend

## 7. Amount validation

Saat callback:
```text
provider amount == local transaction amount
provider currency == local currency
provider transaction == expected external transaction
invoice still payable/compatible
```

Bila mismatch:
- jangan tandai paid.
- log security/payment anomaly.
- buat reconciliation case.

## 8. Reconciliation

Buat scheduled job:
`ReconcilePendingPayments`

Tujuan:
- mencari transaksi pending terlalu lama,
- query status provider,
- memperbaiki transaksi yang webhook-nya hilang,
- menandai anomaly.

## 9. Provider Mapping: VM3 Existing Payment Gateway

### Architectural Boundary Clarification
> **IMPORTANT DATABASE BOUNDARY CLARIFICATION**:
> - **VM3** owns the authoritative Payment Gateway transaction database.
> - **VM1** `payment_transactions` and `payment_events` are ONLY integration, reference, reconciliation, and audit records.
> - They must NOT become a second authoritative copy of VM3's gateway transaction state.
> - VM1 must never independently mutate VM3 transaction state by writing directly to a VM3 database.
> - VM3 remains authoritative for gateway transaction status, while VM1 remains authoritative for student billing and invoice balances.

### Configuration (`services/api/.env`)
- `PAYMENT_BASE_URL`: `http://127.0.0.1:3001` (VM3 bridge server)
- `PAYMENT_CHECKOUT_BASE_URL`: `http://127.0.0.1:3000` (VM3 React SPA)
- `PAYMENT_API_KEY`: Server-to-server key for VM1 to VM3 calls
- `PAYMENT_WEBHOOK_SECRET`: HMAC-SHA256 secret shared between VM3 bridge and VM1

### Create Payment (VM1 Backend -> VM3 Bridge Server)
- **Method**: `POST`
- **Path**: `/api/v1/payment`
- **Headers**:
  - `Content-Type: application/json`
  - `X-Api-Key: {PAYMENT_API_KEY}`
- **Request Body**:
  ```json
  {
    "student_id": "STU-UUID",
    "student_name": "Nama Mahasiswa",
    "bill_code": "INV-2026-001",
    "amount": 5000000.00,
    "description": "Pembayaran Tagihan INV-2026-001"
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "data": {
      "transaction_id": "PAY-20260923-101",
      "checkout_token": "tok_9f3b8c4d2e1a...",
      "checkout_url": "http://127.0.0.1:3000/checkout?token=tok_9f3b8c4d2e1a...",
      "status": "PENDING",
      "amount": 5000000.00,
      "bill_code": "INV-2026-001",
      "expired_at": "2026-09-24T12:00:00.000Z"
    }
  }
  ```
- **Security**: The sequential transaction ID is NOT used in the checkout URL. Instead, a cryptographically random `checkout_token` is generated to prevent enumeration attacks.

### Checkout Flow (Student Browser -> VM3 SPA & Bridge)
1. Student clicks **Bayar Tagihan Ini** in SIAKAD (`/billing/[id]`).
2. SIAKAD requests payment creation via `POST /api/v1/invoices/{id}/pay`.
3. Student is redirected to VM3 SPA: `http://127.0.0.1:3000/checkout?token={checkout_token}`.
4. SPA loads authoritative transaction data via `GET /api/v1/checkout/:token`.
5. Student selects payment method (QRIS, VA BNI, VA Mandiri, dll.) and submits via `PUT /api/v1/checkout/:token/submit`.

### Webhook Dispatch (VM3 Bridge -> VM1 Backend Server-to-Server)
- **Endpoint**: `POST /api/v1/webhooks/payment` (alias: `POST /api/payment-callback`)
- **Headers**:
  - `Content-Type: application/json`
  - `X-Callback-Signature: {hmac_sha256_hex}`
  - `X-Event-Id: {transaction_id}_{status}`
  - `X-Callback-Timestamp: {unix_timestamp}`
- **Payload**:
  ```json
  {
    "event": "payment.success",
    "transaction_id": "PAY-20260923-101",
    "bill_code": "INV-2026-001",
    "amount": 5000000.00,
    "status": "SUCCESS",
    "payment_method": "QRIS",
    "student_id": "STU-UUID",
    "paid_at": "2026-09-23T12:05:00.000Z"
  }
  ```
- **Verification on VM1**:
  - Cryptographic HMAC-SHA256 computed on raw request body using `PAYMENT_WEBHOOK_SECRET`.
  - Replay protection window $\le 300$ seconds when timestamp is provided.
  - Idempotency check via `PaymentEvent` table (`event_id`).
  - Strict invoice balance matching (`abs(amount - remaining_balance) < 0.01`).
  - Invoice status transitioned to `paid` and `paid_total` updated via `InvoiceService`.

### Get Status (Reconciliation & Polling)
- **Method**: `GET`
- **Path**: `/api/v1/payment/:trxId`
- **Headers**: `X-Api-Key: {PAYMENT_API_KEY}`
- **Response mapping**:
  - `SUCCESS` / `PAID` $\rightarrow$ `paid`
  - `PENDING` / `PENDING_VERIFICATION` $\rightarrow$ `pending`
  - `FAILED` $\rightarrow$ `failed`
  - `CANCELLED` $\rightarrow$ `cancelled`
  - `EXPIRED` $\rightarrow$ `expired`

### Reconciliation Job
- **Artisan Command**: `php artisan payments:reconcile {--minutes=15}`
- Queries pending local `PaymentTransaction` records created more than specified minutes ago, queries the VM3 status endpoint, and settles invoices where the gateway reports success.

## 10. Normalized status

Map provider-specific status ke:

```text
pending
processing
paid
failed
expired
cancelled
refunded
```

## 11. Test Cases & Verification Results

All automated tests in `services/api/tests/Feature/Payment/PaymentIntegrationTest.php`:
- `test_unauthenticated_user_cannot_initiate_payment` [PASSED]
- `test_student_cannot_initiate_payment_on_another_student_invoice` (IDOR) [PASSED]
- `test_cannot_initiate_payment_on_non_payable_invoices` [PASSED]
- `test_student_successfully_initiates_payment_with_existing_vm3_gateway` [PASSED]
- `test_webhook_rejects_invalid_signature_with_401` [PASSED]
- `test_webhook_rejects_unknown_invoice_with_404` [PASSED]
- `test_webhook_rejects_amount_mismatch_with_422` [PASSED]
- `test_valid_webhook_settles_payment_transaction_and_invoice` [PASSED]
- `test_webhook_handles_idempotency_correctly_on_duplicate_delivery` [PASSED]
- `test_student_can_query_own_payment_status_with_idor_protection` [PASSED]
- `test_reconciliation_command_settles_pending_transactions` [PASSED]

Wajib:
- success payment
- failed payment
- expired payment
- duplicate webhook
- out-of-order webhook
- amount mismatch
- invalid signature
- unknown event
- provider timeout
- gateway 5xx
- user refresh during checkout
