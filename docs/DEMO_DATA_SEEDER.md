# Panduan DemoDataSeeder (Data Dummy Production Terkendali)

`DemoDataSeeder` (`services/api/database/seeders/DemoDataSeeder.php`) digunakan untuk mengisi data dummy akademik yang saling terhubung dengan penanda `DEMO-` tanpa menyentuh akun Admin production yang sudah ada.

## Pengaman Production

- Di environment `production`, `DemoDataSeeder` **diblokir secara default** (`RuntimeException`) kecuali `DEMO_DATA_SEEDING` bernilai string persis `true`.
- Jika sudah ada `academic_periods` berstatus `active` non-demo, seeder akan membatalkan eksekusi agar tidak bentrok dengan periode aktif asli.
- Jika email/NIM/NIDN demo bentrok dengan akun atau profil milik user lain, seeder membatalkan transaksi tanpa mengubah data existing.
- **Penting:** Data demo `DEMO-20261` (berstatus `active`) **wajib dibersihkan** sebelum memasukkan `academic_periods` asli ke database production.
- **Jangan** menjalankan `DatabaseSeeder`, `UserSeeder`, atau `AcademicMasterDataSeeder` di production.

## Data yang Dibuat (`DEMO-`)

- **Fakultas & Prodi:** `DEMO-FASILKOM`, `DEMO-IF-S1`, `DEMO-SI-S1`
- **Periode Akademik:** `DEMO-20252` (`closed`, `2026-02-01` s/d `2026-06-30`) dan `DEMO-20261` (`active`, `2026-09-01` s/d `2027-01-31`)
- **Mata Kuliah & Prasyarat:** `DEMO-IF101`, `DEMO-IF102` (prasyarat `DEMO-IF101`), `DEMO-IF201`
- **3 Dosen:** `demo.lecturer1@academic.test` (`DEMO-LEC-001`), `demo.lecturer2@academic.test` (`DEMO-LEC-002`), `demo.lecturer3@academic.test` (`DEMO-LEC-003`)
- **3 Ruangan:** `DEMO-LAB-301`, `DEMO-LAB-302`, `DEMO-RK-201`
- **Kelas & Jadwal:** `DEMO-IF101` kelas `A` pada `DEMO-20252` (enrolled), serta `DEMO-IF101`, `DEMO-IF102`, `DEMO-IF201` kelas `A` pada `DEMO-20261`
- **1 Mahasiswa:** `demo.student@academic.test` (`DEMO-2026001`)
- **KRS & Nilai:** KRS `approved` + nilai `published` (`A` / `4.00`) pada `DEMO-20252` (`DEMO-IF101`), serta KRS `submitted` pada `DEMO-20261` (`DEMO-IF102`) untuk ditinjau Admin
- **1 Finance:** `demo.finance@academic.test`
- **2 Invoice:** `DEMO-INV-202611-001` (`issued` / belum dibayar) dan `DEMO-INV-20252-001` (`paid` / lunas, tanpa transaksi gateway palsu)

## Cara Menjalankan di VM1

```bash
docker compose exec -T -e DEMO_DATA_SEEDING=true api \
  php artisan db:seed --class=DemoDataSeeder --force
```

Simpan kredensial yang tampil di terminal satu kali secara aman.

---

## Prosedur Pembersihan Data Dummy (`DEMO-`)

### Langkah 1 — Backup Database PostgreSQL VM2 melalui Container (Wajib)

Jalankan backup melalui container `sistem-akademik-postgres` di VM2 (`10.0.2.17`) **tanpa opsi `-t`** (agar output biner `pg_dump -F c` tidak rusak oleh PTY), simpan ke `/root/backups/`, verifikasi dengan `pg_restore --list`, dan catat checksum SHA256. Gunakan akun database yang memiliki hak membaca seluruh objek (misalnya superuser `postgres` atau pemilik database `sistem_akademik`):

```bash
mkdir -p /root/backups
BACKUP_FILE="/root/backups/sistem_akademik_before_demo_cleanup_$(date +%Y%m%d_%H%M%S).dump"
docker exec sistem-akademik-postgres pg_dump -U postgres -d sistem_akademik -F c > "$BACKUP_FILE"
docker exec -i sistem-akademik-postgres pg_restore --list < "$BACKUP_FILE" | head -n 20
sha256sum "$BACKUP_FILE"
```

### Langkah 2 — Preflight Pemeriksaan Jumlah Data yang Akan Dihapus

Jalankan query ini terlebih dahulu untuk melihat jumlah baris berpenanda `DEMO-` yang akan terdampak:

```sql
SELECT 'grades' AS table_name, COUNT(*) AS rows_to_delete
FROM grades WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
UNION ALL
SELECT 'krs_items', COUNT(*)
FROM krs_items WHERE krs_id IN (SELECT k.id FROM krs k JOIN students s ON s.id = k.student_id WHERE s.nim LIKE 'DEMO-%')
UNION ALL
SELECT 'krs', COUNT(*)
FROM krs WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
UNION ALL
SELECT 'payment_events', COUNT(*)
FROM payment_events pe
WHERE EXISTS (
  SELECT 1
  FROM payment_transactions pt
  JOIN invoices i ON i.id = pt.invoice_id
  WHERE pt.external_transaction_id = pe.external_transaction_id
    AND i.invoice_number LIKE 'DEMO-%'
    AND i.student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND i.academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
)
  AND NOT EXISTS (
    SELECT 1
    FROM payment_transactions pt
    WHERE pt.external_transaction_id = pe.external_transaction_id
      AND NOT EXISTS (
        SELECT 1
        FROM invoices i
        WHERE i.id = pt.invoice_id
          AND i.invoice_number LIKE 'DEMO-%'
          AND i.student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
          AND i.academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
      )
  )
UNION ALL
SELECT 'payment_transactions', COUNT(*)
FROM payment_transactions
WHERE invoice_id IN (
  SELECT id FROM invoices
  WHERE invoice_number LIKE 'DEMO-%'
    AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
)
UNION ALL
SELECT 'invoice_items', COUNT(*)
FROM invoice_items
WHERE invoice_id IN (
  SELECT id FROM invoices
  WHERE invoice_number LIKE 'DEMO-%'
    AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
)
UNION ALL
SELECT 'invoices', COUNT(*)
FROM invoices
WHERE invoice_number LIKE 'DEMO-%'
  AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
  AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
UNION ALL
SELECT 'documents', COUNT(*)
FROM documents WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
UNION ALL
SELECT 'schedules', COUNT(*)
FROM schedules WHERE course_class_id IN (
  SELECT cc.id FROM course_classes cc
  JOIN academic_periods ap ON ap.id = cc.academic_period_id
  WHERE ap.code LIKE 'DEMO-%'
)
UNION ALL
SELECT 'course_classes', COUNT(*)
FROM course_classes WHERE academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
UNION ALL
SELECT 'course_prerequisites', COUNT(*)
FROM course_prerequisites WHERE course_id IN (SELECT id FROM courses WHERE code LIKE 'DEMO-%')
   OR prerequisite_course_id IN (SELECT id FROM courses WHERE code LIKE 'DEMO-%')
UNION ALL
SELECT 'courses', COUNT(*) FROM courses WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'rooms', COUNT(*) FROM rooms WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'students', COUNT(*) FROM students WHERE nim LIKE 'DEMO-%'
UNION ALL
SELECT 'lecturers', COUNT(*) FROM lecturers WHERE lecturer_number LIKE 'DEMO-%'
UNION ALL
SELECT 'academic_periods', COUNT(*) FROM academic_periods WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'programs', COUNT(*) FROM programs WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'faculties', COUNT(*) FROM faculties WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'audit_logs', COUNT(*)
FROM audit_logs WHERE actor_user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
)
UNION ALL
SELECT 'notifications', COUNT(*)
FROM notifications WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
)
UNION ALL
SELECT 'notification_preferences', COUNT(*)
FROM notification_preferences WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
)
UNION ALL
SELECT 'sessions', COUNT(*)
FROM sessions WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
)
UNION ALL
SELECT 'password_reset_tokens', COUNT(*)
FROM password_reset_tokens WHERE email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
)
UNION ALL
SELECT 'personal_access_tokens', COUNT(*)
FROM personal_access_tokens
WHERE tokenable_type = 'App\Models\User'
  AND tokenable_id::text IN (
    SELECT id::text FROM users WHERE email IN (
      'demo.lecturer1@academic.test',
      'demo.lecturer2@academic.test',
      'demo.lecturer3@academic.test',
      'demo.student@academic.test',
      'demo.finance@academic.test'
    )
  )
UNION ALL
SELECT 'user_roles', COUNT(*)
FROM user_roles WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
)
UNION ALL
SELECT 'users', COUNT(*) FROM users WHERE email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
);
```

### Langkah 3 — Pemeriksaan Referensi Silang Data Non-Demo (Wajib = 0)

Periksa apakah ada referensi silang antara data asli (non-demo) dan data `DEMO-`, atau kelas periode `DEMO-` dengan `lecturer_id` NULL/non-demo.

> **PERINGATAN WAJIB:** Seluruh baris hasil query di bawah ini **HARUS bernilai `0`**. Jika ditemukan satu saja nilai `> 0`, operator **WAJIB BERHENTI** dan **TIDAK BOLEH menjalankan `DELETE`** sebelum melakukan pemeriksaan manual.

```sql
SELECT 'non_demo_programs_in_demo_faculty' AS check_name, COUNT(*) AS conflict_count
FROM programs p
JOIN faculties f ON f.id = p.faculty_id
WHERE f.code LIKE 'DEMO-%' AND p.code NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'non_demo_students_in_demo_program', COUNT(*)
FROM students s
JOIN programs p ON p.id = s.program_id
WHERE p.code LIKE 'DEMO-%' AND s.nim NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'demo_student_in_non_demo_program', COUNT(*)
FROM students s
JOIN programs p ON p.id = s.program_id
WHERE s.nim LIKE 'DEMO-%' AND p.code NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'demo_student_krs_in_non_demo_period', COUNT(*)
FROM krs k
JOIN students s ON s.id = k.student_id
JOIN academic_periods ap ON ap.id = k.academic_period_id
WHERE s.nim LIKE 'DEMO-%' AND ap.code NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'demo_student_krs_item_in_non_demo_class', COUNT(*)
FROM krs_items ki
JOIN krs k ON k.id = ki.krs_id
JOIN students s ON s.id = k.student_id
JOIN course_classes cc ON cc.id = ki.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
JOIN courses c ON c.id = cc.course_id
LEFT JOIN lecturers l ON l.id = cc.lecturer_id
WHERE s.nim LIKE 'DEMO-%'
  AND (ap.code NOT LIKE 'DEMO-%' OR c.code NOT LIKE 'DEMO-%' OR l.id IS NULL OR l.lecturer_number NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'demo_student_grade_in_non_demo_class', COUNT(*)
FROM grades g
JOIN students s ON s.id = g.student_id
JOIN course_classes cc ON cc.id = g.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
JOIN courses c ON c.id = cc.course_id
LEFT JOIN lecturers l ON l.id = cc.lecturer_id
WHERE s.nim LIKE 'DEMO-%'
  AND (ap.code NOT LIKE 'DEMO-%' OR c.code NOT LIKE 'DEMO-%' OR l.id IS NULL OR l.lecturer_number NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'demo_period_classes_using_non_demo_course', COUNT(*)
FROM course_classes cc
JOIN academic_periods ap ON ap.id = cc.academic_period_id
JOIN courses c ON c.id = cc.course_id
WHERE ap.code LIKE 'DEMO-%' AND c.code NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'demo_period_classes_using_null_or_non_demo_lecturer', COUNT(*)
FROM course_classes cc
JOIN academic_periods ap ON ap.id = cc.academic_period_id
LEFT JOIN lecturers l ON l.id = cc.lecturer_id
WHERE ap.code LIKE 'DEMO-%'
  AND (l.id IS NULL OR l.lecturer_number NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'non_demo_prereq_referencing_demo_course', COUNT(*)
FROM course_prerequisites cp
JOIN courses c ON c.id = cp.course_id
JOIN courses pc ON pc.id = cp.prerequisite_course_id
WHERE (c.code LIKE 'DEMO-%' AND pc.code NOT LIKE 'DEMO-%')
   OR (c.code NOT LIKE 'DEMO-%' AND pc.code LIKE 'DEMO-%')
UNION ALL
SELECT 'non_demo_krs_in_demo_period', COUNT(*)
FROM krs k
JOIN academic_periods ap ON ap.id = k.academic_period_id
JOIN students s ON s.id = k.student_id
WHERE ap.code LIKE 'DEMO-%' AND s.nim NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'non_demo_krs_items_in_demo_class', COUNT(*)
FROM krs_items ki
JOIN course_classes cc ON cc.id = ki.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
JOIN krs k ON k.id = ki.krs_id
JOIN students s ON s.id = k.student_id
WHERE ap.code LIKE 'DEMO-%' AND s.nim NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'non_demo_grades_in_demo_class', COUNT(*)
FROM grades g
JOIN course_classes cc ON cc.id = g.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
JOIN students s ON s.id = g.student_id
WHERE ap.code LIKE 'DEMO-%' AND s.nim NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'non_demo_invoices_in_demo_period_or_student', COUNT(*)
FROM invoices i
LEFT JOIN academic_periods ap ON ap.id = i.academic_period_id
LEFT JOIN students s ON s.id = i.student_id
WHERE (ap.code LIKE 'DEMO-%' OR s.nim LIKE 'DEMO-%')
  AND i.invoice_number NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'non_demo_classes_using_demo_refs', COUNT(*)
FROM course_classes cc
LEFT JOIN academic_periods ap ON ap.id = cc.academic_period_id
LEFT JOIN courses c ON c.id = cc.course_id
LEFT JOIN lecturers l ON l.id = cc.lecturer_id
WHERE (c.code LIKE 'DEMO-%' OR l.lecturer_number LIKE 'DEMO-%')
  AND (ap.code IS NULL OR ap.code NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'non_demo_schedules_in_demo_room', COUNT(*)
FROM schedules sc
JOIN rooms r ON r.id = sc.room_id
JOIN course_classes cc ON cc.id = sc.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
WHERE r.code LIKE 'DEMO-%' AND ap.code NOT LIKE 'DEMO-%'
UNION ALL
SELECT 'demo_class_schedules_using_non_demo_room', COUNT(*)
FROM schedules sc
JOIN course_classes cc ON cc.id = sc.course_class_id
JOIN academic_periods ap ON ap.id = cc.academic_period_id
LEFT JOIN rooms r ON r.id = sc.room_id
WHERE ap.code LIKE 'DEMO-%'
  AND (r.id IS NULL OR r.code NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'demo_invoice_with_non_demo_student_or_period', COUNT(*)
FROM invoices i
LEFT JOIN students s ON s.id = i.student_id
LEFT JOIN academic_periods ap ON ap.id = i.academic_period_id
WHERE i.invoice_number LIKE 'DEMO-%'
  AND (s.id IS NULL OR s.nim NOT LIKE 'DEMO-%' OR ap.id IS NULL OR ap.code NOT LIKE 'DEMO-%')
UNION ALL
SELECT 'duplicate_or_shared_external_transaction_id', COUNT(*)
FROM (
  SELECT pt.external_transaction_id
  FROM payment_transactions pt
  JOIN invoices i ON i.id = pt.invoice_id
  WHERE pt.external_transaction_id IS NOT NULL
  GROUP BY pt.external_transaction_id
  HAVING COUNT(*) > 1
     AND BOOL_OR(i.invoice_number LIKE 'DEMO-%')
) dup_ext
UNION ALL
SELECT 'demo_user_with_unexpected_or_admin_role', COUNT(*)
FROM users u
JOIN user_roles ur ON ur.user_id = u.id
JOIN roles r ON r.id = ur.role_id
WHERE u.email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
)
  AND NOT (
    (u.email IN ('demo.lecturer1@academic.test', 'demo.lecturer2@academic.test', 'demo.lecturer3@academic.test') AND r.name = 'lecturer')
    OR (u.email = 'demo.student@academic.test' AND r.name = 'student')
    OR (u.email = 'demo.finance@academic.test' AND r.name = 'finance')
  )
UNION ALL
SELECT 'demo_user_linked_to_non_demo_student_or_lecturer_profile', COUNT(*)
FROM users u
LEFT JOIN students s ON s.user_id = u.id
LEFT JOIN lecturers l ON l.user_id = u.id
WHERE u.email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
)
  AND (
    (s.id IS NOT NULL AND (u.email <> 'demo.student@academic.test' OR s.nim NOT LIKE 'DEMO-%'))
    OR (l.id IS NOT NULL AND (u.email NOT IN ('demo.lecturer1@academic.test', 'demo.lecturer2@academic.test', 'demo.lecturer3@academic.test') OR l.lecturer_number NOT LIKE 'DEMO-%'))
  );
```

### Langkah 4 — Eksekusi SQL Cleanup dalam Transaksi

Seluruh perintah dibungkus `BEGIN; ... COMMIT;` sehingga jika terjadi kegagalan foreign key, PostgreSQL akan melakukan rollback penuh tanpa penghapusan parsial:

```sql
BEGIN;

-- 1. Nilai & KRS mahasiswa demo
DELETE FROM grades
WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%');

DELETE FROM krs_items
WHERE krs_id IN (
  SELECT k.id FROM krs k
  JOIN students s ON s.id = k.student_id
  WHERE s.nim LIKE 'DEMO-%'
);

DELETE FROM krs
WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%');

-- 2. Pembayaran & invoice demo (kriteria target invoice seragam, aman terhadap NULL)
DELETE FROM payment_events pe
WHERE EXISTS (
  SELECT 1
  FROM payment_transactions pt
  JOIN invoices i ON i.id = pt.invoice_id
  WHERE pt.external_transaction_id = pe.external_transaction_id
    AND i.invoice_number LIKE 'DEMO-%'
    AND i.student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND i.academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
)
  AND NOT EXISTS (
    SELECT 1
    FROM payment_transactions pt
    WHERE pt.external_transaction_id = pe.external_transaction_id
      AND NOT EXISTS (
        SELECT 1
        FROM invoices i
        WHERE i.id = pt.invoice_id
          AND i.invoice_number LIKE 'DEMO-%'
          AND i.student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
          AND i.academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
      )
  );

DELETE FROM payment_transactions
WHERE invoice_id IN (
  SELECT id FROM invoices
  WHERE invoice_number LIKE 'DEMO-%'
    AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
);

DELETE FROM invoice_items
WHERE invoice_id IN (
  SELECT id FROM invoices
  WHERE invoice_number LIKE 'DEMO-%'
    AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
    AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
);

DELETE FROM invoices
WHERE invoice_number LIKE 'DEMO-%'
  AND student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%')
  AND academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%');

-- 3. Dokumen milik mahasiswa demo
DELETE FROM documents
WHERE student_id IN (SELECT id FROM students WHERE nim LIKE 'DEMO-%');

-- 4. Jadwal, kelas, prasyarat, mata kuliah, ruangan demo
DELETE FROM schedules
WHERE room_id IN (SELECT id FROM rooms WHERE code LIKE 'DEMO-%')
  AND course_class_id IN (
    SELECT cc.id FROM course_classes cc
    JOIN academic_periods ap ON ap.id = cc.academic_period_id
    JOIN courses c ON c.id = cc.course_id
    JOIN lecturers l ON l.id = cc.lecturer_id
    WHERE ap.code LIKE 'DEMO-%'
      AND c.code LIKE 'DEMO-%'
      AND l.lecturer_number LIKE 'DEMO-%'
  );

DELETE FROM course_classes
WHERE academic_period_id IN (SELECT id FROM academic_periods WHERE code LIKE 'DEMO-%')
  AND course_id IN (SELECT id FROM courses WHERE code LIKE 'DEMO-%')
  AND lecturer_id IN (SELECT id FROM lecturers WHERE lecturer_number LIKE 'DEMO-%');

DELETE FROM course_prerequisites
WHERE course_id IN (SELECT id FROM courses WHERE code LIKE 'DEMO-%')
  AND prerequisite_course_id IN (SELECT id FROM courses WHERE code LIKE 'DEMO-%');

DELETE FROM courses WHERE code LIKE 'DEMO-%';
DELETE FROM rooms WHERE code LIKE 'DEMO-%';

-- 5. Profil mahasiswa, dosen, periode, prodi, fakultas demo
DELETE FROM students WHERE nim LIKE 'DEMO-%';
DELETE FROM lecturers WHERE lecturer_number LIKE 'DEMO-%';
DELETE FROM academic_periods WHERE code LIKE 'DEMO-%';
DELETE FROM programs WHERE code LIKE 'DEMO-%';
DELETE FROM faculties WHERE code LIKE 'DEMO-%';

-- 6. Jejak audit, notifikasi, session, token, dan akun user demo
DELETE FROM audit_logs
WHERE actor_user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
);

DELETE FROM notifications
WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
);

DELETE FROM notification_preferences
WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
);

DELETE FROM sessions
WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
);

DELETE FROM password_reset_tokens
WHERE email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
);

DELETE FROM personal_access_tokens
WHERE tokenable_type = 'App\Models\User'
  AND tokenable_id::text IN (
    SELECT id::text FROM users WHERE email IN (
      'demo.lecturer1@academic.test',
      'demo.lecturer2@academic.test',
      'demo.lecturer3@academic.test',
      'demo.student@academic.test',
      'demo.finance@academic.test'
    )
  );

DELETE FROM user_roles
WHERE user_id IN (
  SELECT id FROM users WHERE email IN (
    'demo.lecturer1@academic.test',
    'demo.lecturer2@academic.test',
    'demo.lecturer3@academic.test',
    'demo.student@academic.test',
    'demo.finance@academic.test'
  )
);

DELETE FROM users
WHERE email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
);

COMMIT;
```

### Langkah 5 — Verifikasi Pasca-Cleanup

Pastikan tidak ada data `DEMO-` tersisa dan akun `admin` production tetap utuh:

```sql
SELECT 'remaining_demo_users' AS check_name, COUNT(*) FROM users WHERE email IN (
  'demo.lecturer1@academic.test',
  'demo.lecturer2@academic.test',
  'demo.lecturer3@academic.test',
  'demo.student@academic.test',
  'demo.finance@academic.test'
)
UNION ALL
SELECT 'remaining_demo_periods', COUNT(*) FROM academic_periods WHERE code LIKE 'DEMO-%'
UNION ALL
SELECT 'remaining_demo_invoices', COUNT(*) FROM invoices WHERE invoice_number LIKE 'DEMO-%'
UNION ALL
SELECT 'existing_admin_accounts', COUNT(*)
FROM users u
JOIN user_roles ur ON ur.user_id = u.id
JOIN roles r ON r.id = ur.role_id
WHERE r.name = 'admin';
```
