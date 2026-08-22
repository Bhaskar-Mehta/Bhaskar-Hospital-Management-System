<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$countStmt = $pdo->query('SELECT COUNT(*) c FROM prescriptions');
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->query("
    SELECT pr.*, p.name AS patient_name, d.name AS doctor_name, a.appointment_date
    FROM prescriptions pr
    JOIN patients p ON p.id = pr.patient_id
    JOIN doctors d ON d.id = pr.doctor_id
    JOIN appointments a ON a.id = pr.appointment_id
    ORDER BY pr.created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$prescriptions = $stmt->fetchAll();

$pageTitle = 'Prescriptions';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">All Prescriptions</h4>
  <a href="export.php?type=prescriptions" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Doctor</th><th>Visit Date</th><th>Diagnosis</th><th>Follow-up</th></tr></thead>
      <tbody>
        <?php if (!$prescriptions): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No prescriptions recorded yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($prescriptions as $p): ?>
          <tr>
            <td><?= clean($p['patient_name']) ?></td>
            <td>Dr. <?= clean($p['doctor_name']) ?></td>
            <td><?= clean($p['appointment_date']) ?></td>
            <td><?= clean($p['diagnosis'] ?: '—') ?></td>
            <td><?= clean($p['follow_up_date'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'prescriptions.php'); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
