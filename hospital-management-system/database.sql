-- ============================================================
-- Bhaskar Hospital Management System - Database Schema
-- ============================================================
CREATE DATABASE IF NOT EXISTS hospital_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_management;

-- ---------------- Patients ----------------
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    dob DATE DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    status ENUM('active','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- Doctors ----------------
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    qualification VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    consultation_fee DECIMAL(10,2) DEFAULT 500.00,
    status ENUM('active','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- Admins ----------------
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(100) DEFAULT 'Administrator',
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- Appointments ----------------
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Feedback ----------------
-- One feedback per appointment (fixes duplicate-record style bugs at the source)
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    comments TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Prescriptions ----------------
-- One prescription record per appointment, with richer clinical detail
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    diagnosis VARCHAR(255) DEFAULT NULL,
    medicines TEXT DEFAULT NULL,          -- e.g. "Paracetamol 500mg - 1 tab twice daily"
    dosage_instructions TEXT DEFAULT NULL,
    tests_recommended VARCHAR(255) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    follow_up_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Payments / Bills ----------------
-- UNIQUE(appointment_id) is the actual fix for the duplicate-bill-receipt bug:
-- previously bills were effectively grouped by (patient, doctor) which produced
-- one blended/duplicated row per patient-doctor pair even across many appointments.
-- Keying the bill to the specific appointment guarantees exactly one receipt per visit.
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    receipt_no VARCHAR(30) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method ENUM('Cash','Card','Online','Insurance') DEFAULT 'Cash',
    payment_status ENUM('pending','paid','refunded') DEFAULT 'pending',
    transaction_id VARCHAR(100) DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Seed data ----------------
-- Default admin login -> username: admin / password: Admin@123
-- (bcrypt hash - verified working with PHP password_verify)
INSERT INTO admins (username, name, password) VALUES
('admin', 'Administrator', '$2y$10$BqNzsVvuktIW4RfCTH1raOvjtjX9Ku3HyuG1tlAcF/oXmrCXXpFCK');

-- A couple of sample doctors so the system isn't empty on first run
-- password for both is: Doctor@123
INSERT INTO doctors (name, email, password, specialization, qualification, phone, consultation_fee) VALUES
('Dr. Anjali Sharma', 'anjali.sharma@bhaskarhms.com', '$2y$10$X4YL8IMkZPRvyoxp6wEacO6Ckjzpo6h3Eq.0dXBEFhg3mySxBLW9u', 'Cardiology', 'MBBS, MD (Cardiology)', '9800000001', 800.00),
('Dr. Ramesh Yadav', 'ramesh.yadav@bhaskarhms.com', '$2y$10$X4YL8IMkZPRvyoxp6wEacO6Ckjzpo6h3Eq.0dXBEFhg3mySxBLW9u', 'General Physician', 'MBBS', '9800000002', 500.00);
