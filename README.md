# 🏥 Bhaskar Hospital Management System
 
A full-featured **Hospital Management System** built with **PHP**, **MySQL**, and **Bootstrap 5**, designed with three separate portals for **Patients**, **Doctors**, and **Admins**.
 
Patients can register and book appointments, doctors can accept/confirm visits and issue prescriptions, and admins get a single dashboard to manage everything — with pagination, search, and CSV export built in.
 
---
## ✨ Features
 
### 👤 Patient Portal
- Register and log in securely (duplicate emails are blocked)
- Book appointments with any available doctor
- View full appointment history with live status updates
- View and print prescriptions after a completed visit
- View and print itemized billing receipts
- Leave feedback/ratings after a completed appointment
### 🩺 Doctor Portal
- Log in and view today's / all appointments
- **Accept** or **Decline** pending appointment requests
- Mark a visit **Completed** while attaching a prescription and generating a bill
- View past patient records and consultation history
### 🛠️ Admin Portal
- Central dashboard with key stats (patients, doctors, revenue, pending requests)
- Manage Patients — search, block/unblock, delete
- Manage Doctors — add new doctors, search, enable/disable, delete
- Manage Appointments — filter by status, cancel, delete
- Manage Billing Records — one accurate receipt per appointment (no duplicates)
- Manage Prescriptions and Patient Feedback
- **Export any list to CSV** with one click
- Every long list is paginated for easy browsing
 ### 🔒 Security
- Passwords hashed with PHP's `password_hash()` (bcrypt) — never stored or displayed in plain text
- Admin views never query or expose the `password` column
- All database queries use prepared statements (PDO) to prevent SQL injection
- Session-based authentication with role-based access control per portal
### 🧾 Smart Billing Fix
Each appointment is guaranteed exactly **one** receipt — `payments.appointment_id` is a `UNIQUE` key in the schema, so a patient visiting the same doctor multiple times no longer produces duplicated or blended bills.
 
---
## 🧱 Tech Stack
 
| Layer      | Technology                     |
|------------|---------------------------------|
| Backend    | PHP (PDO, prepared statements) |
| Database   | MySQL                          |
| Frontend   | Bootstrap 5, Bootstrap Icons   |
| Auth       | PHP Sessions + bcrypt hashing  |
 
---
 
```
hospital-management-system/
├── database.sql              # Import this first — schema + seed data
├── config/
│   └── db.php                 # Update DB credentials here
├── includes/                  # Shared header, footer, and helper functions
├── assets/css/style.css       # Custom Bootstrap-based styling
├── index.php                  # Landing page
├── login.php                  # Unified login (patient / doctor / admin)
├── register.php               # Patient registration
├── logout.php
├── patient/                   # Patient-only pages
├── doctor/                    # Doctor-only pages
└── admin/                     # Admin-only pages (includes export.php for CSV)
```
 
---
