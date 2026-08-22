<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$patientId = $_SESSION['patient_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 5);
    $comments = trim($_POST['comments'] ?? '');

    $check = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND patient_id = ? AND status = 'completed'");
    $check->execute([$appointmentId, $patientId]);
    $appt = $check->fetch();

    if (!$appt) {
        $errors[] = 'Invalid appointment.';
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO feedback (appointment_id, patient_id, doctor_id, rating, comments)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), comments = VALUES(comments)
        ');
        $stmt->execute([$appointmentId, $patientId, $appt['doctor_id'], max(1, min(5, $rating)), $comments ?: null]);
        set_flash('success', 'Thank you for your feedback!');
        redirect('feedback.php');
    }
}

$completed = $pdo->prepare("
    SELECT a.id, a.appointment_date, d.name AS doctor_name, f.id AS feedback_id, f.rating, f.comments
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    LEFT JOIN feedback f ON f.appointment_id = a.id
    WHERE a.patient_id = ? AND a.status = 'completed'
    ORDER BY a.appointment_date DESC
");
$completed->execute([$patientId]);
$visits = $completed->fetchAll();

$pageTitle = 'Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">Share Feedback</h4>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $e): ?><?= clean($e) ?><?php endforeach; ?></div>
<?php endif; ?>

<?php if (!$visits): ?>
  <div class="alert alert-info">You can leave feedback after a completed appointment.</div>
<?php endif; ?>

<?php foreach ($visits as $v): ?>
  <div class="card mb-3">
    <div class="card-body">
      <h6>Dr. <?= clean($v['doctor_name']) ?> — <?= clean($v['appointment_date']) ?></h6>
      <?php if ($v['feedback_id']): ?>
        <p class="mb-1">Your rating: <strong><?= clean($v['rating']) ?>/5</strong></p>
        <p class="text-muted mb-0"><?= clean($v['comments'] ?: 'No comments left.') ?></p>
      <?php else: ?>
        <form method="post" class="row g-2 align-items-center">
          <input type="hidden" name="appointment_id" value="<?= $v['id'] ?>">
          <div class="col-auto">
            <select name="rating" class="form-select form-select-sm">
              <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
            </select>
          </div>
          <div class="col">
            <input type="text" name="comments" class="form-control form-control-sm" placeholder="Optional comments">
          </div>
          <div class="col-auto">
            <button class="btn btn-sm btn-primary">Submit</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
