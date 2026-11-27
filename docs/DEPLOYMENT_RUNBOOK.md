# Deployment Runbook — Academic System (3-VM)

## Prinsip keselamatan

- Jangan mengubah atau menghapus instance **MariaDB** di VM2 (`10.0.2.17`).
- Jangan menghapus volume Docker lama atau menjalankan `docker compose down -v`.
- Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data.

## Prasyarat 3 VM

- **VM1 (`10.0.2.16`):** Docker Engine & Docker Compose terpasang, port `80` terbuka untuk pengujian internal / trafik dari VM3.
- **VM2 (`10.0.2.17`):** Container PostgreSQL 18 aktif pada port `5432` dengan database `sistem_akademik` dan user `sistem_akademik_app`; firewall VM2 hanya mengizinkan port `5432` dari `10.0.2.16`.
- **VM3 (`10.0.2.18`):** Cloudflare Tunnel (`akademika.cloudfree.my.id`) diarahkan ke `http://10.0.2.16:80` **setelah** pengujian internal VM1–VM2 lulus.

## Sebelum deployment di VM1

1. Pastikan commit release sudah diverifikasi.
2. Siapkan `.env` di root repository VM1 (tidak masuk Git) dengan:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=<generated>`
   - `DB_HOST=10.0.2.17`, `DB_PORT=5432`, `DB_DATABASE=sistem_akademik`, `DB_USERNAME=sistem_akademik_app`, `DB_PASSWORD=<strong-password>`
   - Untuk uji internal HTTP (`http://10.0.2.16`): `APP_URL=http://10.0.2.16`, `FRONTEND_URL=http://10.0.2.16`, `SESSION_SECURE_COOKIE=false`, `SESSION_DOMAIN=`
   - Untuk production HTTPS (`https://akademika.cloudfree.my.id`): `APP_URL=https://akademika.cloudfree.my.id`, `FRONTEND_URL=https://akademika.cloudfree.my.id`, `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN=akademika.cloudfree.my.id`
3. Pastikan backup database PostgreSQL VM2 tersedia sebelum migrasi.

## Validasi & Build di VM1

```bash
docker compose config
docker compose build --no-cache web api
docker compose up -d
docker compose ps
```

## Database migration (dari VM1 ke VM2)

```bash
docker compose exec -T api php artisan migrate --force
```

## Verifikasi log & health

```bash
docker compose logs --tail=100 nginx web api redis
curl -fsS http://10.0.2.16/up
curl -fsS http://10.0.2.16/api/v1/health
```

## Rollback

1. Hentikan deployment lanjutan dan catat commit aktif serta error.
2. Kembalikan source/image ke release sebelumnya (`docker compose up -d`).
3. Jika skema berubah tidak kompatibel, restore backup PostgreSQL VM2 sesuai prosedur.
4. Verifikasi `/up`, `/api/v1/health`, dan alur login.
