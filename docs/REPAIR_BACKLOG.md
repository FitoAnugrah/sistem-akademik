# Repair Backlog — Arsitektur 3 VM

Kerjakan per tahap, uji, lalu lanjutkan. Jangan menandai selesai jika belum diuji pada environment target.

## P0 — Amankan dan petakan repository
- [x] Periksa `.gitignore`; pastikan `.env` tidak terlacak.
- [x] Inventaris struktur direktori dan versi runtime.
- [x] Arsipkan dokumen desain/fase penting terdahulu ke `docs/archive/`.
- [ ] Buat commit release setelah seluruh verifikasi selesai.

## P1 — Audit build frontend (`apps/web` & `web.Dockerfile`)
- [x] Periksa `infra/docker/web.Dockerfile` dan `apps/web/next.config.ts` (`output: "standalone"`).
- [x] Pastikan `NEXT_PUBLIC_API_BASE_URL=/api/v1` berada di `web.build.args`.
- [x] Verifikasi `pnpm --filter web typecheck`, `lint`, dan `build` lokal.
- [ ] Build image Docker `web` dan verifikasi container start di VM1 (`10.0.2.16`).

## P2 — Audit backend Laravel (`services/api` & `api.Dockerfile`)
- [x] Periksa `infra/docker/api.Dockerfile`, versi PHP 8.3, dan ekstensi (`pdo_pgsql`, `pgsql`, `redis`, `gd`, `zip`, `bcmath`, `pcntl`, `curl`).
- [x] Pastikan `composer install` memakai `composer.lock` (`--no-dev`).
- [x] Pastikan `APP_ENV=production` dan `APP_DEBUG=false` di `docker-compose.yml`.
- [ ] Build image Docker `api` dan uji `/up` di VM1.

## P3 — Database VM2 (`10.0.2.17`) dan Redis VM1
- [x] Audit 26 migration, model, relasi, `CHECK` constraint (`pgsql`), dan query Eloquent untuk kompatibilitas PostgreSQL 18.
- [x] Pastikan `docker-compose.yml` VM1 tidak menjalankan PostgreSQL lokal dan memakai `DB_HOST=10.0.2.17`, `DB_DATABASE=sistem_akademik`, `DB_USERNAME=sistem_akademik_app`.
- [ ] Uji koneksi `api` VM1 (`10.0.2.16`) ke PostgreSQL 18 VM2 (`10.0.2.17:5432`) tanpa menyentuh MariaDB VM2.
- [ ] Jalankan `php artisan migrate --force` pada database `sistem_akademik` di VM2.
- [ ] Uji Redis internal VM1 untuk session/cache/queue.

## P4 — Nginx VM1 & integrasi 3 VM
- [x] Periksa `infra/nginx/default.conf` (port `80`, meneruskan `/api`, `/sanctum`, `/up` ke `api:8000` dan `/` ke `web:3000`, mempertahankan `X-Forwarded-Proto`).
- [x] Konfigurasi `trustProxies`, Sanctum, CORS, dan session untuk `akademika.cloudfree.my.id`.
- [ ] Uji akses internal via `http://10.0.2.16` (frontend, `/api/v1/health`, `/sanctum/csrf-cookie`, login).
- [ ] Aktifkan Cloudflare Tunnel di VM3 (`10.0.2.18`) menuju VM1 setelah uji internal lulus.

## P5 — Release
- [ ] Build image di VM1 dari commit release.
- [ ] Jalankan smoke test end-to-end.
- [ ] Catat commit dan hasil pengujian release.
