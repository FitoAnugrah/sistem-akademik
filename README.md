# Academic System — Agent-Ready Specification Pack

Dokumen ini adalah sumber kebenaran awal untuk membangun Sistem Akademik berbasis web dengan bantuan AI Coding Agent / Vibe Coding.

## 1. Tujuan

Membangun portal akademik modern untuk mahasiswa, dosen, admin akademik, keuangan, dan super admin dengan modul:

- Login & authentication
- Dashboard
- Data Mahasiswa
- Jadwal
- KRS
- Nilai
- Pembayaran
- Dokumen
- Notifikasi
- Audit log

Pembayaran terhubung ke **payment gateway yang sudah dimiliki/dibuat sendiri** melalui adapter + webhook.

## 2. Stack yang dipilih

### Frontend
- Next.js 16.x
- React
- TypeScript
- Tailwind CSS v4
- shadcn/ui (Base UI)
- TanStack Query
- React Hook Form
- Zod
- Lucide Icons

### Backend
- Laravel 13.x
- PHP 8.3+
- Laravel Sanctum
- Laravel HTTP Client
- Queue / Scheduler
- Redis

### Data & infrastructure
- PostgreSQL 18.x
- Redis
- S3-compatible object storage untuk dokumen
- Docker Compose untuk development
- Nginx sebagai reverse proxy
- Git + GitHub
- GitHub Actions untuk CI

> Versi mayor/minor harus dikunci setelah environment dibuat. Jangan meng-upgrade dependency besar secara otomatis ketika agent mengerjakan feature.

## 3. Prinsip arsitektur

```text
Browser
  |
  v
Next.js Web App
  |
  | HTTPS / JSON API
  v
Laravel API
  |       |       |
  |       |       +--> Redis (cache/queue)
  |       |
  |       +----------> PostgreSQL
  |
  +------------------> Object Storage
  |
  +------------------> Existing Payment Gateway
```

## 4. Status dokumen

- PRD.md — requirement produk
- UI-UX-BRIEF.md — visual system + screen specification
- TECH-STACK.md — keputusan teknologi
- ARCHITECTURE.md — struktur sistem
- DATABASE-DESIGN.md — tabel dan relasi
- API-SPEC.md — kontrak endpoint
- PAYMENT-INTEGRATION.md — payment gateway contract
- SECURITY.md — aturan keamanan
- TESTING.md — quality strategy
- TODO.md — urutan implementasi
- RULES.md — aturan wajib untuk AI Agent
- AGENT-PROMPT.md — prompt utama untuk memulai agent
- ACCEPTANCE-CRITERIA.md — definisi selesai
- PROJECT-STRUCTURE.md — struktur repository

## 5. Cara memakai pack ini

1. Buat repository kosong.
2. Salin seluruh file specification ini ke folder `docs/agent-spec/`.
3. Buat project frontend/backend sesuai `TECH-STACK.md`.
4. Berikan `AGENT-PROMPT.md` kepada AI Agent.
5. Agent wajib membaca `RULES.md`, `PRD.md`, dan `TODO.md` sebelum menulis kode.
6. Kerjakan milestone satu per satu.
7. Setelah setiap milestone, jalankan test dan update `TODO.md`.

## 6. Definition of Done

Sebuah fitur dianggap selesai hanya jika:
- UI responsive.
- Loading, empty, error, dan success state tersedia.
- Validasi frontend dan backend tersedia.
- Authorization dicek di backend.
- Query database menggunakan relasi/index yang sesuai.
- Error API punya format konsisten.
- Test utama tersedia.
- Tidak ada secret di source code.
- Tidak mematahkan modul lain.
- Dokumentasi endpoint/flow diperbarui bila kontraknya berubah.

## 7. Catatan payment gateway

Jangan menebak format API gateway.

Gunakan placeholder berikut dan sesuaikan dengan implementasi gateway yang sudah ada:

- `PAYMENT_BASE_URL`
- `PAYMENT_API_KEY`
- `PAYMENT_WEBHOOK_SECRET`
- `PAYMENT_MERCHANT_ID`

Contract aktual gateway harus dimasukkan ke `PAYMENT-INTEGRATION.md` sebelum integrasi production.
