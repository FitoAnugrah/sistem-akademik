# Technology Stack Decision

## Recommended Stack

| Layer | Technology | Reason |
|---|---|---|
| Frontend | Next.js 16 + TypeScript | React-based, SSR/SEO-ready, strong ecosystem |
| UI | Tailwind CSS v4 | Utility-first, fast iteration |
| Components | shadcn/ui + Base UI | Open code, customizable, agent-friendly |
| Data fetching | TanStack Query | Server state/caching |
| Forms | React Hook Form | Efficient form handling |
| Validation | Zod | Shared schema mindset |
| Backend | Laravel 13 | Mature API/backend ecosystem |
| Auth | Laravel Sanctum | Session/cookie auth for SPA |
| DB | PostgreSQL 18 | Relational integrity + strong SQL |
| Cache/Queue | Redis | Cache, jobs, rate-related workloads |
| Files | S3-compatible storage | Private document storage |
| Reverse proxy | Nginx | Production routing/TLS |
| Container | Docker Compose | Reproducible local environment |
| CI | GitHub Actions | Build/test automation |

## Why Next.js + Laravel?

Next.js menangani UI dan user experience, sedangkan Laravel menangani:
- business rules,
- authorization,
- database,
- transaction,
- queue,
- webhook,
- document access,
- reporting.

Ini cocok untuk AI Agent karena boundary antara UI dan business logic jelas.

## Why PostgreSQL?

Data akademik memiliki relasi kuat dan aturan integrity:
- mahasiswa -> prodi
- mata kuliah -> prerequisite
- KRS -> course enrollment
- invoice -> invoice items
- transaction -> payment provider

Gunakan foreign key, unique constraint, check constraint, dan index.

## Why not MongoDB for MVP?

Model akademik sangat relational. Jangan memakai NoSQL hanya karena mudah untuk prototyping.

## Package policy

Agent:
- Jangan menambah package baru tanpa alasan.
- Cari first-party/framework feature terlebih dahulu.
- Bila package diperlukan, dokumentasikan alasan dan dampaknya.
- Lock dependency major versions.

## Runtime baseline

- Node.js LTS compatible dengan Next.js version yang dipakai.
- PHP 8.3+
- PostgreSQL 18.x
- Redis 7.x/compatible
- pnpm preferred untuk frontend.
- Composer untuk backend.

## Version verification

Versi resmi yang diverifikasi pada 18 September 2026:
- Next.js 16.3 tersedia. citeturn855408search5
- Laravel 13 adalah release utama aktif dan membutuhkan PHP 8.3. citeturn784892search0turn784892search3
- PostgreSQL 18 adalah current supported major; 18.6 dirilis 13 Agustus 2026. citeturn855408search2turn855408search4
- shadcn/ui menggunakan Base UI sebagai default untuk project baru sejak Juli 2026. citeturn855408search1turn855408search12

Jangan interpretasikan angka di atas sebagai izin untuk upgrade otomatis. Setelah project dibuat, `package.json`, `composer.json`, dan lockfile menjadi sumber kebenaran dependency.
