# Bhaskar Hospital Management System

A simple hospital management system built with plain PHP (PDO + MySQLi-free, using PDO), MySQL, and Bootstrap 5. Three roles: **Patient**, **Doctor**, **Admin**.

## Setup (XAMPP / WAMP / Laragon)

1. Copy this whole `hospital-management-system` folder into your server's web root
   (e.g. `C:\xampp\htdocs\hospital-management-system`).
2. Open **phpMyAdmin** (or MySQL CLI) and import `database.sql`. This creates the
   `hospital_management` database, all tables, and seed data.
3. Open `config/db.php` and update `$DB_HOST`, `$DB_NAME`, `$DB_USER`, `$DB_PASS`
   if your MySQL setup differs from the XAMPP default (`root` / no password).
4. Visit `http://localhost/hospital-management-system/` in your browser.

## Default logins (from the seed data)

| Role    | Username / Email                     | Password     |
|---------|---------------------------------------|--------------|
| Admin   | `admin`                               | `Admin@123`  |
| Doctor  | `anjali.sharma@bhaskarhms.com`        | `Doctor@123` |
| Doctor  | `ramesh.yadav@bhaskarhms.com`         | `Doctor@123` |

Patients register themselves from the **Register** page.

**Change these passwords (or remove the seed accounts) before putting this anywhere public.**

## What's included

- **Patients**: register (duplicate-email blocked), log in, book appointments,
  view appointment history, view prescriptions, view/print billing receipts,
  leave feedback after a completed visit.
- **Doctors**: log in, see today's/all appointments, **Accept** or **Decline**
  a pending request (status flips to *Confirmed* so the patient sees it
  immediately), and "Complete Visit" to attach a prescription + bill and mark
  the appointment *Completed*.
- **Admin**: single dashboard with links to manage Patients, Doctors,
  Appointments, Billing, Prescriptions and Feedback — each list is paginated,
  searchable where relevant, and has a **CSV export** button.
- **Security**: all passwords are hashed with `password_hash()` /
  `password_verify()` (bcrypt). No password is ever read back or displayed
  anywhere in the admin area — the `password` column is never even selected
  in the patient/doctor list queries.
- **Duplicate bill/receipt fix**: `payments.appointment_id` is `UNIQUE` in the
  schema, and every billing query joins/groups on that column instead of
  `(patient_id, doctor_id)`. That was the root cause of the duplicate rows —
  a patient who saw the same doctor for two separate appointments would
  otherwise get a blended/duplicated bill. Now each appointment always has
  exactly one receipt (`ON DUPLICATE KEY UPDATE` on the doctor's "Complete
  Visit" form makes re-saving idempotent instead of inserting a second row).
- **Pagination**: every long list (patients, doctors, appointments, billing,
  feedback, prescriptions) uses a shared `paginate()` / `render_pagination()`
  helper in `includes/functions.php`.
- **Richer prescriptions**: diagnosis, medicines, dosage instructions, tests
  recommended, doctor's notes, and follow-up date.
- **Richer payments/receipts**: itemised consultation fee + tax, a unique
  receipt number, payment method, payment status, transaction ID, and paid-at
  timestamp — shown on a printable receipt page.

## Folder structure

```
hospital-management-system/
├── database.sql              <- import this first
├── config/db.php             <- update DB credentials here
├── includes/                 <- shared header/footer/functions
├── assets/css/style.css      <- custom styling on top of Bootstrap 5
├── index.php, login.php, register.php, logout.php
├── patient/                  <- patient-only pages
├── doctor/                   <- doctor-only pages
└── admin/                    <- admin-only pages (incl. export.php for CSV)
```

## Notes

- Built with plain PHP + PDO (prepared statements everywhere) — no framework,
  so it's easy to read and extend for a college project.
- Uses Bootstrap 5 + Bootstrap Icons via CDN, so you need internet access for
  the styling to load (or download them locally and update the `<link>` tags
  in `includes/header.php`).
