# PHASE 8 — PAYMENT GATEWAY INTEGRATION PLAN (VM1 & EXISTING VM3)

**Status**: APPROVED REVISED INTEGRATION PLAN (READY FOR IMPLEMENTATION)  
**Target**: Integrate existing VM3 Payment Gateway (`muhamadabyanfurqan3-ops/vm3-payment-cloud`) with VM1 SIAKAD  
**Prerequisites**: Phase 1–7 complete; `PHASE-8-GATEWAY-AUDIT.md` completed.

---

## 1. Principles & Non-Negotiable Rules

1. **Integrate Existing Gateway — No Scratch Rebuild**:
   - Reuse the existing VM3 application (`muhamadabyanfurqan3-ops/vm3-payment-cloud`).
   - Do NOT build a second payment gateway service.
   - Do NOT move VM3 code into VM1.
   - Do NOT duplicate payment databases.
2. **Preserve Existing VM3 UX & Visual Design**:
   - Keep VM3 visual design, transaction states (`PENDING`, `PENDING_VERIFICATION`, `SUCCESS`, `FAILED`), and payment methods (`Virtual Account BNI/Mandiri`, `Transfer Bank BCA`, `QRIS`) intact.
3. **High-Entropy Checkout Tokens (No Sequential ID Authorization)**:
   - The public checkout URL MUST use a high-entropy, unpredictable `checkout_token`.
   - `transaction_id` (`PAY-{YYYYMMDD}-{SEQ}`) is a public display reference only and MUST NEVER serve as the authorization credential for accessing checkout details.
4. **True Server-to-Server Webhook Communication**:
   - Webhook callbacks MUST be executed server-to-server between VM3 Backend and VM1 Backend.
   - Signing secrets (HMAC) MUST NEVER exist in client-side JavaScript or React bundles.
   - Client browsers must NEVER be the sender of webhook mutations.
5. **Preconfigured Webhook Destinations (No Client-Controlled Callbacks)**:
   - Webhook destination URLs must be resolved strictly from server-side configuration (`.env`) or a strict allowlist.
   - VM3 must NEVER accept arbitrary `callback_url` query parameters from untrusted client requests.
6. **Backend Authoritative Source of Truth for Invoices & Amounts**:
   - `amount` and `bill_code` originate from VM1 Backend (`remaining_balance` and `invoice_number`), transmitted securely to VM3 Backend.
   - Query parameters in the browser are limited to the checkout token (`?token=...`); they are NEVER trusted as financial sources of truth.
   - Online gateway payment supports **full payment of the remaining balance** only.
   - Webhook handler must verify:
     `callback.amount == invoice.remaining_balance` and `callback.bill_code == invoice.invoice_number`.
7. **Browser Redirect Is Presentation Only**:
   - Browser redirects (`?status=paid`) are treated purely as UX hints.
   - Invoices are settled **only** upon receiving and cryptographically verifying the server-to-server webhook callback from VM3.

---

## 2. Important Database Boundary Clarification

> [!IMPORTANT]
> ### IMPORTANT DATABASE BOUNDARY CLARIFICATION
> 
> VM3 owns the authoritative Payment Gateway transaction database.
> 
> VM1 `payment_transactions` and `payment_events` are **ONLY** integration, reference, reconciliation, and audit records.
> 
> They must **NOT** become a second authoritative copy of VM3's gateway transaction state.
> 
> VM1 must never independently change VM3 transaction state by writing to a VM3 database.
> 
> VM3 must remain the authoritative source for gateway transaction status, while VM1 remains authoritative for institutional invoice/billing status.

---

## 3. Target End-to-End Payment Flow

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Web as VM1 Next.js (apps/web)
    participant Api as VM1 Laravel API (services/api)
    participant DB as VM1 Database (PostgreSQL)
    participant VM3_BE as VM3 Payment Backend (10.0.2.18 API :3001)
    participant VM3_FE as VM3 Checkout SPA (10.0.2.18 Web :3000)

    Student->>Web: 1. Buka Detail Tagihan (/billing/[id])
    Student->>Web: 2. Klik "[ Bayar Tagihan Ini ]"
    Web->>Api: 3. POST /api/v1/invoices/{id}/pay
    Api->>DB: 4. Validasi invoice isPayable() & ambil remaining_balance
    Api->>VM3_BE: 5. POST /api/v1/payment (Server-to-Server via HTTP/HTTPS)<br/>{ student_id, student_name, bill_code, amount, description }
    Note over VM3_BE: Validasi API Key VM1, simpan transaksi baru (status: PENDING),<br/>generate transaction_id & high-entropy checkout_token
    VM3_BE-->>Api: 6. Return { transaction_id, checkout_url: ".../checkout?token=<secure-token>" }
    Api-->>Web: 7. Return { checkout_url, transaction_id }
    Web->>Student: 8. Redirect browser ke VM3 Checkout UI (membawa secure token)
    Student->>VM3_FE: 9. Buka Checkout SPA (?token=<secure-token>)
    VM3_FE->>VM3_BE: 10. GET /api/v1/checkout/<secure-token>
    Note over VM3_BE: Resolves token ke transaksi, validasi masa berlaku
    VM3_BE-->>VM3_FE: 11. Return detail transaksi terverifikasi
    Note over Student,VM3_FE: Mahasiswa memilih metode pembayaran (VA BNI/Mandiri, QRIS, BCA)
    Student->>VM3_FE: 12. Klik "[ Simulasi Bayar ]"
    VM3_FE->>VM3_BE: 13. PUT /api/v1/checkout/<secure-token>/submit { payment_method }
    Note over VM3_BE: Status di-update ke PENDING_VERIFICATION
    Note over VM3_BE,VM3_FE: Admin / Simulator VM3 memicu aksi verifikasi "Sukses"
    VM3_BE->>Api: 14. POST /api/v1/webhooks/payment (Server-to-Server HTTP)<br/>Header: X-Callback-Signature, X-Callback-Timestamp<br/>Payload: { transaction_id, student_id, bill_code, amount, status: "SUCCESS" }
    Note over Api: 15. Verifikasi HMAC-SHA256 signature,<br/>cek idempotency event, validasi bill_code & amount match
    Api->>DB: 16. Lunaskan faktur via InvoiceService::recordManualPayment()<br/>Status Invoice -> 'paid', paid_at = now()
    Api->>DB: 17. Catat payment_events log untuk audit & rekonsiliasi
    Api-->>VM3_BE: 18. HTTP 200 OK { success: true }
    Student->>Web: 19. Kembali ke SIAKAD (/billing/[id]?payment=completed)
    Web->>Api: 20. GET /api/v1/invoices/{id}
    Api-->>Web: 21. Return status Invoice terbaru: "paid", sisa: Rp 0
    Web-->>Student: 22. Tampilkan badge hijau "Lunas" & bukti pembayaran
```

---

## 4. Real API Mapping Table

| Kebutuhan VM1 SIAKAD | Implementasi VM3 Saat Ini | Aksi Integrasi & Keamanan |
|---|---|---|
| **Pembuatan Order Pembayaran** | Mock endpoint `/api/v1/payment` di `store.jsx` | VM1 Laravel memanggil **VM3 Payment Backend via HTTP**: `POST /api/v1/payment`. VM3 Backend menyimpan data transaksi dan membuat `checkout_token`. |
| **Checkout URL** | `http://10.0.2.18:3000` / Cloudflare Tunnel | VM3 Backend mengembalikan `checkout_url` dengan secure token: `https://payment-demo.domain.ac.id/checkout?token=<secure-token>`. Parameter finansial & ID transaksi **TIDAK** menjadi credential akses. |
| **Sumber Kebenaran Nominal** | Diambil dari hardcoded `STUDENT_PRESETS` | Sumber kebenaran mutlak adalah **VM1 Backend** $\rightarrow$ `amount = invoice.remaining_balance` dikirim via server-to-server API saat order dibuat. |
| **Referensi Tagihan** | `bill_code` (misal: `UKT-20252-001`) | Dipetakan langsung dari `invoice.invoice_number` melalui payload backend-to-backend. |
| **Tujuan Callback / Webhook** | Mengambil string `callback_url` di client | **Dilarang mengambil dari URL/browser.** VM3 Backend menggunakan konfigurasi server internal: `PAYMENT_CALLBACK_URL=http://10.0.2.16:8080/api/payment-callback` (atau via `.env` allowlist). |
| **Pengiriman Webhook** | Simulasi browser `setTimeout()` di `store.jsx` | **Dijalankan Server-to-Server**: VM3 Backend mengeksekusi HTTP `POST` ke VM1 saat transaksi berstatus `SUCCESS`/`FAILED`. |
| **Signature & Autentikasi** | Belum ada signature di React | VM3 Backend menandatangani payload dengan **HMAC-SHA256** menggunakan `PAYMENT_WEBHOOK_SECRET` yang tersimpan aman di server VM3. Secret **TIDAK PERNAH** dikirim ke React bundle. |
| **Status Transaksi** | `SUCCESS`, `FAILED`, `PENDING_VERIFICATION` | Dipetakan di VM1: `SUCCESS` $\rightarrow$ lunas (`paid`), `FAILED` $\rightarrow$ catat anomali tanpa mengubah invoice. |

---

## 5. Minimal Required Adaptation on VM3

> [!IMPORTANT]
> ### IMPORTANT SECURITY & ARCHITECTURE CORRECTION
> 
> The existing VM3 repository is primarily a React/Vite SPA.
> 
> Before implementation, verify whether the existing payment API and webhook callback are real server-side HTTP endpoints or only client-side/localStorage simulations.
> 
> If the existing gateway has no server-side API:
> - Do NOT claim `POST /api/v1/payment` is a real HTTP endpoint.
> - Do NOT implement HMAC signing inside browser JavaScript.
> - Do NOT expose webhook secrets in the frontend bundle.
> - Do NOT allow arbitrary `callback_url` values from query parameters.
> 
> A minimal server-side component on VM3 may be introduced ONLY if required to make the existing gateway actually communicable over HTTP.
> 
> The server-side component must:
> - Expose the required payment API;
> - Own transaction persistence required for integration;
> - Generate/send webhook callbacks;
> - Keep all signing secrets server-side;
> - Validate/allowlist callback destinations.
> 
> The existing React checkout UI and visual design must remain intact.

> [!CAUTION]
> ### CHECKOUT SECURITY
> 
> The public checkout URL MUST use a high-entropy, unpredictable checkout token.
> 
> Do NOT use `transaction_id` as the authorization credential for checkout access.
> 
> Transaction ID is a public reference only.
> 
> **Required flow:**
> 1. `VM1 → VM3` creates transaction.
> 2. `VM3` → generates secure `checkout_token`.
> 3. `VM3` → returns `checkout_url` containing `checkout_token`.
> 4. `Browser` → `GET` checkout using `checkout_token`.
> 5. `VM3 Backend` → resolves token to transaction.
> 
> **The checkout token must:**
> - Be cryptographically random (e.g. 256-bit entropy / 64 hex characters or UUIDv4).
> - Be sufficiently long and unguessable.
> - Be stored securely on VM3.
> - Be revocable/invalid after transaction expiry where appropriate.
> - Never expose API keys or webhook secrets.

### 5.1 Detail Komponen Server-Side Minimal di VM3

Untuk menjembatani VM3 SPA tanpa mengubah UI atau merombak gateway:
1. **Lightweight Backend Daemon di VM3** (Node.js/Express berjalan di VM3, port `3001`):
   - **`POST /api/v1/payment`**:
     - Menerima request order dari VM1 backend (otentikasi via `X-Api-Key`).
     - Menyimpan transaksi (status: `PENDING`), generate `transaction_id` (nomor referensi publik) dan `checkout_token` (token akses unik ber-entropy tinggi).
     - Mengembalikan `{ success: true, transaction_id, checkout_token, checkout_url: "https://payment.domain/checkout?token=" + checkout_token }`.
   - **`GET /api/v1/checkout/:token`**:
     - Dibaca oleh React Checkout SPA berdasarkan `?token=...` di URL.
     - Menyajikan data resmi tagihan (NIM, Nama, Kode Tagihan, Nominal, Status, Nomor Transaksi).
   - **`PUT /api/v1/checkout/:token/submit`**:
     - Menerima pilihan metode dari mahasiswa via SPA.
     - Mengubah status menjadi `PENDING_VERIFICATION`.
   - **`POST /api/v1/payment/:trxId/simulate-settlement`**:
     - Dipicu saat Admin VM3 mengklik "Sukses" di admin panel.
     - Mengubah status transaksi menjadi `SUCCESS`.
     - **Mengeksekusi real HTTP POST webhook ke VM1** menggunakan secret internal (`HMAC-SHA256`).
2. **Adaptasi pada React SPA VM3**:
   - Halaman `StudentPaymentPage.jsx` membaca parameter `?token=...` dari URL:
     - Jika ada `token`, SPA memanggil `GET /api/v1/checkout/:token` ke backend lokal untuk memuat transaksi resmi.
     - Menampilkan nomor transaksi publik `PAY-20260923-101` di UI, namun otentikasi query tetap menggunakan token.
     - Jika tidak ada `token`, fallback tetap menampilkan simulator demo preset yang sudah ada.
   - Tombol verifikasi admin memanggil endpoint server-side `/simulate-settlement` untuk mengirim webhook server-to-server.

---

## 6. VM1 Backend Implementation Plan (`services/api`)

### 6.1 Struktur Komponen Baru
```text
services/api/app/
├── Contracts/
│   └── PaymentGatewayInterface.php        [NEW] Kontrak interface gateway
├── Services/
│   └── Payment/
│       └── ExistingVm3GatewayService.php   [NEW] Implementasi adapter HTTP ke VM3
├── Http/
│   └── Controllers/
│       └── Api/
│           └── V1/
│               ├── PaymentController.php   [NEW] Inisiasi pembayaran tagihan (/invoices/{id}/pay)
│               └── PaymentWebhookController.php [NEW] Penerima webhook & verifikasi signature
└── Models/
    └── PaymentTransaction.php             [NEW] Model pencatatan referensi & idempotensi integrasi
```

### 6.2 Migrasi Database: `payment_transactions` & `payment_events`
Tabel untuk merekam transaksi lokal dan menjamin idempotensi:
- `id`: UUID (PK)
- `invoice_id`: UUID (FK ke `invoices.id`)
- `external_transaction_id`: string (indexed, e.g. `PAY-20260923-101`)
- `checkout_token`: string (nullable, indexed)
- `amount`: decimal(15,2)
- `currency`: string(3) default 'IDR'
- `status`: string ('pending', 'processing', 'paid', 'failed', 'cancelled')
- `payment_method`: string (nullable)
- `checkout_url`: text (nullable)
- `payload`: json (nullable)
- `created_at`, `updated_at`

### 6.3 Alur Penerimaan Webhook & Pelunasan Faktur
1. **Endpoint**: `POST /api/v1/webhooks/payment` (dengan route alias `/api/payment-callback` untuk kompatibilitas).
2. **Verifikasi Signature**:
   - Hitung HMAC-SHA256 dari raw request body menggunakan `env('PAYMENT_WEBHOOK_SECRET')`.
   - Bandingkan dengan header `X-Callback-Signature` menggunakan `hash_equals()`.
   - Tolak dengan HTTP 401 jika signature tidak cocok.
3. **Pencegahan Replay Attack**:
   - Periksa header `X-Callback-Timestamp`. Jika selisih waktu $> 300$ detik, tolak.
4. **Idempotensi**:
   - Cek apakah `transaction_id` sudah pernah diproses berstatus `paid`.
   - Jika sudah, kembalikan HTTP 200 langsung tanpa melakukan mutasi ganda.
5. **Validasi Tagihan & Nilai Nominal**:
   - Cari invoice berdasarkan `bill_code` (`invoice_number`). Jika tidak ada $\rightarrow$ 404.
   - Pastikan invoice masih payable (`issued`, `partially_paid`, `overdue`).
   - Validasi ketat: `abs($payload['amount'] - $invoice->remaining_balance) < 0.01`. Jika tidak cocok, catat anomali dan tolak pelunasan.
6. **Eksekusi Pelunasan Otomatis**:
   - Panggil `InvoiceService::recordManualPayment($invoice, $amount, $auditNote, null)`.
   - Invoice berubah menjadi `paid`, `paid_at = now()`.
   - Catat `payment_events` log.
7. **Response**: HTTP 200 `{ "success": true, "message": "Invoice settled successfully." }`.

---

## 7. VM1 Frontend Implementation Plan (`apps/web`)

1. **API Client (`lib/api/billing.ts`)**:
   - Tambahkan method:
     ```typescript
     export async function initiateInvoicePayment(invoiceId: string): Promise<{
       checkout_url: string;
       transaction_id: string;
     }>
     ```
2. **Halaman Rincian Tagihan (`app/(app)/billing/[id]/page.tsx`)**:
   - Ganti handler placeholder `alert(...)` pada tombol **"Bayar Tagihan Ini"**:
     - Tampilkan loading state (`isInitiating`).
     - Panggil `initiateInvoicePayment(invoice.id)`.
     - Buka/redirect ke `checkout_url` (`https://payment.domain/checkout?token=...`) yang dikembalikan oleh backend.
3. **UX Pasca Pembayaran / Return State**:
   - Jika mahasiswa kembali ke `/billing/[id]?payment=completed`:
     - Tampilkan banner informatif: "Memeriksa status pelunasan...".
     - Re-fetch data invoice.
     - Tampilkan badge hijau **Lunas** saat status invoice telah terupdate.

---

## 8. Rencana Pengujian & Verifikasi

### A. Pengujian Otomatis (Pest PHP & TypeScript)
1. **Unit & Feature Tests (`services/api/tests/Feature/Payment/`)**:
   - `test_student_can_initiate_payment_for_payable_invoice()`: Memastikan inisiasi pembayaran berhasil dan menghasilkan transaksi pending serta checkout token.
   - `test_cannot_initiate_payment_for_paid_or_cancelled_invoice()`: Memastikan tagihan lunas/dibatalkan menolak inisiasi baru.
   - `test_webhook_settles_invoice_with_valid_signature()`: Memastikan webhook yang valid berhasil melunasi faktur.
   - `test_webhook_rejects_invalid_signature()`: Memastikan webhook dengan signature salah ditolak (HTTP 401).
   - `test_webhook_rejects_amount_mismatch()`: Memastikan webhook dengan amount yang tidak sesuai sisa tagihan ditolak.
   - `test_webhook_is_idempotent()`: Memastikan webhook duplikat tidak melipatgandakan pembayaran.
2. **Build Validation**:
   - `pnpm run build` di `apps/web` (memastikan typecheck Next.js clean).

### B. Pengujian End-to-End Antar-Service (Runtime)
1. Mahasiswa login ke SIAKAD VM1 $\rightarrow$ buka invoice tagihan.
2. Klik "Bayar Tagihan Ini" $\rightarrow$ request terkirim ke VM1 backend $\rightarrow$ diarahkan ke VM3 Checkout dengan `token`.
3. Di VM3 Checkout, data tagihan terverifikasi tampil dari backend VM3 berdasarkan resolusi token. Nomor transaksi `PAY-...` tampil di layar.
4. Pilih metode pembayaran $\rightarrow$ klik "Simulasi Bayar".
5. Di VM3 Admin $\rightarrow$ klik "Sukses" $\rightarrow$ VM3 backend mengirim real signed webhook ke VM1.
6. VM1 memverifikasi signature dan melunasi faktur.
7. Mahasiswa kembali ke SIAKAD dan melihat status faktur telah berubah menjadi **Lunas**.

---

## 9. Definition of Done untuk Phase 8

- [x] `PHASE-8-GATEWAY-AUDIT.md` telah dibuat berdasarkan inspeksi kode aktual VM3.
- [x] `PHASE-8-INTEGRATION-PLAN.md` telah disetujui dengan seluruh koreksi arsitektur, keamanan, dan batasan database.
- [x] Implementasi backend VM1 (`PaymentGatewayInterface`, `ExistingVm3GatewayService`, controller inisiasi, receiver webhook ber-signature).
- [x] Komponen server-side bridge minimal di VM3 diaktifkan untuk melayani API HTTP, mengelola `checkout_token`, dan dispatch signed webhook.
- [x] Frontend VM1 terintegrasi dengan tombol bayar dan penanganan redirect checkout.
- [x] Seluruh automated test backend dan build frontend lulus 100%.
- [x] Dokumentasi `TODO.md` dan `PAYMENT-INTEGRATION.md` diperbarui.
