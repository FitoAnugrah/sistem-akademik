# PHASE 8 IMPLEMENTATION PLAN — PAYMENT GATEWAY (VM3) & SIAKAD INTEGRATION (VM1)

**Status:** PROPOSED PLAN (PLAN ONLY — NO CODE MODIFICATION YET)  
**Target:** Phase 8 — Standalone Demo Payment Gateway (VM3) & SIAKAD Online Settlement Integration (VM1)  
**Author:** AI Agent  
**Baseline Verified:** Phase 1–7 Complete (249 Backend Tests Passing, TypeScript Clean, Next.js Build Clean, Auth Session Verified)  

---

## 1. Objectives

1. **Standalone University/Demo Payment Gateway (VM3)**:
   - Establish a self-built, lightweight, standalone Payment Gateway Service hosted independently on **VM3**.
   - The gateway is designed for university demonstrations and testing; it **must not** pretend to be a real commercial third-party payment provider (e.g., Midtrans, Xendit, Stripe) nor consume external third-party payment APIs.
2. **Genuinely Separate Standalone Service/Application**:
   - Implement VM3 as a **genuinely separate service/application** in its own dedicated workspace directory (`services/payment-gateway`).
   - VM3 possesses its own package manifest, runtime dependencies, environment configuration (`services/payment-gateway/.env`), runtime process, and dedicated network port (`http://127.0.0.1:9000`).
   - **Strict Prohibition**: VM3 must **NEVER** be simulated merely inside the existing VM1 Laravel application (`services/api`) or VM1 Next.js application (`apps/web`). There are zero shared codebases, zero shared database connections, and zero internal PHP class calls between VM1 and VM3.
3. **Decoupled Architecture & Strict Service Isolation**:
   - Maintain a non-negotiable boundary between **VM1 (SIAKAD)** and **VM3 (Payment Gateway)**.
   - Cross-service communication occurs exclusively via real authenticated network REST APIs and cryptographically signed webhooks over HTTP.
4. **Simulated Payment Methods**:
   - Provide realistic simulation channels:
     - **QRIS Simulation**: Mock QR payload string, merchant naming, and dynamic QR display.
     - **Virtual Account (VA) Simulation**: Multi-bank format simulations (e.g., BCA, Mandiri, BNI, BRI) with deterministic account formatting and copyable codes.
     - **E-Wallet Simulation**: Simulated mobile wallets (GoPay, OVO, DANA) with simulated customer verification and instant mock confirmation.
5. **Deterministic Transaction Lifecycle**:
   - Implement an explicit finite state machine (`pending`, `processing`, `paid`, `failed`, `expired`, `cancelled`) with strict guardrails preventing illegal state transitions.
6. **High-Assurance Security & Idempotency**:
   - HMAC-SHA256 signature verification for webhook events with timestamp-based replay protection ($\le 300\text{ seconds}$).
   - Mutual service authentication via pre-shared API keys.
   - Dual-side idempotency: idempotency keys on payment initiation, unique event IDs on webhook processing.
   - Strict monetary and currency consistency checking before updating VM1 invoices.
7. **Frictionless Student UX**:
   - End-to-end user journey: SIAKAD Billing $\rightarrow$ Click "Bayar Sekarang" $\rightarrow$ Redirect to VM3 Checkout $\rightarrow$ Choose method & Simulate $\rightarrow$ Webhook settles invoice $\rightarrow$ Return to SIAKAD displaying settled invoice with zero manual page refreshes required.

---

## 2. VM3 Architecture & Network Topology

### Infrastructure Overview

```mermaid
flowchart TB
    subgraph PublicInternet["Public Internet"]
        StudentBrowser["Student Browser"]
    end

    subgraph Cloudflare["Cloudflare Edge"]
        CFTunnel["Cloudflare Tunnel (payment.domain.ac.id)"]
    end

    subgraph VM3["VM3 — Dedicated Standalone Service (services/payment-gateway)"]
        Nginx3["Nginx Reverse Proxy (:80 / :443)"]
        PGApp["Standalone Payment Gateway App (:9000)"]
        PGDB[("Dedicated Gateway DB (PostgreSQL pg_gateway)")]
        PGQueue["Webhook Delivery Worker / Dispatcher"]
        
        Nginx3 -->|Proxy pass| PGApp
        PGApp --> PGDB
        PGQueue --> PGDB
    end

    subgraph VM1["VM1 — SIAKAD Academic Portal"]
        Nginx1["Nginx / Ingress"]
        NextJS["Next.js Web (apps/web :3000)"]
        Laravel["Laravel API (services/api :8000)"]
        
        Nginx1 --> NextJS
        Nginx1 --> Laravel
    end

    subgraph VM2["VM2 — Database & Storage"]
        PostgresCore[("PostgreSQL (academic)")]
    end

    StudentBrowser -->|1. Access SIAKAD| NextJS
    NextJS -->|2. Inquire Invoice / Initiate Payment| Laravel
    Laravel -->|3. POST /api/v1/payments (Real Cross-Service HTTP Call)| PGApp
    Laravel --> PostgresCore
    
    StudentBrowser -->|4. Redirect to VM3 Checkout| CFTunnel
    CFTunnel --> PGApp
    StudentBrowser -->|5. Select Method & Simulate Payment| PGApp
    
    PGQueue -->|6. Signed Webhook POST /api/v1/webhooks/payment (Real HTTP Call)| Laravel
    Laravel -->|7. Cryptographically Verify & Settle Invoice| PostgresCore
    
    StudentBrowser -->|8. Return to SIAKAD Billing| NextJS
```

### VM3 Technical Specifications
- **Service Directory**: `services/payment-gateway` (Autonomous standalone service).
- **Service Engine**: Standalone Node.js / TypeScript service (Fastify / Express) with its own `package.json`, isolated dependencies, and standalone execution script.
- **Dedicated Port**: Binds to port `9000` (e.g. `http://127.0.0.1:9000`).
- **Database**: Dedicated PostgreSQL database on VM3 (`pg_gateway`).
  - The VM3 database is completely isolated from the VM1 and VM2 databases.
  - VM3 must not access the VM1/VM2 database directly under any circumstances.
  - VM1 must not access the VM3 database directly under any circumstances.
- **Host Component**: VM3 (Dedicated Virtual Machine / Autonomous Process).
- **Public Domain**: Configured via Cloudflare Tunnel (e.g. `https://payment.<domain>.ac.id`).
- **Edge Routing**: `cloudflared` agent running on VM3 tunnels incoming traffic directly to local Nginx / service port without exposing open inbound firewall ports.

---

## 3. Service Boundaries & Invariants

```text
┌──────────────────────────────────────────────┐        ┌──────────────────────────────────────────────┐
│                  VM1: SIAKAD                 │        │            VM3: PAYMENT GATEWAY              │
├──────────────────────────────────────────────┤        ├──────────────────────────────────────────────┤
│ OWNS:                                        │        │ OWNS:                                        │
│ • Student profiles and identity             │        │ • Payment transaction records                │
│ • Invoices and invoice line items            │        │ • Checkout sessions                          │
│ • Billing obligations and UKT tariffs        │        │ • Payment method simulation engines          │
│ • Academic period linking and rules          │        │ • Gateway transaction numbers                │
│ • Webhook signature verification             │        │ • Webhook payload generation & signature     │
│ • Invoice status transitions                 │        │ • Webhook retry queue and delivery logs      │
│ • Academic eligibility (KRS release)         │        │ • Simulated payment channels (QRIS/VA/Wallet)│
│                                              │        │                                              │
│ MUST NEVER:                                  │        │ MUST NEVER:                                  │
│ ✗ Directly mutate payment transaction rows   │        │ ✗ Directly query or mutate VM1 invoices      │
│ ✗ Depend on browser redirect for settlement  │        │ ✗ Contain student academic rules or GPAs     │
│ ✗ Query VM3 database directly                │        │ ✗ Query VM1/VM2 database directly            │
└──────────────────────────────────────────────┘        └──────────────────────────────────────────────┘
```

### Boundary Invariants
1. **Separation of Concerns**:
   - VM1 has no awareness of how simulated QRIS strings, bank routing codes, or wallet confirmations are generated.
   - VM3 has no awareness of academic semesters, SKS limits, student statuses, or tuition discounts.
2. **Asynchronous Source of Truth**:
   - The **only** authoritative mechanism that can settle an invoice in VM1 is a cryptographically verified webhook received directly from VM3 (or a server-to-server fallback reconciliation query).
   - Browser redirect query strings (`?status=paid`) are treated as untrusted presentation hints.
3. **Database Isolation**:
   - Zero foreign keys between VM1 database and VM3 database. Cross-referencing relies solely on string identifiers: `invoice_reference` (e.g. `INV/202609/00001`) and `transaction_id` (e.g. `TRX-20260923-9F8A1B2C`).
4. **No In-Process Simulation**:
   - VM3 is a genuinely separate application running in its own process.
   - VM3 must **NEVER** be simulated merely inside VM1's Laravel codebase (no shared service container, no mocked internal PHP services acting as the gateway, no direct function/method calls).
   - All interactions between VM1 and VM3 are strictly real network HTTP requests.

---

## 4. Payment Domain Modeling (VM3)

### Core Entities on VM3

#### 1. `PaymentClient`
Represents registered client systems authorized to consume the payment gateway (in this project, VM1 SIAKAD).
- `id`: UUID (Primary Key).
- `client_id`: String (e.g. `siakad-core`).
- `client_name`: String (e.g. `SIAKAD Utama Universitas`).
- `api_key_hash`: String (bcrypt/Argon2 one-way hash of pre-shared API key — never stored in plaintext).
- `webhook_url`: String (e.g. `https://siakad.domain.ac.id/api/v1/webhooks/payment`).
- `is_active`: Boolean.

### Secret Management

- **Do NOT store plaintext API keys or plaintext webhook secrets in the VM3 database.**
- Secrets must be provided strictly through environment variables or an equivalent secure runtime secret mechanism:
  - `GATEWAY_CLIENT_API_KEY_HASH`: Pre-hashed or verified via secure runtime env.
  - `GATEWAY_WEBHOOK_SECRET`: Loaded from runtime environment variables (`.env`).
- The database may store client identifiers, webhook URLs, and non-sensitive configuration only.
- Under no circumstances will plaintext credentials (e.g. `payment_clients.webhook_secret = "secret123"`) be stored in the database.

#### 2. `PaymentTransaction`
The immutable record of an individual online payment attempt initiated by a client.
- `id`: UUID (Primary Key).
- `transaction_id`: String (unique public gateway reference, format: `TRX-{YYYYMMDD}-{8_CHAR_HEX}`).
- `client_id`: String (foreign reference to `PaymentClient.client_id`).
- `invoice_reference`: String (VM1 invoice number, e.g. `INV/202609/00001`).
- `idempotency_key`: String (client-supplied deduplication token).
- `amount`: Decimal(15, 2) (e.g. `5000000.00`).
- `currency`: String(3) (Strictly `'IDR'`).
- `customer_name`: String.
- `customer_email`: String.
- `customer_identifier`: String (e.g., student NIM).
- `status`: Enum (`pending`, `processing`, `paid`, `failed`, `expired`, `cancelled`).
- `payment_method`: String, nullable (`qris`, `va_bca`, `va_mandiri`, `va_bni`, `va_bri`, `ewallet_gopay`, `ewallet_ovo`, `ewallet_dana`).
- `channel_data`: JSON (stores generated VA account number, QR code payload string, or e-wallet deep-link mock).
- `checkout_token`: String (unique secure URL token).
- `return_url`: String (URL in SIAKAD to redirect student after checkout).
- `expires_at`: Timestamp (ISO 8601).
- `paid_at`: Timestamp, nullable.
- `failed_at`: Timestamp, nullable.
- `failure_reason`: Text, nullable.
- `timestamps`: `created_at`, `updated_at`.

### Payment Amount Rule

Phase 8 gateway payment supports **FULL PAYMENT** of the invoice's current remaining balance only.

The gateway must receive:
- `invoice_reference`
- `amount` = current invoice `remaining_balance`
- `currency` = `invoice.currency` (strictly `'IDR'`)

Partial payment remains supported by the Phase 7 Billing domain through manual administrative settlement, but Phase 8 online gateway does not support arbitrary partial payment amounts.

VM3 must reject any payment amount that does not exactly match the requested remaining invoice balance.

#### 3. `PaymentEvent` (Outbox / Webhook Delivery)
Log of all events emitted by VM3 destined for VM1.
- `id`: UUID (Primary Key).
- `event_id`: String (unique public event ID, format: `EVT-{TIMESTAMP_MS}-{6_CHAR_HEX}`).
- `transaction_id`: UUID (FK $\rightarrow$ `payment_transactions.id`).
- `event_type`: String (`payment.paid`, `payment.failed`, `payment.expired`).
- `payload`: JSON (complete snapshot of transaction state).
- `signature`: String (HMAC-SHA256 signature).
- `status`: Enum (`pending`, `delivered`, `failed`).
- `attempts`: Integer (retry count).
- `next_retry_at`: Timestamp, nullable.
- `last_response_code`: Integer, nullable.
- `last_error_message`: Text, nullable.
- `delivered_at`: Timestamp, nullable.
- `created_at`: Timestamp.

---

## 5. Transaction State Machine

### Finite State Diagram

```mermaid
stateDiagram-v2
    [*] --> pending: Payment Created (VM1 API)
    
    pending --> processing: Student Selects Method (QRIS / VA / E-Wallet)
    pending --> cancelled: Cancelled by Student / VM1
    pending --> expired: Exceeds expires_at (24h)
    
    processing --> paid: Simulation: Successful Payment
    processing --> failed: Simulation: Insufficient Funds / System Failure
    processing --> cancelled: Cancelled by Student
    processing --> expired: Exceeds expires_at
    
    paid --> [*]: Terminal State (Triggers Signed Webhook)
    failed --> [*]: Terminal State (Triggers Signed Webhook)
    expired --> [*]: Terminal State (Triggers Signed Webhook)
    cancelled --> [*]: Terminal State (Triggers Signed Webhook)
```

### Transition Validation Rules

| Current State | Target State | Trigger / Actor | Action Taken | Allowed? |
| :--- | :--- | :--- | :--- | :---: |
| `pending` | `processing` | Student selects payment channel on checkout page | Generates VA / QRIS payload, updates state | **YES** |
| `pending` | `cancelled` | Student clicks "Batal" or VM1 sends cancel request | Sets status `cancelled`, emits webhook | **YES** |
| `pending` | `expired` | Expiration worker evaluates `now() > expires_at` | Sets status `expired`, emits webhook | **YES** |
| `processing` | `paid` | Student clicks "Simulasi Bayar Berhasil" | Sets `paid_at`, marks `paid`, enqueues webhook | **YES** |
| `processing` | `failed` | Student clicks "Simulasi Gagal" | Sets `failed_at`, marks `failed`, enqueues webhook | **YES** |
| `processing` | `cancelled` | Student cancels checkout session | Sets `cancelled`, emits webhook | **YES** |
| `processing` | `expired` | Expiration worker evaluates `now() > expires_at` | Sets `expired`, emits webhook | **YES** |
| **`paid`** | *ANY* | Any attempted modification | **REJECTED** — `paid` is an immutable financial state | **NO** |
| **`failed`** | *ANY* | Any attempted modification | **REJECTED** — terminal state | **NO** |
| **`expired`** | *ANY* | Any attempted modification | **REJECTED** — terminal state | **NO** |
| **`cancelled`** | *ANY* | Any attempted modification | **REJECTED** — terminal state | **NO** |

---

## 6. Database Design (VM3)

### Schema DDL (PostgreSQL Dedicated — `pg_gateway`)

```sql
-- 1. Clients Table (VM1 Client Identifier & Webhook Config — NO PLAINTEXT SECRETS)
-- NOTE: Plaintext API keys and webhook signing secrets are NEVER stored in this database.
-- Webhook secret (GATEWAY_WEBHOOK_SECRET) is loaded strictly from environment variables at runtime.
CREATE TABLE payment_clients (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    client_id VARCHAR(50) NOT NULL UNIQUE,
    client_name VARCHAR(100) NOT NULL,
    api_key_hash VARCHAR(255) NOT NULL, -- One-way hash (bcrypt/Argon2) only
    webhook_url VARCHAR(255) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 2. Transactions Table
CREATE TABLE payment_transactions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    transaction_id VARCHAR(64) NOT NULL UNIQUE,
    client_id VARCHAR(50) NOT NULL REFERENCES payment_clients(client_id) ON DELETE RESTRICT,
    invoice_reference VARCHAR(50) NOT NULL,
    idempotency_key VARCHAR(100) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL CHECK (amount > 0),
    currency VARCHAR(10) NOT NULL DEFAULT 'IDR',
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_identifier VARCHAR(50) NOT NULL,
    payment_method VARCHAR(50),
    channel_data JSONB,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'paid', 'failed', 'expired', 'cancelled')),
    checkout_token VARCHAR(64) NOT NULL UNIQUE,
    return_url VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP WITH TIME ZONE NOT NULL,
    paid_at TIMESTAMP WITH TIME ZONE,
    failed_at TIMESTAMP WITH TIME ZONE,
    failure_reason TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_client_idempotency UNIQUE (client_id, idempotency_key)
);

CREATE INDEX idx_transactions_invoice_ref ON payment_transactions(invoice_reference);
CREATE INDEX idx_transactions_status ON payment_transactions(status);
CREATE INDEX idx_transactions_checkout_token ON payment_transactions(checkout_token);
CREATE INDEX idx_transactions_expires_at ON payment_transactions(expires_at);

-- 3. Webhook Events Table (Outbox Pattern)
CREATE TABLE payment_events (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    event_id VARCHAR(64) NOT NULL UNIQUE,
    transaction_id UUID NOT NULL REFERENCES payment_transactions(id) ON DELETE CASCADE,
    event_type VARCHAR(50) NOT NULL,
    payload JSONB NOT NULL,
    signature VARCHAR(128) NOT NULL,
    delivery_status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (delivery_status IN ('pending', 'delivered', 'failed')),
    delivery_attempts INT NOT NULL DEFAULT 0,
    next_retry_at TIMESTAMP WITH TIME ZONE,
    last_response_code INT,
    last_error_message TEXT,
    delivered_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_events_delivery_status ON payment_events(delivery_status);
CREATE INDEX idx_events_next_retry ON payment_events(next_retry_at);
```

---

## 7. API Design

### VM3 Gateway Endpoints

#### 1. `POST /api/v1/payments` (Initiate Transaction)
- **Actor**: VM1 SIAKAD Backend.
- **Headers**:
  - `Authorization: Bearer <VM3_API_KEY>`
  - `Idempotency-Key: <unique_client_key>`
  - `Content-Type: application/json`
- **Request Body**:
  ```json
  {
    "invoice_reference": "INV/202609/00001",
    "amount": 5000000.00,
    "currency": "IDR",
    "customer": {
      "name": "Mahasiswa Development",
      "email": "student.dev@academic.test",
      "identifier": "2024099001"
    },
    "description": "Pembayaran UKT Semester Genap 2026/2027",
    "return_url": "http://localhost:3000/billing/01996767-e9bd-717e-966d-1db98b6b0c60",
    "expires_in_minutes": 1440
  }
  ```
- **Responses**:
  - `201 Created` (New transaction created):
    ```json
    {
      "success": true,
      "message": "Payment session created successfully.",
      "data": {
        "transaction_id": "TRX-20260923-9F8A1B2C",
        "invoice_reference": "INV/202609/00001",
        "amount": 5000000.00,
        "currency": "IDR",
        "status": "pending",
        "checkout_url": "https://payment.example.ac.id/checkout/tok_9a8b7c6d5e4f",
        "expires_at": "2026-09-24T17:15:00Z"
      }
    }
    ```
  - `200 OK` (Idempotent retry with existing transaction).
  - `422 Unprocessable Entity` (Missing fields, negative amount, non-IDR currency).
  - `401 Unauthorized` (Invalid API key).

#### 2. `GET /api/v1/payments/{transaction_id}` (Query Status)
- **Actor**: VM1 Backend (reconciliation / fallback).
- **Headers**: `Authorization: Bearer <VM3_API_KEY>`.
- **Response**: `200 OK` with full transaction snapshot including `status`, `paid_at`, `payment_method`.

#### 3. `POST /api/v1/payments/{transaction_id}/cancel` (Administrative Cancel)
- **Actor**: VM1 Backend (when finance admin voids an invoice).
- **Headers**: `Authorization: Bearer <VM3_API_KEY>`.
- **Response**: `200 OK` transitioning `pending` or `processing` to `cancelled`. (Returns `409 Conflict` if already `paid`).

#### 4. `GET /checkout/{token}` (Checkout Web View)
- **Actor**: Student's browser.
- **Renders**: Checkout UI showing invoice amount, student details, countdown timer, and simulated payment methods selector.

#### 5. `POST /api/v1/checkout/{token}/select-method` (Method Activation)
- **Actor**: Student's browser on Checkout page.
- **Body**: `{"method": "qris"}` or `{"method": "va_bca"}` or `{"method": "ewallet_gopay"}`.
- **Response**:
  ```json
  {
    "success": true,
    "data": {
      "status": "processing",
      "method": "va_bca",
      "channel_details": {
        "bank": "BCA",
        "va_number": "880012024099001",
        "account_name": "SIAKAD UNIV - MAHASISWA DEV",
        "instructions": [
          "Buka m-BCA atau ATM BCA",
          "Pilih Transfer > Virtual Account",
          "Masukkan nomor VA: 880012024099001",
          "Konfirmasi nominal Rp 5.000.000 dan selesaikan transaksi"
        ]
      }
    }
  }
  ```

#### 6. `POST /api/v1/checkout/{token}/simulate` (Simulation Trigger)
- **Actor**: Student's browser on Checkout page.
- **Body**: `{"action": "pay_success"}` or `{"action": "pay_fail"}`.
- **Response**:
  - `200 OK` with updated status (`paid` or `failed`).
  - Asynchronously generates `PaymentEvent` and fires webhook to VM1.

---

## 8. Authentication Between VM1 and VM3

```text
┌────────────────────────────────┐                     ┌────────────────────────────────┐
│          VM1 (SIAKAD)          │                     │      VM3 (PAYMENT GATEWAY)     │
├────────────────────────────────┤                     ├────────────────────────────────┤
│ 1. Outbound API Calls          │                     │ 1. Inbound API Protection      │
│    Header:                     │ ── HTTPS API ────>  │    Validates Bearer token      │
│    Authorization: Bearer <KEY> │                     │    against hashed API key      │
│                                │                     │                                │
│ 2. Inbound Webhook Receiver    │                     │ 2. Outbound Webhook Delivery   │
│    Validates signature header: │ <── Signed Webhook  │    Signs payload with shared   │
│    HMAC-SHA256(Secret, Body)   │                     │    secret: HMAC-SHA256         │
└────────────────────────────────┘                     └────────────────────────────────┘
```

1. **VM1 $\rightarrow$ VM3 (Service Calls)**:
   - Authenticated via static Bearer token passed in the `Authorization` header.
   - Configured in VM1 via `.env`: `PAYMENT_GATEWAY_API_KEY`.
   - Verified on VM3 via auth middleware comparing hash against `payment_clients.api_key_hash`.
2. **VM3 $\rightarrow$ VM1 (Webhook Events)**:
   - Authenticated via cryptographically signed payload using `PAYMENT_WEBHOOK_SECRET`.
   - VM1 validates the HMAC-SHA256 signature using the raw, unparsed request body.

---

## 9. Webhook Design & Verification

### Webhook HTTP Specification
- **Method**: `POST`
- **Destination**: `https://siakad.domain.ac.id/api/v1/webhooks/payment`
- **Headers**:
  - `X-Gateway-Event-Id`: `EVT-1789923899-A9B8`
  - `X-Gateway-Timestamp`: `1789923899` (Unix epoch seconds)
  - `X-Gateway-Signature`: `d4c6b8...` (Hex-encoded HMAC-SHA256)
  - `Content-Type`: `application/json`
- **Signature Calculation**:
  $$\text{Payload String} = \text{timestamp} + "." + \text{raw\_json\_body}$$
  $$\text{Signature} = \text{HMAC-SHA256}(\text{PAYMENT\_WEBHOOK\_SECRET}, \text{Payload String})$$

### Webhook Payload Example
```json
{
  "event_id": "EVT-1789923899-A9B8",
  "event_type": "payment.paid",
  "created_at": "2026-09-23T17:15:00Z",
  "data": {
    "transaction_id": "TRX-20260923-9F8A1B2C",
    "invoice_reference": "INV/202609/00001",
    "amount": 5000000.00,
    "currency": "IDR",
    "payment_method": "va_bca",
    "payment_channel": "BCA Virtual Account",
    "status": "paid",
    "paid_at": "2026-09-23T17:15:00Z"
  }
}
```

### VM1 Webhook Verification & Processing Algorithm

```mermaid
flowchart TD
    Start[Receive Webhook POST /api/v1/webhooks/payment] --> CheckHeaders{Has Signature & Timestamp Headers?}
    CheckHeaders -- No --> Err400[Return 400 Bad Request]
    
    CheckHeaders -- Yes --> CheckTimestamp{Timestamp within 300s?}
    CheckTimestamp -- No --> ErrReplay[Return 400 Expired / Replay Detected]
    
    CheckTimestamp -- Yes --> VerifyHMAC{HMAC-SHA256 Valid?}
    VerifyHMAC -- No --> Err403[Return 403 Forbidden / Invalid Signature]
    
    VerifyHMAC -- Yes --> CheckIdempotent{Event ID or Transaction already processed?}
    CheckIdempotent -- Yes --> Return200Existing[Return 200 OK - No Mutation]
    
    CheckIdempotent -- No --> FindInvoice{Invoice exists and payable?}
    FindInvoice -- No --> Err404[Return 404 / 422 Invoice Incompatible]
    
    FindInvoice -- Yes --> ValidateAmount{Amount == invoice.remaining_balance AND Currency == 'IDR'?}
    ValidateAmount -- No --> ErrAmount[Log Security Anomaly & Return 422]
    
    ValidateAmount -- Yes --> AtomicTx[Begin DB Transaction]
    AtomicTx --> SettleInvoice[Update Invoice: paid_total += amount, status = paid, paid_at = now]
    SettleInvoice --> LogAudit[Write audit_logs entry & record event_id]
    LogAudit --> CommitTx[Commit DB Transaction]
    CommitTx --> Return200[Return 200 OK {"success": true}]
```

---

## 10. Frontend Integration Plan

### Boundary Clarification
- **SIAKAD Frontend (`apps/web`)**:
  - Located on VM1 (`http://localhost:3000` / `https://app.domain.ac.id`).
  - Displays student invoices, balances, and payment history.
  - Contains the **"Bayar Sekarang"** button.
- **Gateway Checkout Frontend (`apps/payment-checkout` or VM3 view)**:
  - Located on VM3 (`https://payment.domain.ac.id/checkout/{token}`).
  - Contains method selection (QRIS, VA, E-Wallet) and simulation controls.

### User Flow Walkthrough

```text
[Step 1: Student in SIAKAD]
/billing/{id} -> Clicks "Bayar Sekarang"
      │
      ▼
[Step 2: SIAKAD API]
POST /api/v1/invoices/{id}/pay
-> Calls VM3 POST /api/v1/payments
-> Returns { checkout_url: "https://payment.../checkout/tok_123" }
      │
      ▼
[Step 3: Redirect to VM3]
Student Browser redirects to https://payment.../checkout/tok_123
      │
      ▼
[Step 4: VM3 Checkout Page]
Student views Invoice Info -> Chooses "BCA Virtual Account"
-> Views copyable VA number: 880012024099001
      │
      ▼
[Step 5: Payment Simulation]
Student clicks button "Simulasi Bayar Berhasil"
-> VM3 transitions transaction to 'paid'
-> VM3 immediately dispatches signed webhook to SIAKAD API
      │
      ▼
[Step 6: SIAKAD Settles Invoice]
SIAKAD receives webhook -> Verifies signature -> Settles invoice
      │
      ▼
[Step 7: Student Returns to SIAKAD]
Student clicks "Kembali ke SIAKAD" on Checkout page
-> Navigates to return_url: https://app.../billing/{id}
-> SIAKAD re-fetches invoice: Status is now LUNAS (PAID)!
```

---

## 11. Security Architecture

1. **Zero Client Trust**:
   - Status updates are **never** accepted from the browser or query strings.
   - The invoice balance is settled **only** upon cryptographic webhook verification.
2. **Replay & Timestamp Protection**:
   - Webhook signatures include the timestamp in the signed payload.
   - Any webhook with $|\text{server\_time} - \text{webhook\_timestamp}| > 300\text{ seconds}$ is dropped.
3. **Idempotency Guarantees**:
   - VM1 generates a deterministic `idempotency_key` (e.g. `hash(invoice_id + invoice.updated_at)`).
   - VM3 enforces a unique constraint on `(client_id, idempotency_key)`.
   - VM1 stores processed `event_id`s in a dedicated settlement log to ignore duplicate webhooks.
4. **Amount & Currency Validation**:
   - Webhook processor compares:
     - `webhook.amount == invoice.remaining_balance`
     - `webhook.currency == invoice.currency`
   - Any discrepancy triggers a logged security alert without invoice settlement.
5. **Secret Management**:
   - Zero hardcoded credentials. Secrets (`PAYMENT_GATEWAY_API_KEY`, `PAYMENT_WEBHOOK_SECRET`) are configured through environment variables.
6. **Timing Attack Mitigation**:
   - HMAC comparisons use constant-time comparison (`hash_equals()` in PHP, `crypto.timingSafeEqual()` in Node.js).

---

## 12. Testing Strategy & Runtime Verification Mandate

### Non-Negotiable Completion Mandate: Real Cross-Service Runtime Verification

> [!IMPORTANT]
> **Phase 8 must NOT be marked complete based only on unit tests or mocked HTTP calls.**  
> The final verification must include the actual running VM3 service and an end-to-end payment flow demonstrating live cross-service communication:
> 1. **VM1 $\rightarrow$ VM3 API**: Real HTTP network call from the running VM1 Laravel application (`http://127.0.0.1:8000`) to the running VM3 service (`http://127.0.0.1:9000/api/v1/payments`) with valid Bearer token and Idempotency-Key.
> 2. **VM3 $\rightarrow$ VM1 Signed Webhook**: Real HTTP network call from the running VM3 service (`http://127.0.0.1:9000`) to the running VM1 Laravel webhook receiver (`http://127.0.0.1:8000/api/v1/webhooks/payment`) with genuine HMAC-SHA256 signature, timestamp, and event headers.
> 3. **Live End-to-End Payment Flow**:
>    - Student views invoice on SIAKAD (`http://localhost:3000/billing/{id}`).
>    - Student initiates payment $\rightarrow$ Redirects to running VM3 Checkout UI (`http://localhost:9000/checkout/{token}`).
>    - Student selects payment channel (QRIS / VA / E-Wallet) and clicks simulation button.
>    - VM3 transitions state to `paid` and delivers signed webhook to VM1 over HTTP.
>    - VM1 verifies signature, confirms amount & currency, and atomically settles the invoice.
>    - Student returns to SIAKAD, where the invoice is verified as LUNAS (PAID) with zero manual DB tampering.

### Automated Test Suites to Implement in Phase 8

| Category | Test Case Name | Objective |
| :--- | :--- | :--- |
| **VM3 API** | `payment_creation_success` | Verifies `POST /api/v1/payments` returns `checkout_url` and transaction token. |
| **VM3 API** | `payment_creation_duplicate_idempotency` | Retrying identical idempotency key returns identical transaction without duplication. |
| **VM3 API** | `unauthorized_client_rejected` | Invalid/missing API key returns 401 Unauthorized. |
| **VM3 State** | `valid_state_transitions` | Verifies `pending` $\rightarrow$ `processing` $\rightarrow$ `paid`. |
| **VM3 State** | `invalid_state_transition_rejected` | Attempting to mutate `paid` $\rightarrow$ `cancelled` or `expired` returns 409 Conflict. |
| **VM3 State** | `simulation_methods` | Verifies QRIS code string generation, VA account assignment, and e-wallet mock data. |
| **Webhook Delivery** | `webhook_signed_correctly` | Verifies HMAC-SHA256 signature generated matches secret and payload. |
| **Webhook Delivery** | `webhook_retry_on_failure` | Simulates VM1 500 error; verifies exponential backoff retry scheduling. |
| **VM1 Receiver** | `webhook_valid_signature_settles_invoice` | Valid webhook settles invoice, sets `paid_at`, updates `paid_total`. |
| **VM1 Receiver** | `webhook_invalid_signature_rejected` | Tampered body or wrong secret returns 403 Forbidden. |
| **VM1 Receiver** | `webhook_replay_rejected` | Webhook with timestamp 10 minutes in the past returns 400 Bad Request. |
| **VM1 Receiver** | `webhook_duplicate_idempotent` | Re-sending identical webhook returns 200 OK without updating invoice twice. |
| **VM1 Receiver** | `webhook_amount_mismatch_rejected` | Webhook with amount differing from invoice balance is rejected with 422. |
| **VM1 Receiver** | `webhook_currency_mismatch_rejected` | Webhook with non-IDR currency is rejected with 422. |
| **VM1 Reconciliation** | `reconciliation_job_settles_orphaned_payment` | Scheduled reconciliation query catches payments paid on VM3 whose webhook failed. |

---

## 13. Deployment & Cloudflare Tunneling (VM3)

### Production Deployment Topology
1. **Host Environment**: Ubuntu 24.04 LTS on VM3.
2. **Reverse Proxy (Nginx)**:
   - Binds to `127.0.0.1:80` (internal only).
   - Forwards traffic to Payment Gateway application on port 9000.
3. **Cloudflare Tunnel (`cloudflared`)**:
   - Installed as a systemd service on VM3.
   - Authenticated with Cloudflare Zero Trust.
   - Ingress configuration:
     ```yaml
     tunnel: <TUNNEL_UUID>
     credentials-file: /etc/cloudflared/<TUNNEL_UUID>.json

     ingress:
       - hostname: payment.domain.ac.id
         service: http://localhost:80
       - service: http_status:404
     ```
4. **Firewall (UFW)**:
   - Inbound ports 80/443 completely blocked to public internet.
   - All inbound traffic must pass through Cloudflare Tunnel.

---

## 14. Dependencies on Phase 7 (Billing & Invoicing)

Phase 8 cleanly builds upon the completed and verified Phase 7 baseline:
1. **Invoice Schema**: Uses `invoices` table (`id`, `invoice_number`, `total`, `paid_total`, `status`, `currency`).
2. **Service Integration**: Extends `InvoiceService` with `settleOnlinePayment(string $invoiceReference, float $amount, string $paymentMethod, string $transactionId)`.
3. **Student UI**: Enhances `apps/web/app/(app)/billing/[id]/page.tsx` with the active "Bayar Sekarang" action redirecting to VM3 checkout.
4. **Zero Regressions**: Phase 1–6 (KRS, Schedules, Grades, Master Data) and Phase 7 (Manual Billing) remain untouched and backward compatible.

---

## 15. Explicit Phase 9 Boundary

Phase 8 must **NOT** implement:
- Cloud Storage
- MinIO/S3
- Public Drive
- Private SIAKAD document storage
- VM2 storage API

**All VM2 storage functionality is deferred to Phase 9.**

The following features are **strictly out of scope** for Phase 8 and are deferred to Phase 9+:
1. **Cloud Object Storage (MinIO / S3)**: Student document uploads, KTP, and official receipts storage (Phase 9).
2. **Automated PDF Receipt Generation**: Compiling and storing institutional stamped payment receipt PDFs in S3 (Phase 9).
3. **Notification Service**: Automated WhatsApp / SMS / Email receipt dispatch to students (Phase 10).
4. **Real Commercial Gateways**: Midtrans, Xendit, or bank host-to-host direct API integrations.
5. **Partial Refund / Chargeback Engine**: Student tuition reimbursement workflows.

---

## 16. Implementation Roadmap (Post-Approval Steps)

Once this implementation plan is reviewed and approved, implementation will proceed through the following controlled steps:

```text
Step 1: Standalone VM3 Service Setup (services/payment-gateway)
        ├── Standalone directory structure & environment configuration (.env)
        ├── Dedicated PostgreSQL pg_gateway migrations (clients, transactions, events)
        └── State machine & simulation engines (QRIS, VA, E-Wallet)

Step 2: VM3 APIs & Checkout Web UI (:9000)
        ├── POST /api/v1/payments (initiation)
        ├── GET /api/v1/payments/{id} (status inquiry)
        ├── Web checkout page & simulation action buttons
        └── Webhook delivery worker (HMAC-SHA256 signed HTTP outbox)

Step 3: VM1 SIAKAD Integration (services/api & apps/web)
        ├── PaymentGatewayService HTTP client in Laravel (:8000)
        ├── POST /api/v1/invoices/{id}/pay endpoint
        ├── POST /api/v1/webhooks/payment receiver with signature verification
        └── Invoice settlement atomic transaction

Step 4: Automated Testing & Mandatory Live Runtime Verification
        ├── Unit & feature tests for VM3 & VM1
        ├── Webhook idempotency and cryptographic attack simulations
        ├── Live cross-service execution (VM1 -> VM3 API and VM3 -> VM1 signed webhook)
        └── Complete end-to-end browser verification via browser subagent
```
