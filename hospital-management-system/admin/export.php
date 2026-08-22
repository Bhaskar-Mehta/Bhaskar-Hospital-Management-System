<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$type = $_GET['type'] ?? '';
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

switch ($type) {

    case 'patients':
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?';
            $like = "%$search%";
            $params = [$like, $like, $like];
        }
        $stmt = $pdo->prepare("SELECT id, name, email, phone, gender, dob, address, status, created_at FROM patients $where ORDER BY created_at DESC");
        $stmt->execute($params);
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('patients_' . date('Ymd_His') . '.csv', ['ID', 'Name', 'Email', 'Phone', 'Gender', 'DOB', 'Address', 'Status', 'Registered'], $rows);
        break;

    case 'doctors':
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE name LIKE ? OR email LIKE ? OR specialization LIKE ?';
            $like = "%$search%";
            $params = [$like, $like, $like];
        }
        $stmt = $pdo->prepare("SELECT id, name, email, specialization, qualification, phone, consultation_fee, status, created_at FROM doctors $where ORDER BY created_at DESC");
        $stmt->execute($params);
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('doctors_' . date('Ymd_His') . '.csv', ['ID', 'Name', 'Email', 'Specialization', 'Qualification', 'Phone', 'Fee', 'Status', 'Registered'], $rows);
        break;

    case 'appointments':
        $where = '';
        $params = [];
        if ($status && in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
            $where = 'WHERE a.status = ?';
            $params[] = $status;
        }
        $stmt = $pdo->prepare("
            SELECT a.id, p.name AS patient_name, d.name AS doctor_name, a.appointment_date, a.appointment_time, a.reason, a.status, a.created_at
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            JOIN doctors d ON d.id = a.doctor_id
            $where
            ORDER BY a.appointment_date DESC
        ");
        $stmt->execute($params);
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('appointments_' . date('Ymd_His') . '.csv', ['ID', 'Patient', 'Doctor', 'Date', 'Time', 'Reason', 'Status', 'Created At'], $rows);
        break;

    case 'payments':
        // Same 1:1-per-appointment source as the billing page, so the export
        // can never contain duplicate receipts for the same visit.
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE p.name LIKE ? OR d.name LIKE ? OR pay.receipt_no LIKE ?';
            $like = "%$search%";
            $params = [$like, $like, $like];
        }
        $stmt = $pdo->prepare("
            SELECT pay.receipt_no, p.name AS patient_name, d.name AS doctor_name, a.appointment_date,
                   pay.consultation_fee, pay.tax_amount, pay.amount, pay.payment_method, pay.payment_status, pay.transaction_id, pay.paid_at
            FROM payments pay
            JOIN patients p ON p.id = pay.patient_id
            JOIN doctors d ON d.id = pay.doctor_id
            JOIN appointments a ON a.id = pay.appointment_id
            $where
            ORDER BY pay.created_at DESC
        ");
        $stmt->execute($params);
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('billing_' . date('Ymd_His') . '.csv', ['Receipt No', 'Patient', 'Doctor', 'Visit Date', 'Consultation Fee', 'Tax', 'Total Amount', 'Method', 'Status', 'Transaction ID', 'Paid At'], $rows);
        break;

    case 'feedback':
        $stmt = $pdo->query("
            SELECT p.name AS patient_name, d.name AS doctor_name, a.appointment_date, f.rating, f.comments, f.created_at
            FROM feedback f
            JOIN patients p ON p.id = f.patient_id
            JOIN doctors d ON d.id = f.doctor_id
            JOIN appointments a ON a.id = f.appointment_id
            ORDER BY f.created_at DESC
        ");
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('feedback_' . date('Ymd_His') . '.csv', ['Patient', 'Doctor', 'Visit Date', 'Rating', 'Comments', 'Submitted At'], $rows);
        break;

    case 'prescriptions':
        $stmt = $pdo->query("
            SELECT p.name AS patient_name, d.name AS doctor_name, a.appointment_date, pr.diagnosis, pr.medicines, pr.dosage_instructions, pr.tests_recommended, pr.follow_up_date, pr.created_at
            FROM prescriptions pr
            JOIN patients p ON p.id = pr.patient_id
            JOIN doctors d ON d.id = pr.doctor_id
            JOIN appointments a ON a.id = pr.appointment_id
            ORDER BY pr.created_at DESC
        ");
        $rows = array_map(fn($r) => array_values($r), $stmt->fetchAll());
        export_csv('prescriptions_' . date('Ymd_His') . '.csv', ['Patient', 'Doctor', 'Visit Date', 'Diagnosis', 'Medicines', 'Dosage Instructions', 'Tests Recommended', 'Follow-up Date', 'Created At'], $rows);
        break;

    default:
        set_flash('error', 'Unknown export type.');
        redirect('dashboard.php');
}
