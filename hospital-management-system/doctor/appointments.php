<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_doctor();

$doctorId = $_SESSION['doctor_id'];

// ---- Handle confirm / cancel actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // Make sure the appointment actually belongs to this doctor before touching it.
    $check = $pdo->prepare('SELECT * FROM appointments WHERE id = ? AND doctor_id = ?');
    $check->execute([$appointmentId, $doctorId]);
    $appt = $check->fetch();

    if ($appt) {
        if ($action === 'confirm' && $appt['status'] === 'pending') {
            $pdo->prepare('UPDATE appointments SET status = "confirmed" WHERE id = ?')->execute([$appointmentId]);
            set_flash('success', 'Appointment confirmed. The patient will see it as Confirmed.');
        } elseif ($action === 'cancel' && in_array($appt['status'], ['pending', 'confirmed'])) {
            $pdo->prepare('UPDATE appointments SET status = "cancelled" WHERE id = ?')->execute([$appointmentId]);
            set_flash('success', 'Appointment cancelled.');
        }
    }
    redirect('appointments.php' . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : ''));
}

$statusFilter = $_GET['status'] ?? '';
$where = 'WHERE a.doctor_id = ?';
$params = [$doctorId];
if ($statusFilter && in_array($statusFilter, ['pending', 'confirmed', 'completed', 'cancelled'])) {
    $where .= ' AND a.status = ?';
    $params[] = $statusFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM appointments a $where");
$countStmt->execute($params);
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->prepare("
    SELECT a.*, p.name AS patient_name, p.phone, p.email
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$pageTitle = 'My Appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Appointments</h4>
  <select class="form-select form-select-sm w-auto" onchange="location.href='appointments.php?status='+this.value">
    <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All Statuses</option>
    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
    <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
  </select>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Contact</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (!$appointments): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No appointments found.</td></tr>
        <?php endif; ?>
        <?php foreach ($appointments as $a): ?>
          <tr>
            <td><?= clean($a['patient_name']) ?></td>
            <td><?= clean($a['phone']) ?><br><small class="text-muted"><?= clean($a['email']) ?></small></td>
            <td><?= clean($a['appointment_date']) ?></td>
            <td><?= clean(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= clean($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td>
              <?php if ($a['status'] === 'pending'): ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                  <input type="hidden" name="action" value="confirm">
                  <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Accept</button>
                </form>
                <form method="post" class="d-inline">
                  <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                  <input type="hidden" name="action" value="cancel">
                  <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this appointment?')">Decline</button>
                </form>
              <?php elseif ($a['status'] === 'confirmed'): ?>
                <a href="consult.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-primary">Complete Visit</a>
                <form method="post" class="d-inline">
                  <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                  <input type="hidden" name="action" value="cancel">
                  <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this appointment?')">Cancel</button>
                </form>
              <?php elseif ($a['status'] === 'completed'): ?>
                <a href="consult.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-secondary">View Record</a>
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

<?php render_pagination($pager, 'appointments.php' . ($statusFilter ? '?status=' . urlencode($statusFilter) : '')); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
