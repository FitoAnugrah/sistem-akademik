# Full UI/UX Brief — Academic Portal

## 1. Design Direction

Nuansa:
- Modern university SaaS
- Clean
- Professional
- Calm
- Trustworthy
- Sedikit premium
- Tidak terlihat seperti template admin generik

Bahasa utama: Bahasa Indonesia.

## 2. Design Principles

1. Information first.
2. One primary action per area.
3. Status akademik selalu terlihat.
4. Data kompleks dibuat mudah dipindai.
5. Jangan membuat mahasiswa berpikir tentang istilah teknis.
6. Jangan gunakan modal untuk pekerjaan panjang.
7. Destructive action wajib confirmation.
8. Semua tabel harus punya loading/empty/error state.

## 3. Visual System

### Color tokens

Gunakan CSS variables, jangan hard-code warna di setiap component.

Contoh token:
```css
--background
--foreground
--card
--card-foreground
--primary
--primary-foreground
--secondary
--muted
--muted-foreground
--accent
--destructive
--border
--ring
--success
--warning
--info
```

Warna primary sebaiknya 1 warna identitas kampus + neutral scale.

### Typography
- Font sans modern.
- Heading kuat namun tidak terlalu besar.
- Body 14–16px.
- Caption 12–13px.
- Gunakan hierarchy konsisten.

### Spacing
Gunakan spacing scale Tailwind.
- Page padding desktop: 24–32px
- Card gap: 16–24px
- Section gap: 24–40px

### Radius
- Cards: medium rounded.
- Buttons: medium rounded.
- Input: medium rounded.
- Hindari semua elemen menjadi pill.

## 4. App Shell

### Desktop
```text
┌────────────────────────────────────────────────────┐
│ Topbar: breadcrumb | search | notification | user │
├───────────────┬────────────────────────────────────┤
│ Sidebar       │ Main Content                        │
│               │                                     │
│ Dashboard     │ Page Header                         │
│ Data Mahas.   │ Content                             │
│ Jadwal        │                                     │
│ KRS           │                                     │
│ Nilai         │                                     │
│ Pembayaran    │                                     │
│ Dokumen       │                                     │
│               │                                     │
│ Settings      │                                     │
└───────────────┴────────────────────────────────────┘
```

### Mobile
- Topbar compact.
- Sidebar menjadi drawer.
- Tabel kompleks berubah menjadi card/list.
- Bottom navigation hanya untuk 4–5 menu paling penting.

## 5. Login Screen

Layout:
- Split visual / form pada desktop.
- Form centered pada mobile.
- Logo kampus.
- Nama sistem.
- Email/NIM input.
- Password input.
- Remember me.
- Forgot password.
- Login CTA.
- Security note.

States:
- idle
- submitting
- wrong credentials
- locked/rate limited
- server error

## 6. Dashboard

### Hero
- "Selamat datang, {nama}"
- Semester aktif
- Status mahasiswa

### KPI Cards
- IPK
- Total SKS
- Semester
- Tagihan aktif

### Upcoming Schedule
Timeline/card:
- Jam
- Mata kuliah
- Dosen
- Ruangan

### KRS Status Card
Status badge + CTA kontekstual:
- Belum dimulai
- Draft
- Menunggu persetujuan
- Disetujui
- Ditolak

### Payment Summary
- Total tagihan
- Jatuh tempo
- Status
- CTA bayar

### Recent Documents
Tampilkan 3–5 dokumen terbaru.

## 7. Student Data Page

Header:
- Title
- subtitle
- status badge

Sections:
1. Data akademik
2. Data pribadi
3. Contact
4. Avatar

Edit:
- Hanya field yang boleh diubah.
- Field read-only diberi visual berbeda.
- Simpan dengan optimistic UX hanya jika aman; default gunakan pending state.

## 8. Schedule Page

Tabs:
- Weekly
- List

Weekly:
- Senin–Minggu.
- Time slots.
- Course cards.

List:
- Date
- Course
- Lecturer
- Room
- Time

Filter:
- Semester
- Day
- Lecturer
- Room

## 9. KRS Page

### Header
- Semester/periode
- Status KRS
- Total SKS / batas

### Main layout
```text
Available Courses        Current KRS
------------------       -------------------
Search                   Course 1
Filter                   Course 2
Course card              Course 3
[Tambah]                 [Hapus]
```

Course detail drawer:
- kode
- mata kuliah
- SKS
- dosen
- kelas
- jadwal
- kapasitas
- prerequisite
- konflik jadwal

Validation banner:
- "Bentrok dengan ..."
- "Prasyarat belum terpenuhi"
- "Batas SKS terlampaui"

Submit confirmation:
- Ringkasan seluruh KRS.
- Total SKS.
- Checkbox acknowledgment.
- Submit.

## 10. Grades Page

Summary:
- IPK
- Total SKS
- IPS per semester

Table:
- Semester
- Kode
- Mata Kuliah
- SKS
- Nilai
- Angka
- Mutu

Action:
- Download KHS.

## 11. Billing Page

Tabs:
- Tagihan
- Riwayat Pembayaran

Invoice card:
- Invoice number
- Period
- Due date
- Amount
- Paid amount
- Remaining
- Status

Detail invoice:
```text
Tagihan Kuliah
-------------------------
SPP                    Rp xxx
Praktikum              Rp xxx
Administrasi            Rp xxx
-------------------------
Total                  Rp xxx

[Bayar Sekarang]
```

## 12. Payment Flow UX

```text
Invoice
  |
  v
Choose Method
  |
  v
Create Transaction
  |
  v
Payment Instruction
  |
  +--> Pending
  |      |
  |      v
  |   Poll/Refresh
  |      |
  |      v
  |   Paid / Failed / Expired
  |
  +--> Failed -> Retry
```

Jangan menandai invoice sebagai lunas berdasarkan redirect browser saja. Status final harus berasal dari trusted gateway callback/query backend.

## 13. Documents Page

Grid/list toggle.

Document card:
- icon
- title
- category
- date
- size
- status
- download

Preview:
- PDF viewer bila tersedia.
- Fallback download.

## 14. Admin UI

Admin memerlukan:
- Data table
- Search
- Filter
- Sort
- Pagination
- Bulk actions
- Detail drawer
- Create/edit form
- Import/export bila dibutuhkan

## 15. Components

Bangun reusable components:
- AppShell
- Sidebar
- Topbar
- Breadcrumbs
- PageHeader
- StatCard
- StatusBadge
- DataTable
- EmptyState
- ErrorState
- LoadingSkeleton
- ConfirmDialog
- FormField
- SearchInput
- FilterBar
- DatePicker
- MoneyDisplay
- FileCard
- CourseCard
- InvoiceCard
- PaymentStatus
- NotificationItem

## 16. Responsive breakpoints

Target:
- Mobile: < 640
- Tablet: 640–1024
- Desktop: > 1024

Uji minimal:
- 360px
- 390px
- 768px
- 1024px
- 1280px
- 1440px

## 17. UX copy rules

Gunakan:
- "KRS berhasil diajukan."
- "Pembayaran berhasil diterima."
- "Jadwal bentrok."
- "Data belum tersedia."

Hindari:
- "Something went wrong."
- "Invalid."
- "Error 500" sebagai satu-satunya pesan user-facing.

## 18. Required states

Setiap halaman wajib memiliki:
- loading
- empty
- error
- success
- permission denied
- offline/network retry bila relevan
