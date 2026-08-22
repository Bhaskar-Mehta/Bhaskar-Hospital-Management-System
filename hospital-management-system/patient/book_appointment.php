<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$patientId = $_SESSION['patient_id'];
$errors = [];

$doctors = $pdo->query("SELECT * FROM doctors WHERE status = 'active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorId = (int) ($_POST['doctor_id'] ?? 0);
    $date     = trim($_POST['appointment_date'] ?? '');
    $time     = trim($_POST['appointment_time'] ?? '');
    $reason   = trim($_POST['reason'] ?? '');

    if (!$doctorId) $errors[] = 'Please choose a doctor.';
    if ($date === '' || strtotime($date) < strtotime(date('Y-m-d'))) $errors[] = 'Please choose a valid, future date.';
    if ($time === '') $errors[] = 'Please choose a time.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, "pending")');
        $stmt->execute([$patientId, $doctorId, $date, $time, $reason ?: null]);
        set_flash('success', 'Appointment requested! The doctor will confirm it shortly.');
        redirect('appointments.php');
    }
}

$pageTitle = 'Book Appointment';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Book an Appointment</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Choose Doctor</label>
            <select name="doctor_id" class="form-select" required>
              <option value="">-- Select a doctor --</option>
              <?php foreach ($doctors as $d): ?>
                <option value="<?= $d['id'] ?>"><?= clean($d['name']) ?> — <?= clean($d['specialization']) ?> (NPR <?= number_format($d['consultation_fee'], 2) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Date</label>
              <input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Time</label>
              <input type="time" name="appointment_time" class="form-control" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Reason for visit (optional)</label>
            <textarea name="reason" class="form-control" rows="3" placeholder="Briefly describe your symptoms or reason for the visit"></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100">Request Appointment</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
