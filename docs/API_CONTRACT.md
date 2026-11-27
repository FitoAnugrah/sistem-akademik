# API Contract — Academic System

Base path API: `/api/v1` (diteruskan oleh Nginx VM1 ke `api:8000`).
Sumber kebenaran endpoint: `services/api/routes/api.php`. Detail spesifikasi historis juga tersimpan di `docs/archive/API-SPEC.md`.

## 1. Konvensi

- Format JSON umum: `{ "success": true|false, "message": "...", "data": ..., "errors": ... }`.
- Autentikasi: Laravel Sanctum cookie-based SPA (`withCredentials: true` + `X-XSRF-TOKEN` dari `/sanctum/csrf-cookie`).
- Tidak mengirim stack trace, SQL error, atau secret ke client.

## 2. Inventaris endpoint utama (`services/api/routes/api.php`)

| Group / Method | Path | Fungsi | Auth / Role |
|---|---|---|---|
| GET | `/up` | Laravel framework healthcheck | Publik |
| GET | `/sanctum/csrf-cookie` | Inisialisasi CSRF cookie Sanctum | Publik |
| GET | `/api/v1/health` | Health check API & DB | Publik |
| GET | `/api/v1/health/storage` | Health check storage provider | `auth:sanctum` |
| POST | `/api/v1/auth/login`, `/forgot-password`, `/reset-password` | Autentikasi & reset sandi | Publik |
| GET/POST | `/api/v1/auth/me`, `/logout` | Profil sesi & logout | `auth:sanctum` |
| GET | `/api/v1/faculties`, `/programs`, `/academic-periods`, `/courses`, `/lecturers`, `/course-classes`, `/rooms`, `/schedules` | Master data akademik | `auth:sanctum` |
| GET/PATCH | `/api/v1/dashboard/summary`, `/student/profile`, `/student/schedules` | Dashboard, profil, jadwal mahasiswa | `auth:sanctum` |
| GET/POST/DELETE | `/api/v1/krs/*` | Pengelolaan KRS mahasiswa | `auth:sanctum` |
| GET/POST | `/api/v1/admin/krs/*` | Review KRS oleh admin | `role:academic_admin,super_admin` |
| GET | `/api/v1/grades`, `/grades/summary`, `/grades/khs/{periodId}/download` | KHS, IPK/IPS, unduh PDF KHS | `auth:sanctum` |
| GET/POST | `/api/v1/lecturer/classes/*` | Input & publikasi nilai dosen | `auth:sanctum` |
| POST | `/api/v1/admin/grades/{id}/override` | Override nilai oleh admin | `role:academic_admin,super_admin` |
| GET/POST | `/api/v1/invoices/*`, `/payments/{transactionId}/status` | Tagihan & pembayaran mahasiswa | `auth:sanctum` |
| GET/POST/PATCH | `/api/v1/admin/invoices/*` | Manajemen tagihan admin | `role:finance,super_admin` |
| GET | `/api/v1/documents/*` | Daftar, detail, unduh dokumen | `auth:sanctum` |
| POST/DELETE | `/api/v1/admin/documents/*` | Upload & hapus dokumen admin | `role:finance,academic_admin,super_admin` |
| GET/PATCH/POST | `/api/v1/notifications/*` | Notifikasi & preferensi | `auth:sanctum` |
| POST | `/api/v1/webhooks/payment`, `/payment-callback` | Webhook payment gateway | HMAC signature |

## 3. Integrasi antar-VM

- **VM1 (`10.0.2.16`) → VM2 (`10.0.2.17`):** Koneksi PostgreSQL port `5432` (internal private network).
- **VM1 → VM3 (`10.0.2.18`):** Cloudflare Tunnel mengarah ke Nginx VM1 port `80` setelah pengujian internal selesai.
