<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id && $action === 'cancel') {
        $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        set_flash('success', 'Appointment cancelled by admin.');
    } elseif ($id && $action === 'delete') {
        $pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
        set_flash('success', 'Appointment record deleted.');
    }
    redirect('appointments.php' . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : ''));
}

$statusFilter = $_GET['status'] ?? '';
$where = '';
$params = [];
if ($statusFilter && in_array($statusFilter, ['pending', 'confirmed', 'completed', 'cancelled'])) {
    $where = 'WHERE a.status = ?';
    $params[] = $statusFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM appointments a $where");
$countStmt->execute($params);
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->prepare("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$pageTitle = 'Manage Appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="mb-0">All Appointments</h4>
  <div class="d-flex gap-2">
    <select class="form-select form-select-sm" onchange="location.href='appointments.php?status='+this.value">
      <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All Statuses</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
      <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
      <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>
    <a href="export.php?type=appointments<?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
  </div>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (!$appointments): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No appointments found.</td></tr>
        <?php endif; ?>
        <?php foreach ($appointments as $a): ?>
          <tr>
            <td><?= clean($a['patient_name']) ?></td>
            <td>Dr. <?= clean($a['doctor_name']) ?></td>
            <td><?= clean($a['appointment_date']) ?></td>
            <td><?= clean(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= clean($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td>
              <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-outline-warning" onclick="return confirm('Cancel this appointment?')">Cancel</button></form>
              <?php endif; ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete this appointment record?');">
                <input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'appointments.php' . ($statusFilter ? '?status=' . urlencode($statusFilter) : '')); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
