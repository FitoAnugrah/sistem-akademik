# Panduan Development & Akun Verifikasi Manual

Dokumen ini berisi informasi kredensial deterministic dan instruksi penggunaan seeder khusus development untuk pengujian antarmuka pengguna (manual UI verification) dan pengujian integrasi API.

---

## 1. Kredensial Akun Development

Semua akun di bawah ini dibuat secara otomatis dan deterministik oleh `UserSeeder`.
Password development untuk semua akun di bawah adalah: **`password123`**.

> [!WARNING]
> Kredensial ini **HANYA** untuk lingkungan development dan local testing. Jangan pernah menggunakan atau menerapkan akun ini di lingkungan production.

| Role | Nama Tampilan | Email / Identifier | Password | Detail Profil Terkait |
| :--- | :--- | :--- | :--- | :--- |
| **`student`** | Mahasiswa Development | `student.dev@academic.test` | `password123` | **NIM:** `2024099001`<br>**Program:** Informatika (S1)<br>**Semester:** 2<br>**Status:** Aktif |
| **`lecturer`** | Dosen Development | `lecturer.dev@academic.test` | `password123` | **NIDN / No. Dosen:** `198501012024011999`<br>**Gelar:** Dr. Dosen Development, M.Kom.<br>**No. HP:** `081234567898` |
| **`academic_admin`** | Admin Akademik Development | `academic_admin.dev@academic.test` | `password123` | Role: `academic_admin`<br>Otoritas: Review KRS, Master Data |
| **`academic_admin`** (alias) | Admin Akademik Dev (Alias) | `admin.dev@academic.test` | `password123` | Alias praktis untuk input form manual di UI |
| **`finance`** | Finance Development | `finance.dev@academic.test` | `password123` | Role: `finance`<br>Otoritas: Pengelolaan Tagihan & Pembayaran |
| **`super_admin`** | Super Admin Development | `super_admin.dev@academic.test` | `password123` | Role: `super_admin`<br>Otoritas: Akses Penuh Sistem |

---

## 2. Cara Menjalankan Seeder

### Menjalankan UserSeeder saja:
```bash
cd services/api
php artisan db:seed --class=UserSeeder
```

### Menjalankan Seluruh Seeder Database:
```bash
cd services/api
php artisan db:seed
```

Urutan seeder di `DatabaseSeeder.php`:
1. `RoleSeeder` — Menyiapkan role inti (`student`, `lecturer`, `academic_admin`, `finance`, `super_admin`).
2. `UserSeeder` — Menyiapkan user & profile development di atas.
3. `AcademicMasterDataSeeder` — Menyiapkan fakultas, program studi, kurikulum, matakuliah, kelas, dan jadwal akademik.

---

## 3. Sifat & Aturan Keamanan `UserSeeder`

- **Idempotent:** Menjalankan seeder berulang kali tidak akan membuat akun duplikat atau memicu error integritas basis data. Akun yang sudah ada akan diperbarui status dan password-nya ke nilai deterministik.
- **Perlindungan Lingkungan Production:** `UserSeeder` secara otomatis mengecek `app()->environment('production')`. Jika sistem dijalankan pada mode production, seeder akan langsung membatalkan eksekusi tanpa menyentuh data.
- **Tanpa `migrate:fresh`:** Menjalankan seeder ini tidak menghapus atau me-reset migrasi yang sudah ada.
- **Terhubung ke Program Studi:** Akun mahasiswa secara otomatis ditautkan ke profil `Student` yang valid dengan program studi Informatika (`IF-S1`).

---

## 4. Verifikasi Manual di Frontend

1. Buka browser dan navigasi ke halaman login: `http://localhost:3000/login`.
2. Masukkan salah satu email di atas (misal `student.dev@academic.test` untuk mahasiswa atau `academic_admin.dev@academic.test` untuk admin akademik).
3. Masukkan password: `password123`.
4. Klik tombol **Masuk ke Akun**.
5. Sistem akan melakukan otentikasi via HttpOnly cookie session dan mengarahkan ke dashboard yang sesuai dengan peran akun.

---

## 5. Pengujian Otomatis

Untuk menjalankan pengujian otomatis terkait seeder dan modul otentikasi:

```bash
cd services/api
# Menjalankan pengujian UserSeeder
php artisan test --filter=UserSeederTest

# Menjalankan seluruh pengujian otentikasi & otorisasi
php artisan test --filter=Auth
```
