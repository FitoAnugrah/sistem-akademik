# Decisions & Open Questions (3-VM Architecture)

## A. Keputusan arsitektur yang sudah ditetapkan

1. **Topologi 3 VM:**
   - **VM1 (`10.0.2.16`):** Application Server (`nginx` port `80`, `web` Next.js standalone, `api` Laravel, `redis` internal). Tidak menjalankan `postgres` lokal.
   - **VM2 (`10.0.2.17`):** Database Server — PostgreSQL 18 dalam Docker (`sistem_akademik`, user `sistem_akademik_app`, port `5432`, akses firewall hanya dari `10.0.2.16`). MariaDB lama di VM2 tidak disentuh.
   - **VM3 (`10.0.2.18`):** Network Server — Cloudflare Tunnel untuk `akademika.cloudfree.my.id`, diaktifkan setelah pengujian internal VM1–VM2 lulus.
2. **Browser API URL:** Menggunakan path relatif `/api/v1` melalui `web.build.args` (`NEXT_PUBLIC_API_BASE_URL=/api/v1`) dengan Nginx reverse proxy satu-origin.
3. **Frontend image:** Next.js `output: "standalone"` (`node apps/web/server.js`).
4. **Backend image:** `php:8.3-cli-alpine` dengan `composer install --no-dev` dari `composer.lock` serta ekstensi `pdo_pgsql`, `pgsql`, `redis`, `gd`, `zip`, `bcmath`, `pcntl`, `curl`.
5. **Proxy & HTTPS:** Nginx mempertahankan `X-Forwarded-Proto` dari Cloudflare Tunnel (fallback `$scheme`) dan Laravel mengaktifkan `trustProxies(at: '*')`.

## B. Hal yang masih perlu diverifikasi di lingkungan VM

- [ ] Ketersediaan & konfigurasi `.env` production di VM1 (`APP_KEY`, `DB_PASSWORD` non-placeholder).
- [ ] Konektivitas TCP VM1 (`10.0.2.16`) → VM2 (`10.0.2.17:5432`) dan aturan firewall VM2.
- [ ] Eksekusi `docker compose config`, `docker compose build`, dan `docker compose up -d` di VM1.
- [ ] Eksekusi `php artisan migrate --force` pada database `sistem_akademik` di VM2.
- [ ] Uji internal HTTP (`http://10.0.2.16`) dengan `SESSION_SECURE_COOKIE=false` sebelum cutover ke HTTPS (`SESSION_SECURE_COOKIE=true`) via Cloudflare Tunnel VM3.
- [ ] Verifikasi integrasi storage/payment VM lain jika fitur terkait diaktifkan di production.
