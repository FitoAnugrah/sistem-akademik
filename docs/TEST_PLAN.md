# Test Plan — Academic System (3-VM)

## 1. Local & Static Checks

| ID | Pengujian | Hasil yang diharapkan |
|---|---|---|
| L-01 | `pnpm --filter web typecheck` | Lulus tanpa error |
| L-02 | `pnpm --filter web lint` | Lulus tanpa error |
| L-03 | `pnpm --filter web build` | Build Next.js standalone selesai |
| L-04 | `composer validate` & `php artisan --version` | Konfigurasi Composer & Artisan valid |
| L-05 | `php artisan test` (PHPUnit SQLite) | Test backend lulus |

## 2. Build & Container Checks (VM1 `10.0.2.16`)

| ID | Pengujian | Hasil yang diharapkan |
|---|---|---|
| B-01 | `docker compose config` | Konfigurasi Compose VM1 valid (tanpa `postgres` lokal) |
| B-02 | `docker compose build web api` | Image `web` dan `api` berhasil dibangun |
| B-03 | `docker compose up -d && docker compose ps` | `nginx`, `web`, `api`, `redis` berjalan & sehat |

## 3. Integration Checks (VM1 ↔ VM2 ↔ VM3)

| ID | Pengujian | Hasil yang diharapkan |
|---|---|---|
| I-01 | Nginx VM1 (`http://10.0.2.16/`) | Frontend tampil melalui Nginx port `80` |
| I-02 | Nginx ke API (`/api/v1/health`, `/up`) | Request diteruskan ke Laravel |
| I-03 | API VM1 ke PostgreSQL 18 VM2 (`10.0.2.17:5432`) | Koneksi dan query ke `sistem_akademik` berhasil |
| I-04 | API VM1 ke Redis internal VM1 | Session/cache/queue bekerja |
| I-05 | `php artisan migrate --force` | Seluruh migration berhasil pada `sistem_akademik` |
| I-06 | Alur CSRF & login (`/sanctum/csrf-cookie`, `/api/v1/auth/login`, `/auth/me`) | Login dan session cookie bekerja |
| I-07 | API base URL browser | Menggunakan `/api/v1` (bukan `localhost:8000`) |
| I-08 | Cloudflare Tunnel VM3 (`https://akademika.cloudfree.my.id`) | Aplikasi & Sanctum HTTPS berjalan setelah uji internal lulus |

## 4. Security checks

- [x] `.env` tidak ada di Git (diabaikan `.gitignore`).
- [x] `APP_ENV=production` dan `APP_DEBUG=false` di `docker-compose.yml`.
- [ ] PostgreSQL VM2 (`10.0.2.17:5432`) terverifikasi hanya terbuka untuk `10.0.2.16`.
- [ ] Redis VM1 terverifikasi hanya internal di `academic-network`.
- [ ] Cookie `SESSION_SECURE_COOKIE=true` terverifikasi melalui HTTPS `akademika.cloudfree.my.id`.
- [ ] MariaDB lama di VM2 terverifikasi tetap berjalan normal tanpa perubahan.
