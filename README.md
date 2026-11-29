# Academic System Repair Kit

Paket dokumentasi awal untuk audit, perbaikan, pengujian, dan deployment ulang Sistem Akademik.

## Isi
- `docs/PRD.md` — kebutuhan produk dan kriteria penerimaan.
- `docs/TECHNICAL_ARCHITECTURE.md` — arsitektur frontend, API, database, Redis, Nginx, dan Docker.
- `docs/API_CONTRACT.md` — template inventaris dan kontrak API.
- `docs/REPAIR_BACKLOG.md` — urutan pekerjaan perbaikan.
- `docs/TEST_PLAN.md` — rencana pengujian.
- `docs/DEPLOYMENT_RUNBOOK.md` — deployment dan rollback.
- `docs/DECISIONS_AND_OPEN_QUESTIONS.md` — hal yang harus diverifikasi.
- `infra/.env.example` — contoh konfigurasi tanpa secret.

Dokumen ini merupakan baseline audit, bukan klaim bahwa semua fitur atau endpoint sudah ada. Cocokkan dengan source code terbaru sebelum implementasi.

Jangan commit `.env`, password, token, private key, atau kredensial server.
