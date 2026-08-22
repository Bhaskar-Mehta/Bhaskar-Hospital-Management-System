<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$patientId = $_SESSION['patient_id'];

$countStmt = $pdo->prepare('SELECT COUNT(*) c FROM payments WHERE patient_id = ?');
$countStmt->execute([$patientId]);
$pager = paginate($countStmt->fetch()['c'], 8);

// appointment_id is UNIQUE on payments, so this is guaranteed one row per visit.
$stmt = $pdo->prepare("
    SELECT pay.*, d.name AS doctor_name, a.appointment_date
    FROM payments pay
    JOIN doctors d ON d.id = pay.doctor_id
    JOIN appointments a ON a.id = pay.appointment_id
    WHERE pay.patient_id = ?
    ORDER BY pay.created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute([$patientId]);
$bills = $stmt->fetchAll();

$pageTitle = 'Billing';
require_once __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">My Billing History</h4>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Receipt No.</th><th>Doctor</th><th>Visit Date</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (!$bills): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No bills yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($bills as $b): ?>
          <tr>
            <td><?= clean($b['receipt_no']) ?></td>
            <td>Dr. <?= clean($b['doctor_name']) ?></td>
            <td><?= clean($b['appointment_date']) ?></td>
            <td>NPR <?= number_format($b['amount'], 2) ?></td>
            <td><?= clean($b['payment_method']) ?></td>
            <td><?= status_badge($b['payment_status']) ?></td>
            <td><a href="receipt.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary">View Receipt</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'billing.php'); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
