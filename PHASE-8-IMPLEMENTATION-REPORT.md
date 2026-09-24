# Phase 8 — Payment Gateway Integration Report

**Tanggal**: 23 September 2026  
**Status**: COMPLETED  
**Ruang Lingkup**: Integrasi Payment Gateway yang Sudah Ada (VM3) dengan SIAKAD (VM1) — *Integration Only, No Duplicate Gateway*.

---

## 1. Ringkasan Eksekutif

Phase 8 telah berhasil diselesaikan sesuai dengan arahan ketat:
1. **Tidak membangun gateway baru**: Gateway VM3 yang sudah ada (`https://github.com/muhamadabyanfurqan3-ops/vm3-payment-cloud`) tetap menjadi penyedia sistem pembayaran.
2. **Server-to-Server Webhook**: Ditambahkan daemon server minimal Node.js/Express (`server/index.js`) pada VM3 untuk mengelola penerbitan `checkout_token` acak ber-entropi tinggi dan pengiriman webhook bertandatangan kriptografis (HMAC-SHA256) langsung antar-server ke VM1 backend.
3. **Keamanan Checkout Token**: Menolak penggunaan ID sekuensial (`PAY-YYYYMMDD-SEQ`) di URL checkout dan menggantikannya dengan `tok_<random>` untuk mencegah serangan enumerasi.
4. **Batasan Database**: 
   - **VM3** adalah *source of truth* otoritatif untuk status transaksi gateway.
   - **VM1** `payment_transactions` & `payment_events` hanya berfungsi sebagai data referensi integrasi, rekonsiliasi, dan audit trail lokal. VM1 tidak pernah memanipulasi DB VM3 secara langsung.
5. **Verifikasi Webhook Ketat**:
   - Signature HMAC-SHA256 diverifikasi terhadap raw request body menggunakan shared secret.
   - Replay protection window $\le 300$ detik.
   - Idempotensi terjamin via tabel `payment_events` (pengiriman ganda tidak melipatgandakan pembayaran).
   - Validasi ketat kesesuaian nilai nominal tagihan (`abs(amount - remaining_balance) < 0.01`).
6. **Rekonsiliasi Otomatis**: Disediakan console command `php artisan payments:reconcile {--minutes=15}` untuk menyinkronkan transaksi pending yang webhook-nya tertunda/hilang.

---

## 2. Rincian Komponen yang Diterapkan

### A. VM1 Backend (`services/api`)
| Komponen | File | Deskripsi |
|---|---|---|
| **Interface** | [`PaymentGatewayInterface.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Contracts/PaymentGatewayInterface.php) | Kontrak abstraksi gateway pembayaran |
| **Adapter Service** | [`ExistingVm3GatewayService.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Services/Payment/ExistingVm3GatewayService.php) | Implementasi adapter HTTP ke API bridge server VM3 |
| **Initiation & Status Controller** | [`PaymentController.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Http/Controllers/Api/V1/PaymentController.php) | Inisiasi pembayaran tagihan mahasiswa (`POST /invoices/{id}/pay`) & status query (`GET /payments/{trxId}/status`) dengan proteksi IDOR |
| **Webhook Controller** | [`PaymentWebhookController.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Http/Controllers/Api/V1/PaymentWebhookController.php) | Penerima webhook server-to-server ber-signature HMAC-SHA256, anti-replay, idempotensi, dan pelunasan otomatis via `InvoiceService` |
| **Models** | [`PaymentTransaction.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Models/PaymentTransaction.php) & [`PaymentEvent.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Models/PaymentEvent.php) | Catatan referensi integrasi lokal dan audit event log |
| **Reconciliation Command** | [`ReconcilePendingPaymentsCommand.php`](file:///c:/Vscode/Sistem%20Akademik/services/api/app/Console/Commands/ReconcilePendingPaymentsCommand.php) | Artisan command `payments:reconcile` untuk mendeteksi transaksi pending dan menyinkronkan status dengan VM3 |

### B. VM1 Frontend (`apps/web`)
| Komponen | File | Deskripsi |
|---|---|---|
| **API Client** | [`billing.ts`](file:///c:/Vscode/Sistem%20Akademik/apps/web/lib/api/billing.ts) | Method `initiateInvoicePayment(invoiceId)` untuk memicu checkout gateway |
| **Billing Detail Page** | [`billing/[id]/page.tsx`](file:///c:/Vscode/Sistem%20Akademik/apps/web/app/(app)/billing/[id]/page.tsx) | Tombol **"Bayar Tagihan Ini"** aktif dengan loading state, penanganan error inline, dan status return banner pasca checkout |

### C. VM3 Minimal Bridge Server & SPA Upgrade (`vm3-payment-cloud`)
| Komponen | File | Deskripsi |
|---|---|---|
| **Bridge Daemon** | `server/index.js` | Express server (port 3001) yang mengelola order creation S2S dari VM1, menerbitkan `checkout_token`, memvalidasi data untuk SPA, dan mengirim webhook ber-signature |
| **Environment Template** | `server/.env.example` | Template variabel lingkungan (`PORT`, `VM1_WEBHOOK_URL`, `HMAC_SECRET`, `API_KEY`) |
| **SPA Checkout Page** | `src/pages/student/StudentPaymentPage.jsx` | Mendukung checkout mode via parameter query `?token=...`, mengambil data tagihan dari bridge server, dan mendukung submit metode pembayaran |

---

## 3. Hasil Pengujian & Verifikasi

### A. Backend PHP Test Suite (Pest)
Menjalankan:
```bash
php artisan test --filter="Payment|Billing"
```
**Hasil**: **29/29 tests PASSED (133 assertions)** dalam 2.01s:
- `✓ unauthenticated user cannot initiate payment`
- `✓ student cannot initiate payment on another student invoice (IDOR prevented)`
- `✓ cannot initiate payment on non-payable invoices (draft, paid, cancelled)`
- `✓ student successfully initiates payment with existing VM3 gateway adapter`
- `✓ webhook rejects invalid signature with 401`
- `✓ webhook rejects unknown invoice with 404`
- `✓ webhook rejects amount mismatch with 422`
- `✓ valid webhook settles payment transaction, records invoice payment, and updates invoice to paid`
- `✓ webhook handles idempotency correctly on duplicate delivery`
- `✓ student can query own payment status with IDOR protection`
- `✓ reconciliation command settles pending transactions when gateway confirms payment`
- *Ditambah 16 test untuk seluruh siklus hidup Billing & Invoicing (Phase 7).*

### B. Frontend Next.js Build
Menjalankan:
```bash
pnpm run build
```
**Hasil**: **Build berhasil 100% tanpa error TypeScript maupun linting.**

---

## 4. Cara Menjalankan Integrasi Secara Lokal

1. **Jalankan VM1 Backend**:
   ```bash
   cd services/api
   php artisan serve --port=8000
   ```
2. **Jalankan VM3 Bridge Server**:
   ```bash
   cd /path/to/vm3-payment-cloud
   node server/index.js
   ```
   *(Bridge daemon berjalan di `http://localhost:3001`)*
3. **Jalankan VM3 SPA (Vite)**:
   ```bash
   npm run dev
   ```
   *(Frontend checkout berjalan di `http://localhost:3000`)*
4. **Jalankan VM1 Frontend (Next.js)**:
   ```bash
   cd apps/web
   pnpm run dev
   ```
   *(SIAKAD web berjalan di `http://localhost:3002` atau port aktif)*

---

## 5. Status Dokumen
- [`PHASE-8-GATEWAY-AUDIT.md`](file:///c:/Vscode/Sistem%20Akademik/PHASE-8-GATEWAY-AUDIT.md) — Selesai & diverifikasi
- [`PHASE-8-INTEGRATION-PLAN.md`](file:///c:/Vscode/Sistem%20Akademik/PHASE-8-INTEGRATION-PLAN.md) — Selesai & DoD lengkap
- [`PAYMENT-INTEGRATION.md`](file:///c:/Vscode/Sistem%20Akademik/PAYMENT-INTEGRATION.md) — Diperbarui dengan mapping aktual VM3
- [`TODO.md`](file:///c:/Vscode/Sistem%20Akademik/TODO.md) — Phase 8 ditandai selesai (`[x]`)
