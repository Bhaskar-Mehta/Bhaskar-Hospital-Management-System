<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// ---- Actions: block / unblock / delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id) {
        if ($action === 'block') {
            $pdo->prepare("UPDATE patients SET status = 'blocked' WHERE id = ?")->execute([$id]);
            set_flash('success', 'Patient blocked.');
        } elseif ($action === 'unblock') {
            $pdo->prepare("UPDATE patients SET status = 'active' WHERE id = ?")->execute([$id]);
            set_flash('success', 'Patient unblocked.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([$id]);
            set_flash('success', 'Patient record deleted.');
        }
    }
    redirect('patients.php' . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : ''));
}

$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?';
    $like = "%$search%";
    $params = [$like, $like, $like];
}

// NOTE: password column is intentionally never selected here.
$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM patients $where");
$countStmt->execute($params);
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->prepare("
    SELECT id, name, email, phone, gender, dob, address, status, created_at
    FROM patients $where
    ORDER BY created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$patients = $stmt->fetchAll();

$pageTitle = 'Manage Patients';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="mb-0">Patients</h4>
  <div class="d-flex gap-2">
    <form class="d-flex" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, phone" value="<?= clean($search) ?>">
      <button class="btn btn-sm btn-outline-secondary ms-1">Search</button>
    </form>
    <a href="export.php?type=patients<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
  </div>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Gender</th><th>Registered</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (!$patients): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No patients found.</td></tr>
        <?php endif; ?>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td><?= clean($p['name']) ?></td>
            <td><?= clean($p['email']) ?></td>
            <td><?= clean($p['phone'] ?: '—') ?></td>
            <td><?= clean($p['gender'] ?: '—') ?></td>
            <td><?= clean(date('Y-m-d', strtotime($p['created_at']))) ?></td>
            <td><?= status_badge($p['status']) ?></td>
            <td>
              <?php if ($p['status'] === 'active'): ?>
                <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="block"><button class="btn btn-sm btn-outline-warning">Block</button></form>
              <?php else: ?>
                <form method="post" class="d-inline"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="unblock"><button class="btn btn-sm btn-outline-success">Unblock</button></form>
              <?php endif; ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this patient permanently? This also removes their appointments.');">
                <input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'patients.php' . ($search !== '' ? '?q=' . urlencode($search) : '')); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
