<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE p.name LIKE ? OR d.name LIKE ? OR pay.receipt_no LIKE ?';
    $like = "%$search%";
    $params = [$like, $like, $like];
}

// The core fix: payments.appointment_id is UNIQUE, and we always join/group by
// that column (never by patient_id + doctor_id alone), so a patient who has
// seen the same doctor for multiple separate appointments gets one distinct
// receipt row per visit instead of duplicated/blended rows.
$countStmt = $pdo->prepare("
    SELECT COUNT(*) c
    FROM payments pay
    JOIN patients p ON p.id = pay.patient_id
    JOIN doctors d ON d.id = pay.doctor_id
    $where
");
$countStmt->execute($params);
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->prepare("
    SELECT pay.*, p.name AS patient_name, d.name AS doctor_name, a.appointment_date
    FROM payments pay
    JOIN patients p ON p.id = pay.patient_id
    JOIN doctors d ON d.id = pay.doctor_id
    JOIN appointments a ON a.id = pay.appointment_id
    $where
    ORDER BY pay.created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$bills = $stmt->fetchAll();

$pageTitle = 'Billing Records';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="mb-0">Billing Records</h4>
  <div class="d-flex gap-2">
    <form class="d-flex" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search patient, doctor, receipt no." value="<?= clean($search) ?>">
      <button class="btn btn-sm btn-outline-secondary ms-1">Search</button>
    </form>
    <a href="export.php?type=payments<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
  </div>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Receipt No.</th><th>Patient</th><th>Doctor</th><th>Visit Date</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (!$bills): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No billing records found.</td></tr>
        <?php endif; ?>
        <?php foreach ($bills as $b): ?>
          <tr>
            <td><?= clean($b['receipt_no']) ?></td>
            <td><?= clean($b['patient_name']) ?></td>
            <td>Dr. <?= clean($b['doctor_name']) ?></td>
            <td><?= clean($b['appointment_date']) ?></td>
            <td>NPR <?= number_format($b['amount'], 2) ?></td>
            <td><?= clean($b['payment_method']) ?></td>
            <td><?= status_badge($b['payment_status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'billing.php' . ($search !== '' ? '?q=' . urlencode($search) : '')); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
