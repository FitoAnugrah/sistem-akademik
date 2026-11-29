# Product Requirements Document (PRD)
## Sistem Akademik — Stabilisasi Production (Arsitektur 3 VM)

**Versi:** 0.2
**Status:** Baseline arsitektur 3 VM

## 1. Ringkasan

Sistem Akademik terdiri dari frontend Next.js (`apps/web`) dan backend Laravel API (`services/api`). Aplikasi dijalankan pada arsitektur 3 VM:
- **VM1 (`10.0.2.16`):** Application Server (`nginx`, `web`, `api`, `redis` via Docker Compose; hanya port `80` terbuka).
- **VM2 (`10.0.2.17`):** Database Server (PostgreSQL 18 dalam Docker untuk `sistem_akademik`, terpisah dari MariaDB lama yang tetap dipertahankan).
- **VM3 (`10.0.2.18`):** Network Server (Cloudflare Tunnel untuk domain `akademika.cloudfree.my.id`, diaktifkan setelah pengujian internal lulus).

## 2. Tujuan

1. Build frontend (`web.Dockerfile` standalone) dan backend (`api.Dockerfile` dari `composer.lock`) reproducible.
2. Browser mengakses API melalui path relatif `/api/v1` (tidak menunjuk `localhost:8000`).
3. Laravel di VM1 terhubung ke PostgreSQL 18 di VM2 (`10.0.2.17:5432`) dan Redis internal VM1.
4. Nginx VM1 meneruskan `/api/*`, `/sanctum/*`, `/up` ke `api:8000` dan `/*` ke `web:3000`, serta mempertahankan `X-Forwarded-Proto`.
5. Autentikasi Sanctum, CSRF, CORS, dan session cookie siap untuk `akademika.cloudfree.my.id`.
6. MariaDB lama di VM2 dan volume data eksisting tidak terganggu.

## 3. Ruang lingkup & batasan

- **Termasuk:** Audit Compose/Dockerfile/Nginx/Laravel/Next.js, verifikasi migration PostgreSQL 18, pembaruan dokumentasi, dan pengujian lokal yang tersedia.
- **Tidak termasuk:** Mengubah atau menghapus MariaDB di VM2, menjalankan `migrate:fresh`, menghapus volume Docker, atau melakukan deployment/push sebelum pengujian internal VM1–VM2 selesai.

## 4. Kebutuhan fungsional baseline

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-01 | Aplikasi diakses melalui Nginx VM1 (`:80`) | Halaman frontend tampil melalui Nginx |
| FR-02 | Frontend mengirim request ke `/api/v1` | Request mencapai Laravel melalui Nginx |
| FR-03 | Backend VM1 mengakses PostgreSQL 18 VM2 (`10.0.2.17`) | Koneksi dan query berhasil |
| FR-04 | Skema dibuat melalui migration aman | `php artisan migrate --force` berhasil tanpa `migrate:fresh` |
| FR-05 | Health endpoint (`/up`, `/api/v1/health`) | Memberi status sukses tanpa membocorkan secret |
| FR-06 | Error ditangani dengan aman | UI tidak menampilkan stack trace atau credential |
| FR-07 | Alur autentikasi Sanctum & CSRF | Login, `/auth/me`, dan logout bekerja di HTTP internal & HTTPS domain |

## 5. Teknologi terverifikasi

| Komponen | Versi/teknologi aktual |
|---|---|
| Frontend | Next.js 16.3.5, React 19.2.8 (output `standalone`), pnpm 9.15.9 |
| Backend | Laravel Framework 13.32.0, PHP 8.3 |
| Database | PostgreSQL 18 (VM2 `10.0.2.17:5432`, DB `sistem_akademik`) |
| Cache/Session/Queue | Redis 7 Alpine (VM1 internal) |
| Reverse proxy | Nginx Alpine (VM1 `:80`) |
| Tunnel (VM3) | Cloudflare Tunnel (`akademika.cloudfree.my.id`) |

## 6. Definition of Done

- `docker compose config` valid dan image `web` & `api` berhasil dibangun di VM1.
- Container `nginx`, `web`, `api`, dan `redis` sehat di VM1.
- Koneksi `api` VM1 ke PostgreSQL 18 VM2 (`10.0.2.17:5432`) dan migrasi berhasil.
- Pengujian internal lewat `http://10.0.2.16` lulus sebelum mengaktifkan tunnel di VM3.
- Tidak ada secret/file `.env` di repository.
