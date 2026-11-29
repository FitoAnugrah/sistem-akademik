# Database Design

Gunakan PostgreSQL.

## 1. Core tables

### users
- id UUID/ULID PK
- name
- email unique
- password
- status
- last_login_at
- created_at
- updated_at

### roles
- id
- name unique

### user_roles
- user_id
- role_id
- unique(user_id, role_id)

### students
- id
- user_id unique
- nim unique
- full_name
- nik
- gender
- birth_date
- phone
- address
- photo_path
- program_id
- entry_year
- current_semester
- academic_status

### lecturers
- id
- user_id unique
- lecturer_number unique
- full_name
- phone

### faculties
- id
- code unique
- name

### programs
- id
- faculty_id
- code unique
- name
- degree
- max_credits_per_term

### academic_periods
- id
- code unique
- name
- year
- term
- starts_at
- ends_at
- status

### courses
- id
- code unique
- name
- credits
- description
- is_active

### course_prerequisites
- course_id
- prerequisite_course_id
- minimum_grade
- unique(course_id, prerequisite_course_id)

### course_classes
- id
- course_id
- academic_period_id
- lecturer_id
- class_code
- capacity
- enrolled_count
- status
- unique(course_id, academic_period_id, class_code)

### rooms
- id
- code unique
- name
- building
- capacity

### schedules
- id
- course_class_id
- room_id
- day_of_week
- starts_at
- ends_at

### krs
- id
- student_id
- academic_period_id
- status
- submitted_at
- approved_at
- approved_by
- rejection_reason

### krs_items
- id
- krs_id
- course_class_id
- credits_snapshot
- unique(krs_id, course_class_id)

### grades
- id
- student_id
- course_class_id
- numeric_value
- letter_value
- grade_point
- published_at
- published_by
- unique(student_id, course_class_id)

### invoices (Phase 7 — Implemented)
- id (UUID, primary key)
- student_id (foreignUuid -> students.id, restrictOnDelete, indexed)
- invoice_number (string(50), unique, indexed)
- academic_period_id (foreignUuid -> academic_periods.id, nullable, restrictOnDelete, indexed)
- issued_at (dateTime, indexed)
- due_at (dateTime, indexed)
- status (string(20), default 'draft', check: draft, issued, partially_paid, paid, overdue, cancelled, indexed)
- subtotal (decimal(15,2), check >= 0)
- discount (decimal(15,2), default 0.00, check >= 0)
- total (decimal(15,2), check >= 0)
- paid_total (decimal(15,2), default 0.00, check >= 0)
- currency (string(10), default 'IDR')
- notes (text, nullable)
- paid_at (dateTime, nullable)
- cancelled_at (dateTime, nullable)
- cancellation_reason (text, nullable)
- created_by (foreignUuid -> users.id, nullable, nullOnDelete, indexed)
- timestamps

### invoice_items (Phase 7 — Implemented)
- id (UUID, primary key)
- invoice_id (foreignUuid -> invoices.id, cascadeOnDelete, indexed)
- code (string(50), indexed)
- description (string(255))
- quantity (integer, default 1, check > 0)
- unit_price (decimal(15,2), default 0.00, check >= 0)
- total (decimal(15,2), default 0.00, check >= 0)
- timestamps

### payment_transactions
- id
- invoice_id
- external_transaction_id nullable unique
- idempotency_key unique nullable
- provider
- method
- amount
- currency
- status
- checkout_url nullable
- expires_at
- paid_at
- raw_reference nullable

### payment_events
- id
- transaction_id nullable
- provider_event_id unique
- event_type
- payload_json
- received_at
- processed_at
- processing_status

### documents
- id
- student_id nullable
- owner_user_id nullable
- type
- title
- storage_key
- mime_type
- file_size
- issued_at
- status

### notifications
- id
- user_id
- type
- title
- body
- read_at
- data_json

### audit_logs
- id
- actor_user_id
- action
- entity_type
- entity_id
- ip_address
- user_agent
- old_values_json
- new_values_json
- created_at

## 2. Critical constraints

- NIM unique.
- Email unique where appropriate.
- Invoice number unique.
- Provider event ID unique.
- Payment external transaction ID unique.
- KRS course duplicate prohibited.
- Grade duplicate per student/class prohibited.
- Foreign keys required.
- Monetary values use integer minor units or DECIMAL; never floating point.

## 3. Indexes

Minimum:
- students(nim)
- students(program_id)
- course_classes(academic_period_id)
- schedules(course_class_id)
- krs(student_id, academic_period_id)
- grades(student_id)
- invoices(student_id, status)
- payment_transactions(invoice_id, status)
- payment_events(provider_event_id)
- notifications(user_id, read_at)
- audit_logs(actor_user_id, created_at)

## 4. Soft deletes

Use soft delete only where business history must remain accessible.
Do not soft-delete financial events if it causes ambiguity.

## 5. Money

Preferred:
- `amount_minor BIGINT`
- `currency CHAR(3)`

Example:
IDR 150,000 => 150000

Avoid FLOAT/DOUBLE for financial amounts.
