<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$totalPatients = $pdo->query('SELECT COUNT(*) c FROM patients')->fetch()['c'];
$totalDoctors  = $pdo->query('SELECT COUNT(*) c FROM doctors')->fetch()['c'];
$totalAppts    = $pdo->query('SELECT COUNT(*) c FROM appointments')->fetch()['c'];
$pendingAppts  = $pdo->query("SELECT COUNT(*) c FROM appointments WHERE status = 'pending'")->fetch()['c'];
$revenue       = $pdo->query("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE payment_status = 'paid'")->fetch()['s'];

$recentAppts = $pdo->query("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    ORDER BY a.created_at DESC LIMIT 6
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Admin Overview</h3>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card bg-1"><div class="stat-number"><?= $totalPatients ?></div><div>Patients</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-2"><div class="stat-number"><?= $totalDoctors ?></div><div>Doctors</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-3"><div class="stat-number"><?= $pendingAppts ?></div><div>Pending Appointments</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-4"><div class="stat-number">NPR <?= number_format($revenue, 0) ?></div><div>Revenue Collected</div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <a href="patients.php" class="text-decoration-none">
      <div class="card p-3"><i class="bi bi-people fs-3 text-primary"></i><h6 class="mt-2">Manage Patients</h6></div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="doctors.php" class="text-decoration-none">
      <div class="card p-3"><i class="bi bi-person-badge fs-3 text-success"></i><h6 class="mt-2">Manage Doctors</h6></div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="billing.php" class="text-decoration-none">
      <div class="card p-3"><i class="bi bi-receipt fs-3 text-warning"></i><h6 class="mt-2">Billing Records</h6></div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="prescriptions.php" class="text-decoration-none">
      <div class="card p-3"><i class="bi bi-file-medical fs-3 text-info"></i><h6 class="mt-2">Prescriptions</h6></div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="feedback.php" class="text-decoration-none">
      <div class="card p-3"><i class="bi bi-chat-dots fs-3 text-danger"></i><h6 class="mt-2">Feedback</h6></div>
    </a>
  </div>
</div>

<h5 class="mb-3">Recent Appointments (<?= $totalAppts ?> total)</h5>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentAppts as $a): ?>
          <tr>
            <td><?= clean($a['patient_name']) ?></td>
            <td>Dr. <?= clean($a['doctor_name']) ?></td>
            <td><?= clean($a['appointment_date']) ?></td>
            <td><?= status_badge($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
