<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id && ($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM feedback WHERE id = ?')->execute([$id]);
        set_flash('success', 'Feedback deleted.');
    }
    redirect('feedback.php' . (isset($_GET['page']) ? '?page=' . (int) $_GET['page'] : ''));
}

$countStmt = $pdo->query('SELECT COUNT(*) c FROM feedback');
$pager = paginate($countStmt->fetch()['c'], 10);

$stmt = $pdo->query("
    SELECT f.*, p.name AS patient_name, d.name AS doctor_name, a.appointment_date
    FROM feedback f
    JOIN patients p ON p.id = f.patient_id
    JOIN doctors d ON d.id = f.doctor_id
    JOIN appointments a ON a.id = f.appointment_id
    ORDER BY f.created_at DESC
    LIMIT {$pager['perPage']} OFFSET {$pager['offset']}
");
$feedbackList = $stmt->fetchAll();

$avgRating = $pdo->query('SELECT ROUND(AVG(rating),1) a FROM feedback')->fetch()['a'] ?? 0;

$pageTitle = 'Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Patient Feedback <span class="badge bg-secondary">Avg. <?= $avgRating ?: 0 ?>/5</span></h4>
  <a href="export.php?type=feedback" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export CSV</a>
</div>

<div class="card mb-3">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Patient</th><th>Doctor</th><th>Visit Date</th><th>Rating</th><th>Comments</th><th></th></tr></thead>
      <tbody>
        <?php if (!$feedbackList): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No feedback submitted yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($feedbackList as $f): ?>
          <tr>
            <td><?= clean($f['patient_name']) ?></td>
            <td>Dr. <?= clean($f['doctor_name']) ?></td>
            <td><?= clean($f['appointment_date']) ?></td>
            <td><?= str_repeat('★', (int) $f['rating']) . str_repeat('☆', 5 - (int) $f['rating']) ?></td>
            <td><?= clean($f['comments'] ?: '—') ?></td>
            <td>
              <form method="post" onsubmit="return confirm('Delete this feedback?');">
                <input type="hidden" name="id" value="<?= $f['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($pager, 'feedback.php'); ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
