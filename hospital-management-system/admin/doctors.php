<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id) {
        if ($action === 'block') {
            $pdo->prepare("UPDATE doctors SET status = 'blocked' WHERE id = ?")->execute([$id]);
            set_flash('success', 'Doctor account disabled.');
        } elseif ($action === 'unblock') {
            $pdo->prepare("UPDATE doctors SET status = 'active' WHERE id = ?")->execute([$id]);
            set_flash('success', 'Doctor account enabled.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([$id]);
            set_flash('success', 'Doctor record deleted.');
        }
    }
    redirect('doctors.php' . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : ''));
}

$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE name LIKE ? OR email LIKE ? OR specialization LIKE ?';
    $like = "%$search%";
    $params = [$like, $like, $like];
}

// password column intentionally never selected
$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM doctors $where");
$countStmt->execute($params);
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->prepare("
    SELECT id, name, email, specialization, qualification, phone, consultation_fee, status, created_at
    FROM doctors $where
    ORDER BY created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$doctors = $stmt->fetchAll();

$pageTitle = 'Manage Doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="mb-0">Doctors</h4>
  <div class="d-flex gap-2">
    <form class="d-flex" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, specialization" value="<?= clean($search) ?>">
      <button class="btn btn-sm btn-outline-secondary ms-1">Search</button>
    </form>
    <a href="export.php?type=doctors<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
    <a href="add_doctor.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add Doctor</a>
  </div>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Name</th><th>Email</th><th>Specialization</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (!$doctors): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No doctors found.</td></tr>
        <?php endif; ?>
        <?php foreach ($doctors as $d): ?>
          <tr>
            <td>Dr. <?= clean($d['name']) ?></td>
            <td><?= clean($d['email']) ?></td>
            <td><?= clean($d['specialization'] ?: '—') ?></td>
            <td>NPR <?= number_format($d['consultation_fee'], 2) ?></td>
            <td><?= status_badge($d['status']) ?></td>
            <td>
              <?php if ($d['status'] === 'active'): ?>
                <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= $d['id'] ?>"><input type="hidden" name="action" value="block"><button class="btn btn-sm btn-outline-warning">Disable</button></form>
              <?php else: ?>
                <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= $d['id'] ?>"><input type="hidden" name="action" value="unblock"><button class="btn btn-sm btn-outline-success">Enable</button></form>
              <?php endif; ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this doctor permanently? This also removes their appointments.');">
                <input type="hidden" name="id" value="<?= $d['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'doctors.php' . ($search !== '' ? '?q=' . urlencode($search) : '')); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
