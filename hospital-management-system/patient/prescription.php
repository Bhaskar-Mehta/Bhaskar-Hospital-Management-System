<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, d.name AS doctor_name, d.specialization, d.qualification,
           a.appointment_date, a.appointment_time
    FROM prescriptions p
    JOIN doctors d ON d.id = p.doctor_id
    JOIN appointments a ON a.id = p.appointment_id
    WHERE p.id = ? AND p.patient_id = ?
");
$stmt->execute([$id, $_SESSION['patient_id']]);
$rx = $stmt->fetch();

if (!$rx) {
    set_flash('error', 'Prescription not found.');
    redirect('appointments.php');
}

$pageTitle = 'Prescription';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Prescription</span>
        <button class="btn btn-sm btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
      </div>
      <div class="card-body receipt-box m-3">
        <div class="d-flex justify-content-between mb-3">
          <div>
            <h5 class="mb-0">Dr. <?= clean($rx['doctor_name']) ?></h5>
            <small class="text-muted"><?= clean($rx['specialization']) ?> · <?= clean($rx['qualification']) ?></small>
          </div>
          <div class="text-end">
            <small class="text-muted">Visit Date</small><br>
            <?= clean($rx['appointment_date']) ?> at <?= clean(substr($rx['appointment_time'], 0, 5)) ?>
          </div>
        </div>
        <hr>
        <div class="row mb-3">
          <div class="col-md-6"><strong>Diagnosis</strong><p><?= nl2br(clean($rx['diagnosis'] ?: 'Not specified')) ?></p></div>
          <div class="col-md-6"><strong>Tests Recommended</strong><p><?= nl2br(clean($rx['tests_recommended'] ?: 'None')) ?></p></div>
        </div>
        <div class="mb-3">
          <strong>Medicines</strong>
          <p class="mb-1"><?= nl2br(clean($rx['medicines'] ?: 'Not specified')) ?></p>
        </div>
        <div class="mb-3">
          <strong>Dosage Instructions</strong>
          <p><?= nl2br(clean($rx['dosage_instructions'] ?: '—')) ?></p>
        </div>
        <div class="mb-3">
          <strong>Doctor's Notes</strong>
          <p><?= nl2br(clean($rx['notes'] ?: '—')) ?></p>
        </div>
        <div class="row">
          <div class="col-md-6"><strong>Follow-up Date</strong><p><?= clean($rx['follow_up_date'] ?: 'Not required') ?></p></div>
          <div class="col-md-6"><strong>Issued On</strong><p><?= clean(date('Y-m-d', strtotime($rx['created_at']))) ?></p></div>
        </div>
      </div>
      <div class="card-footer no-print">
        <a href="appointments.php" class="btn btn-sm btn-secondary">Back</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
