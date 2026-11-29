# PHASE 8 — PAYMENT GATEWAY (VM3) AUDIT & COMPATIBILITY REPORT

**Target Repository**: [`muhamadabyanfurqan3-ops/vm3-payment-cloud`](https://github.com/muhamadabyanfurqan3-ops/vm3-payment-cloud)  
**Inspection Date**: 2026-09-23  
**Status**: COMPLETE REPOSITORY AUDIT (NO CODE MODIFIED YET)  
**Objective**: Audit the existing Payment Gateway implementation on VM3, map its actual behavior against VM1 SIAKAD Billing requirements, and determine the exact integration gap.

---

## 1. Existing VM3 Architecture

### Technology Stack & Nature
- **Framework**: React 19 (`^19.0.0`), Vite (`^6.2.0`), Tailwind CSS v4 (`^4.0.0`), Lucide React (`^1.16.0`).
- **Language / Runtime**: JavaScript (ESM, React JSX). Runs entirely client-side in the browser.
- **Application Type**: Single Page Application (SPA) dashboard & simulation engine.
- **State & Persistence**:
  - React Context (`StoreContext` in `src/data/store.jsx`).
  - Browser `localStorage` keys: `vm3_trx_v2` (transactions) and `vm3_logs_v2` (API logs).
  - No active database server (no PostgreSQL, MariaDB, or SQLite daemon) is present in the repository code.
- **Target Infrastructure Context**:
  - Hosted on **VM3** (`10.0.2.18`) inside Proxmox VE 8.2 (`pve-campus-srv01`, virtual bridge `vmbr0`, subnet `10.0.2.0/24`).
  - Pre-built distribution bundle exists in `dist/` ready to be served by Nginx on VM3.

---

## 2. Existing VM3 Endpoints (Documented & Simulated)

VM3 does not run a standalone Express/Fastify/PHP backend in this repo. However, it explicitly defines and simulates the following REST API endpoints via `src/data/store.jsx`, `src/data/mockData.js`, and `src/pages/SimulationView.jsx`:

| Endpoint | Method | Role / Direction | Purpose | Existing Handler in VM3 |
|---|---|---|---|---|
| `/api/v1/payment` | `POST` | Inbound (from VM1) | Create new payment order | `studentInitiatePayment()` in `store.jsx` (creates `PENDING` trx in `localStorage`) |
| `/api/v1/payment/{id}/submit` | `PUT` | Inbound (from Student UI) | Submit payment method choice | `studentSubmitPayment()` in `store.jsx` (transitions to `PENDING_VERIFICATION`) |
| `http://10.0.2.16:8080/api/payment-callback` | `POST` | Outbound (to VM1) | Webhook callback delivering payment result | Simulated via `setTimeout` in `adminSimulateSuccess` / `adminSimulateFailed` in `store.jsx` |

---

## 3. Existing VM3 Request & Response Formats

### A. Payment Order Creation (`POST /api/v1/payment`)
- **Incoming Request Body (from VM1)**:
  ```json
  {
    "student_id": "2024099001",
    "student_name": "Mahasiswa Development",
    "bill_code": "UKT-20252-001",
    "amount": 2500000,
    "description": "UKT Semester Genap 2025/2026",
    "callback_url": "http://10.0.2.16:8080/api/payment-callback"
  }
  ```
- **Response Body (from VM3)**:
  ```json
  {
    "transaction_id": "PAY-20260920-001",
    "status": "PENDING",
    "message": "Payment order created. Awaiting student settlement."
  }
  ```

### B. Payment Submission (`PUT /api/v1/payment/{id}/submit`)
- **Incoming Request Body**:
  ```json
  {
    "transaction_id": "PAY-20260920-001",
    "payment_method": "Virtual Account BNI",
    "action": "STUDENT_SUBMITTED"
  }
  ```
- **Response Body**:
  ```json
  {
    "status": "PENDING_VERIFICATION",
    "message": "Payment submitted. Awaiting admin verification."
  }
  ```

### C. Webhook Callback to VM1 (`POST {callback_url}`)
- **Payload on Success**:
  ```json
  {
    "transaction_id": "PAY-20260920-002",
    "student_id": "20260001",
    "bill_code": "UKT-20252-002",
    "amount": 2500000,
    "status": "SUCCESS",
    "academic_status": "LUNAS",
    "settlement_time": "2026-09-20 21:20:04"
  }
  ```
- **Payload on Failure**:
  ```json
  {
    "transaction_id": "PAY-20260920-004",
    "student_id": "2024099088",
    "status": "FAILED",
    "reason": "SIMULATED_FAILURE",
    "time": "2026-09-20 18:45:00"
  }
  ```

---

## 4. Existing Authentication

- **Current Repository Status**:
  - The VM3 client-side app has **no API Key validation** and **no Bearer Token verification**.
  - Requests are currently identified primarily by `sourceIp` (e.g. `10.0.2.16` for VM1) in the simulated logs.
- **Webhook Authentication**:
  - The simulated callback does not currently generate or transmit an HMAC signature header (e.g. `X-Signature` or `X-Callback-Signature`).
  - VM1 requirement: Security rules strictly forbid accepting unsigned webhooks.

---

## 5. Existing Payment Statuses & Transitions

The existing gateway defines the following finite transaction statuses in `src/data/mockData.js` and `src/data/store.jsx`:

```text
[ No Trx ]
    │
    ▼ (POST /api/v1/payment)
 PENDING
    │
    ▼ (PUT /api/v1/payment/{id}/submit — student selects method)
 PENDING_VERIFICATION
    │
    ├─────────────────────────────┐
    ▼ (Admin "Sukses")           ▼ (Admin "Gagal")
 SUCCESS                       FAILED
 (Callback: LUNAS)             (Callback: GAGAL)
```

- **Transaction ID Format**: `PAY-{YYYYMMDD}-{SEQ}` (e.g., `PAY-20260923-101`).
- **Payment Channels & Methods Supported**:
  1. `Virtual Account BNI` (No: `8277-0000-1234-5678`)
  2. `Virtual Account Mandiri` (No: `8800-0000-9876-5432`)
  3. `Transfer Bank (BCA)` (No: `1234567890 a.n. Kas Universitas`)
  4. `QRIS` (Dynamic QR representation)

---

## 6. Existing Webhook Behavior

- **Trigger**: Triggered in `src/data/store.jsx` when an admin clicks "Sukses" or "Gagal" in `AdminTransactionsPage.jsx`.
- **Target URL**: Configured in `src/pages/admin/AdminSettingsPage.jsx` as `cfg.vm1Callback` (`http://10.0.2.16:8080/api/payment-callback`).
- **Current Execution**: In the repo, it is simulated via JavaScript `setTimeout()`:
  - Updates `callbackStatus` to `DELIVERED_200` or `DELIVERED_FAILED`.
  - Records a simulated entry into `apiLogs` (persisted to `localStorage`).
  - **No actual HTTP fetch request** is emitted over the network to VM1 yet.

---

## 7. Existing Public URL & Domain Configuration

- Configured in `src/pages/admin/AdminSettingsPage.jsx`:
  - `cloudflareTunnel`: `https://payment-demo.kampus.ac.id` (or Cloudflare Quick Tunnel)
  - `vm3Ip`: `10.0.2.18`
  - `vm3Port`: `3000` (or `80` via Nginx)

---

## 8. Existing Deployment Status

- Vite production build artifact (`dist/`) is committed to the repository root.
- In production on VM3 (`10.0.2.18`), Nginx serves `dist/index.html` and static assets.
- `cloudflared` can expose this port to `https://payment.domain.ac.id`.

---

## 9. VM1 Billing Contract (Phase 7 Implemented)

- **Invoice Reference**: `invoice_number` formatted as `INV/{YYYYMM}/{00001}`.
- **Statuses**: `draft`, `issued`, `partially_paid`, `paid`, `overdue`, `cancelled`.
- **Payment Rule**:
  - Online gateway supports **full payment of the invoice's remaining balance** (`remaining_balance = total - paid_total`).
  - Payment must not be accepted for `paid`, `cancelled`, or `draft` invoices.
- **Invoice Settlement Mechanism**:
  - `InvoiceService::recordManualPayment(Invoice $invoice, float $amount, ?string $note, ?User $financeUser)` handles atomic status transition (`paid_total`, `status = paid`, `paid_at`), line-item verification, and audit logging.

---

## 10. Required Integration Changes

To connect VM1 and the existing VM3 without rewriting VM3:

1. **VM1 (SIAKAD) Additions**:
   - Create `App\Contracts\PaymentGatewayInterface` and `App\Services\Payment\ExistingVm3GatewayService`.
   - Add student payment initiation endpoint: `POST /api/v1/invoices/{id}/pay`.
     - Validates invoice is payable (`issued`, `partially_paid`, `overdue`).
     - Calls VM3 API or constructs deterministic VM3 Checkout URL.
   - Add webhook receiver endpoint: `POST /api/v1/webhooks/payment` (or route matching VM3's expected `/api/payment-callback`).
     - Verifies HMAC signature or mutual API authentication.
     - Verifies `amount == invoice.remaining_balance` and `bill_code == invoice.invoice_number`.
     - Idempotency protection against duplicate callback events.
     - Invokes `InvoiceService` to transition invoice to `PAID`.
   - Update `apps/web/app/(app)/billing/[id]/page.tsx`:
     - Replace placeholder `alert(...)` with real "Bayar Sekarang" action calling `POST /api/v1/invoices/{id}/pay` and redirecting student to VM3 Checkout.

2. **Smallest Necessary Adaptation for VM3**:
   - Currently, VM3 `StudentPaymentPage.jsx` selects preset students (`STUDENT_PRESETS`) from memory.
   - **Smallest adaptation**: Enable VM3 to read checkout parameters from URL query parameters (e.g. `?bill_code=INV/202609/00001&amount=2500000&student_id=...&student_name=...&callback_url=...`).
   - If real network callbacks from VM3 to VM1 are required during runtime demonstration, VM3 needs a minimal backend relay script (e.g., lightweight Node/Express endpoint or a browser `fetch()` dispatch in `store.jsx` when admin clicks "Sukses") to send real HTTP `POST` requests to VM1's webhook endpoint.

---

## 11. Compatibility Matrix

| Aspect | VM1 SIAKAD | Existing VM3 Gateway | Compatibility & Resolution |
|---|---|---|---|
| **Invoice Identifier** | `invoice_number` (`INV/202609/00001`) | `bill_code` (`UKT-20252-001`) | **Compatible**: Map `bill_code = invoice.invoice_number`. |
| **Transaction ID** | Expected external ID string | `PAY-YYYYMMDD-XXX` | **Compatible**: VM1 stores VM3 `transaction_id`. |
| **Amount Unit** | IDR (Rupiah decimal/float) | IDR (Integer/Number) | **Compatible**: Exact match validation required. |
| **Status Mapping** | `paid` / `partially_paid` | `SUCCESS` / `FAILED` / `PENDING` | **Compatible**: Map `SUCCESS` $\rightarrow$ `paid`, `FAILED` $\rightarrow$ log anomaly. |
| **Callback Endpoint** | Standard `/api/v1/webhooks/payment` | `http://10.0.2.16:8080/api/payment-callback` | **Compatible**: Register route `/api/payment-callback` as alias to webhook handler. |

---

## 12. Security Concerns & Guardrails

1. **Untrusted Redirect Protection**:
   - Returning from VM3 browser checkout to VM1 with `?status=paid` must NEVER settle the invoice directly.
   - The authoritative settlement MUST occur exclusively through the verified webhook callback.
2. **Amount Tampering Protection**:
   - Webhook handler in VM1 must compare:
     `callback.amount == invoice.remaining_balance`
   - If mismatch occurs, mark transaction anomalous and do NOT settle invoice.
3. **Idempotency Guard**:
   - Maintain a local `payment_events` / transaction log table.
   - If `transaction_id` or event has already been processed with `SUCCESS`, return HTTP 200 without double-crediting `paid_total`.
4. **Signature / Shared Secret**:
   - Provide shared `PAYMENT_WEBHOOK_SECRET` in `.env`.
   - Verify incoming HMAC-SHA256 signature on raw request body.
