<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_doctor();

$doctorId = $_SESSION['doctor_id'];

$byStatus = $pdo->prepare('SELECT status, COUNT(*) c FROM appointments WHERE doctor_id = ? GROUP BY status');
$byStatus->execute([$doctorId]);
$statusCounts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($byStatus->fetchAll() as $row) { $statusCounts[$row['status']] = $row['c']; }

$today = $pdo->prepare("
    SELECT a.*, p.name AS patient_name, p.phone
    FROM appointments a JOIN patients p ON p.id = a.patient_id
    WHERE a.doctor_id = ? AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC
");
$today->execute([$doctorId]);
$todayAppointments = $today->fetchAll();

$pageTitle = 'Doctor Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Welcome, Dr. <?= clean($_SESSION['doctor_name']) ?> 👋</h3>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card bg-3"><div class="stat-number"><?= $statusCounts['pending'] ?></div><div>Pending Requests</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-2"><div class="stat-number"><?= $statusCounts['confirmed'] ?></div><div>Confirmed</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-1"><div class="stat-number"><?= $statusCounts['completed'] ?></div><div>Completed</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-4"><div class="stat-number"><?= $statusCounts['cancelled'] ?></div><div>Cancelled</div></div></div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Today's Appointments</h5>
  <a href="appointments.php" class="btn btn-outline-secondary btn-sm">View All Appointments</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Phone</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (!$todayAppointments): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No appointments scheduled for today.</td></tr>
        <?php endif; ?>
        <?php foreach ($todayAppointments as $a): ?>
          <tr>
            <td><?= clean($a['patient_name']) ?></td>
            <td><?= clean($a['phone']) ?></td>
            <td><?= clean(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= clean($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
