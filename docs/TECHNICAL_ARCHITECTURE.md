# Technical Architecture — Academic System (3-VM)

## 1. Arsitektur 3 VM

```text
Internet (HTTPS: https://akademika.cloudfree.my.id)
  |
  v
VM3 (10.0.2.18) — Network Server (Cloudflare Tunnel)
  |  (diaktifkan setelah pengujian internal VM1<->VM2 lulus)
  v
VM1 (10.0.2.16) — Application Server
  Nginx :80 (satu-satunya port terbuka pada VM1)
    |-- /api/*, /sanctum/*, /up --> Laravel API :8000 (internal Docker network)
    |                                 |--> Redis :6379 (internal VM1)
    |                                 +--> PostgreSQL 18 :5432 @ VM2 (10.0.2.17)
    +-- /* --------------------------> Next.js :3000 (internal Docker network)

VM2 (10.0.2.17) — Database Server
  |-- PostgreSQL 18 (Docker, :5432, hanya menerima koneksi dari 10.0.2.16)
  |     DB: sistem_akademik | User: sistem_akademik_app
  +-- MariaDB (:3306, layanan lama — TIDAK DIUBAH / TIDAK DIHAPUS)
```

## 2. Service Compose VM1 (`docker-compose.yml`)

- `nginx` (`academic-nginx`): entry point port `80:80`, meneruskan `/api`, `/sanctum`, `/up` ke `api:8000` dan `/` ke `web:3000`.
- `web` (`academic-web`): Next.js 16.3.5 standalone (`node apps/web/server.js`), hanya internal di `academic-network`.
- `api` (`academic-api`): Laravel 13 / PHP 8.3, terhubung ke `redis:6379` (internal) dan PostgreSQL 18 di `10.0.2.17:5432`.
- `redis` (`academic-redis`): Redis 7 Alpine untuk session/cache/queue, hanya internal di `academic-network`.
- **Tidak ada container `postgres` lokal di Compose VM1.**

## 3. Prinsip komunikasi & jaringan

- Browser membuka aplikasi melalui Cloudflare Tunnel (VM3) atau langsung ke Nginx VM1 (`10.0.2.16:80`) saat pengujian internal.
- Browser tidak boleh menggunakan hostname Docker seperti `api:8000` atau `localhost:8000`.
- `NEXT_PUBLIC_API_BASE_URL=/api/v1` ditanam saat `web` build (`build.args`) agar browser memakai path relatif satu-origin melalui Nginx.
- Koneksi `api` ke PostgreSQL VM2 (`10.0.2.17:5432`) menggunakan jaringan private VM dan dibatasi firewall VM2 hanya dari `10.0.2.16`.
- Nginx mempertahankan header `X-Forwarded-Proto` dari Cloudflare Tunnel (`map $http_x_forwarded_proto $proxy_x_forwarded_proto`) dengan fallback ke `$scheme`, dan Laravel mengaktifkan `$middleware->trustProxies(at: '*')`.

## 4. Dockerfile frontend & backend

- **Frontend (`infra/docker/web.Dockerfile`):** Multi-stage pnpm 9.15.9 + Next.js `output: "standalone"`. Stage `runner` menyalin `.next/standalone`, `.next/static`, dan `public`, lalu menjalankan `node apps/web/server.js`.
- **Backend (`infra/docker/api.Dockerfile`):** `php:8.3-cli-alpine` dengan ekstensi `pdo`, `pdo_pgsql`, `pgsql`, `bcmath`, `pcntl`, `zip`, `gd`, `redis`, dan `curl`, menginstal dependency PHP secara deterministik dari `composer.lock` (`--no-dev`).

## 5. Security baseline

- Production: `APP_ENV=production`, `APP_DEBUG=false`.
- Secret disimpan di `.env` server, bukan Git (`.gitignore` mengabaikan `.env`).
- Redis hanya internal di `academic-network`; PostgreSQL VM2 hanya menerima trafik dari `10.0.2.16`.
- Sanctum & Session: `SANCTUM_STATEFUL_DOMAINS=akademika.cloudfree.my.id,localhost,10.0.2.16`, `SESSION_DOMAIN=akademika.cloudfree.my.id`, `SESSION_SECURE_COOKIE=true` (saat HTTPS aktif).
- Arsip dokumen desain/fase terdahulu tersimpan di `docs/archive/`.
