<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$patientId = $_SESSION['patient_id'];

$total = $pdo->prepare('SELECT COUNT(*) c FROM appointments WHERE patient_id = ?');
$total->execute([$patientId]);
$totalCount = $total->fetch()['c'];

$byStatus = $pdo->prepare('SELECT status, COUNT(*) c FROM appointments WHERE patient_id = ? GROUP BY status');
$byStatus->execute([$patientId]);
$statusCounts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($byStatus->fetchAll() as $row) {
    $statusCounts[$row['status']] = $row['c'];
}

$recent = $pdo->prepare('
    SELECT a.*, d.name AS doctor_name, d.specialization
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 5
');
$recent->execute([$patientId]);
$recentAppointments = $recent->fetchAll();

$pageTitle = 'Patient Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Welcome back, <?= clean($_SESSION['patient_name']) ?> 👋</h3>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6"><div class="stat-card bg-1"><div class="stat-number"><?= $totalCount ?></div><div>Total Appointments</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-3"><div class="stat-number"><?= $statusCounts['pending'] ?></div><div>Pending</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-2"><div class="stat-number"><?= $statusCounts['confirmed'] ?></div><div>Confirmed</div></div></div>
  <div class="col-md-3 col-6"><div class="stat-card bg-4"><div class="stat-number"><?= $statusCounts['completed'] ?></div><div>Completed</div></div></div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Recent Appointments</h5>
  <div>
    <a href="book_appointment.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Book Appointment</a>
    <a href="appointments.php" class="btn btn-outline-secondary btn-sm">View All</a>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Doctor</th><th>Specialization</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (!$recentAppointments): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No appointments yet. <a href="book_appointment.php">Book your first appointment</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentAppointments as $a): ?>
          <tr>
            <td>Dr. <?= clean($a['doctor_name']) ?></td>
            <td><?= clean($a['specialization']) ?></td>
            <td><?= clean($a['appointment_date']) ?></td>
            <td><?= clean(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= status_badge($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
