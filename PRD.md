# PRD — Sistem Akademik

## 1. Product Summary

Nama kerja: **Academic Portal**

Platform web yang menjadi pusat aktivitas akademik mahasiswa dan operasional kampus.

## 2. Problem

Mahasiswa membutuhkan satu tempat untuk:
- melihat informasi akademik,
- mengatur KRS,
- melihat jadwal,
- melihat nilai,
- mengecek tagihan,
- membayar tagihan,
- mengunduh dokumen.

Admin membutuhkan data yang terstruktur, dapat dilacak, dan memiliki kontrol akses yang jelas.

## 3. Goals

### MVP
1. Mahasiswa dapat login dengan aman.
2. Mahasiswa melihat dashboard akademik.
3. Mahasiswa melihat dan mengelola data profil terbatas.
4. Mahasiswa melihat jadwal kuliah.
5. Mahasiswa melakukan KRS sesuai aturan.
6. Mahasiswa melihat nilai.
7. Mahasiswa melihat tagihan dan status pembayaran.
8. Mahasiswa memulai pembayaran melalui gateway.
9. Webhook gateway memperbarui status transaksi secara idempotent.
10. Mahasiswa dapat melihat dan mengunduh dokumen akademik.
11. Admin memiliki audit trail untuk aktivitas sensitif.

## 4. Roles

### Student
- Login/logout
- Dashboard
- Lihat profil
- Lihat jadwal
- KRS
- Lihat nilai
- Lihat tagihan
- Pembayaran
- Dokumen
- Notifikasi
- Riwayat aktivitas milik sendiri

### Lecturer
- Dashboard dosen
- Lihat jadwal mengajar
- Lihat kelas
- Input/update nilai sesuai periode
- Lihat mahasiswa pada kelas yang dia ajar

### Academic Admin
- Kelola mahasiswa
- Kelola program studi
- Kelola mata kuliah
- Kelola kelas
- Kelola jadwal
- Kelola periode akademik
- Review/approve KRS
- Kelola dokumen akademik
- Audit aktivitas akademik

### Finance
- Kelola tagihan
- Lihat transaksi
- Verifikasi transaksi manual
- Lihat settlement
- Laporan pembayaran
- Refund sesuai hak akses

### Super Admin
- Semua hak administrasi
- User & role management
- Permission management
- System settings
- Audit log
- Integration configuration

## 5. Information Architecture

```text
/
├── login
├── dashboard
├── profile
├── schedule
├── krs
├── grades
├── billing
│   ├── invoices
│   └── transactions
├── documents
├── notifications
└── settings

/admin
├── students
├── lecturers
├── programs
├── courses
├── classes
├── schedules
├── academic-periods
├── krs
├── invoices
├── payments
├── documents
├── users
└── audit-logs
```

## 6. Feature Requirements

### FR-01 Authentication
- Login dengan identifier mahasiswa / email + password.
- Session aman.
- Logout dari perangkat aktif.
- Forgot password.
- Optional 2FA untuk admin.
- Lock/rate limit setelah percobaan login berulang.

### FR-02 Dashboard
Tampilkan:
- Sapaan pengguna
- Status akademik
- IPK/GPA
- SKS ditempuh
- Semester aktif
- Jadwal terdekat
- Status KRS
- Total tagihan
- Status pembayaran terbaru
- Dokumen terbaru
- Notifikasi

### FR-03 Student Profile
Field minimal:
- NIM
- Nama lengkap
- NIK
- Program studi
- Fakultas
- Angkatan
- Semester
- Email
- Nomor telepon
- Alamat
- Foto
- Status mahasiswa

Mahasiswa tidak boleh mengubah field akademik tertentu tanpa flow approval.

### FR-04 Schedule
- Tampilan list.
- Tampilan mingguan.
- Filter hari.
- Filter semester/periode.
- Detail mata kuliah: kode, nama, SKS, dosen, ruangan, waktu.
- Conflict warning.

### FR-05 KRS
Flow:
```text
Draft -> Submitted -> Reviewed -> Approved
                     \-> Rejected -> Draft
```

Aturan:
- Hanya periode KRS aktif yang dapat diedit.
- Mata kuliah harus tersedia.
- Prasyarat harus terpenuhi.
- Tidak boleh double course.
- Total SKS tidak boleh melebihi batas.
- Bentrok jadwal harus dicegah.
- Status harus berubah melalui transition yang valid.
- Semua perubahan penting tercatat di audit log.

### FR-06 Grades
- Daftar mata kuliah.
- Nilai huruf.
- Nilai angka.
- SKS.
- Semester.
- IP semester.
- IPK kumulatif.
- Filter tahun/semester.
- KHS dapat diunduh sebagai PDF.

### FR-07 Billing & Payment
Mahasiswa dapat:
- melihat invoice aktif,
- melihat nominal,
- melihat due date,
- melihat item tagihan,
- melihat status,
- memilih metode pembayaran,
- membuat payment transaction,
- melihat instruksi pembayaran,
- melihat countdown/expiry,
- melihat status secara realtime/polling ringan,
- melihat riwayat.

Status invoice:
`draft`, `issued`, `partially_paid`, `paid`, `overdue`, `cancelled`.

Status transaction:
`pending`, `processing`, `paid`, `failed`, `expired`, `cancelled`, `refunded`.

### FR-08 Documents
- List dokumen.
- Search/filter.
- Preview jika didukung.
- Download.
- Kategori.
- Tanggal terbit.
- Status.
- Access control.
- Signed/private URL untuk file private.

Contoh:
- KHS
- Transkrip
- Surat aktif kuliah
- Surat keterangan
- Bukti pembayaran

### FR-09 Notifications
- In-app notifications.
- Read/unread.
- Notification preferences.
- Trigger minimal:
  - KRS dibuka
  - KRS disetujui
  - KRS ditolak
  - Nilai tersedia
  - Invoice terbit
  - Pembayaran berhasil
  - Pembayaran gagal
  - Dokumen tersedia

## 7. Non-functional Requirements

### Security
- HTTPS production.
- Server-side authorization.
- Password hashing.
- CSRF/session protection.
- Input validation.
- Rate limiting.
- Webhook signature validation.
- Idempotency payment.
- Audit log untuk aktivitas sensitif.
- Private document storage.
- Secrets hanya lewat environment variables.

### Performance
Target awal:
- Dashboard API p95 < 800ms dalam kondisi normal.
- List endpoints pagination default.
- Tidak ada N+1 query.
- Gunakan indexes yang sesuai.
- Cache untuk reference data yang stabil.

### Accessibility
- Keyboard navigable.
- Focus state jelas.
- Semantic HTML.
- Form label selalu tersedia.
- Contrast memadai.
- Error message terkait input.

## 8. Out of Scope MVP

- Mobile native app.
- AI academic advisor.
- Face recognition attendance.
- Full LMS.
- Online exam.
- Multi-campus billing consolidation.
- Advanced BI.

## 9. Future Roadmap

Phase 2:
- Attendance.
- Lecturer attendance.
- Academic alerts.
- Export reports.

Phase 3:
- Mobile/PWA.
- Parent/guardian portal.
- Advanced analytics.
- Integration SIAKAD/external systems.

## 10. Success Criteria

MVP dapat dipakai oleh student end-to-end:

`Login -> Dashboard -> Jadwal -> KRS -> Nilai -> Tagihan -> Bayar -> Dokumen`

Tanpa admin melakukan manipulasi database langsung.
