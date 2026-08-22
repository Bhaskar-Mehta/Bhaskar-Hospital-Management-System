<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$patientId = $_SESSION['patient_id'];

$countStmt = $pdo->prepare('SELECT COUNT(*) c FROM appointments WHERE patient_id = ?');
$countStmt->execute([$patientId]);
$pager = paginate($countStmt->fetch()['c'], 8);

$stmt = $pdo->prepare("
    SELECT a.*, d.name AS doctor_name, d.specialization,
           p.id AS prescription_id
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    LEFT JOIN prescriptions p ON p.appointment_id = a.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();

$pageTitle = 'My Appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">My Appointment History</h4>
  <a href="book_appointment.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Book Appointment</a>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Doctor</th><th>Specialization</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Prescription</th></tr></thead>
      <tbody>
        <?php if (!$appointments): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No appointments found.</td></tr>
        <?php endif; ?>
        <?php foreach ($appointments as $a): ?>
          <tr>
            <td>Dr. <?= clean($a['doctor_name']) ?></td>
            <td><?= clean($a['specialization']) ?></td>
            <td><?= clean($a['appointment_date']) ?></td>
            <td><?= clean(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= clean($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td>
              <?php if ($a['prescription_id']): ?>
                <a href="prescription.php?id=<?= $a['prescription_id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'appointments.php'); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
