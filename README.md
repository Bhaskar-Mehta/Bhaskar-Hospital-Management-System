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
## ⚙️ Setup & Installation
 
1. **Clone the repository**
```bash
   git clone https://github.com/Bhaskar-Mehta/bhaskar-hospital-management-system.git
```
 
2. **Move the project into your local server's web root**
   (e.g. `C:\xampp\htdocs\` for XAMPP)
3. **Import the database**
   - Open phpMyAdmin (or the MySQL CLI)
   - Import `hospital-management-system/database.sql`
   - This creates the `hospital_management` database with all tables and seed data
4. **Configure the database connection**
   Open `hospital-management-system/config/db.php` and update:
```php
   $DB_HOST = 'localhost';
   $DB_NAME = 'hospital_management';
   $DB_USER = 'root';
   $DB_PASS = '';
```
 
5. **Run it**
   Visit:
```
   http://localhost/hospital-management-system/
```
 
---
 
## 🔑 Default Login Credentials
 
| Role   | Username / Email                      | Password     |
|--------|-----------------------------------------|--------------|
| Admin  | `admin`                                 | `Admin@123`  |
| Doctor | `anjali.sharma@bhaskarhms.com`          | `Doctor@123` |
| Doctor | `ramesh.yadav@bhaskarhms.com`           | `Doctor@123` |
 
> ⚠️ Change these default passwords (or remove the seed accounts) before deploying anywhere public.
 
Patients can self-register from the **Register** page.
 
---
 
## 📸 Screenshots
 
*(Add screenshots of the dashboard, booking page, and admin panel here once available)*
 
---
 
## 📌 Notes
 
- Built with plain PHP and PDO — no framework — so it's easy to read, learn from, and extend.
- Uses Bootstrap 5 + Bootstrap Icons via CDN, so an internet connection is needed for styling to load properly (or download them locally and update the `<link>` tags in `includes/header.php`).
- This project was built as part of an AI/ML & web development learning journey.
---
 
## 📄 License
 
This project is open for educational and personal use. Feel free to fork and build on it.
 
---
 
### 👨‍💻 Author
 
**Bhaskar Mehta**
[GitHub](https://github.com/Bhaskar-Mehta) · [LinkedIn](#) · [Instagram: @bhaskar__mehta](#)
