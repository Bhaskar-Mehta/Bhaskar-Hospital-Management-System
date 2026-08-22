<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_doctor();

$doctorId = $_SESSION['doctor_id'];
$appointmentId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT a.*, p.name AS patient_name
    FROM appointments a JOIN patients p ON p.id = a.patient_id
    WHERE a.id = ? AND a.doctor_id = ?
");
$stmt->execute([$appointmentId, $doctorId]);
$appt = $stmt->fetch();

if (!$appt) {
    set_flash('error', 'Appointment not found.');
    redirect('appointments.php');
}

// Load existing prescription/payment if this visit was already completed once (view/edit mode)
$rxStmt = $pdo->prepare('SELECT * FROM prescriptions WHERE appointment_id = ?');
$rxStmt->execute([$appointmentId]);
$existingRx = $rxStmt->fetch();

$payStmt = $pdo->prepare('SELECT * FROM payments WHERE appointment_id = ?');
$payStmt->execute([$appointmentId]);
$existingPay = $payStmt->fetch();

$doctorFeeStmt = $pdo->prepare('SELECT consultation_fee FROM doctors WHERE id = ?');
$doctorFeeStmt->execute([$doctorId]);
$defaultFee = $doctorFeeStmt->fetch()['consultation_fee'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diagnosis   = trim($_POST['diagnosis'] ?? '');
    $medicines   = trim($_POST['medicines'] ?? '');
    $dosage      = trim($_POST['dosage_instructions'] ?? '');
    $tests       = trim($_POST['tests_recommended'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');
    $followUp    = trim($_POST['follow_up_date'] ?? '');
    $fee         = (float) ($_POST['consultation_fee'] ?? $defaultFee);
    $tax         = (float) ($_POST['tax_amount'] ?? 0);
    $method      = $_POST['payment_method'] ?? 'Cash';
    $payStatus   = $_POST['payment_status'] ?? 'pending';
    $txnId       = trim($_POST['transaction_id'] ?? '');

    if ($diagnosis === '') $errors[] = 'Diagnosis is required.';

    if (empty($errors)) {
        $pdo->beginTransaction();

        // Prescription: appointment_id is UNIQUE, so upsert instead of insert-blind.
        $pdo->prepare("
            INSERT INTO prescriptions (appointment_id, patient_id, doctor_id, diagnosis, medicines, dosage_instructions, tests_recommended, notes, follow_up_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              diagnosis = VALUES(diagnosis), medicines = VALUES(medicines),
              dosage_instructions = VALUES(dosage_instructions), tests_recommended = VALUES(tests_recommended),
              notes = VALUES(notes), follow_up_date = VALUES(follow_up_date)
        ")->execute([$appointmentId, $appt['patient_id'], $doctorId, $diagnosis, $medicines ?: null, $dosage ?: null, $tests ?: null, $notes ?: null, $followUp ?: null]);

        // Payment: same 1:1-per-appointment guarantee — this is what stops duplicate receipts.
        $amount = $fee + $tax;
        $receiptNo = generate_receipt_no($appointmentId);
        $paidAt = $payStatus === 'paid' ? date('Y-m-d H:i:s') : null;

        $pdo->prepare("
            INSERT INTO payments (appointment_id, patient_id, doctor_id, receipt_no, amount, consultation_fee, tax_amount, payment_method, payment_status, transaction_id, paid_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              amount = VALUES(amount), consultation_fee = VALUES(consultation_fee), tax_amount = VALUES(tax_amount),
              payment_method = VALUES(payment_method), payment_status = VALUES(payment_status),
              transaction_id = VALUES(transaction_id), paid_at = VALUES(paid_at)
        ")->execute([$appointmentId, $appt['patient_id'], $doctorId, $receiptNo, $amount, $fee, $tax, $method, $payStatus, $txnId ?: null, $paidAt]);

        $pdo->prepare('UPDATE appointments SET status = "completed" WHERE id = ?')->execute([$appointmentId]);

        $pdo->commit();
        set_flash('success', 'Visit completed. Prescription and bill saved.');
        redirect('appointments.php');
    }
}

$pageTitle = 'Complete Visit';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Complete Visit — <?= clean($appt['patient_name']) ?> (<?= clean($appt['appointment_date']) ?>)</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post">
          <h6 class="text-muted mb-2">Prescription</h6>
          <div class="mb-3">
            <label class="form-label">Diagnosis</label>
            <input type="text" name="diagnosis" class="form-control" value="<?= clean($existingRx['diagnosis'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Medicines</label>
            <textarea name="medicines" class="form-control" rows="3" placeholder="e.g. Paracetamol 500mg, Amoxicillin 250mg"><?= clean($existingRx['medicines'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Dosage Instructions</label>
            <textarea name="dosage_instructions" class="form-control" rows="2" placeholder="e.g. 1 tablet twice daily after meals for 5 days"><?= clean($existingRx['dosage_instructions'] ?? '') ?></textarea>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Tests Recommended</label>
              <input type="text" name="tests_recommended" class="form-control" value="<?= clean($existingRx['tests_recommended'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Follow-up Date</label>
              <input type="date" name="follow_up_date" class="form-control" value="<?= clean($existingRx['follow_up_date'] ?? '') ?>">
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Doctor's Notes</label>
            <textarea name="notes" class="form-control" rows="2"><?= clean($existingRx['notes'] ?? '') ?></textarea>
          </div>

          <h6 class="text-muted mb-2">Billing</h6>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Consultation Fee (NPR)</label>
              <input type="number" step="0.01" name="consultation_fee" class="form-control" value="<?= clean($existingPay['consultation_fee'] ?? $defaultFee) ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Tax (NPR)</label>
              <input type="number" step="0.01" name="tax_amount" class="form-control" value="<?= clean($existingPay['tax_amount'] ?? 0) ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Payment Method</label>
              <select name="payment_method" class="form-select">
                <?php foreach (['Cash', 'Card', 'Online', 'Insurance'] as $m): ?>
                  <option <?= ($existingPay['payment_method'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Payment Status</label>
              <select name="payment_status" class="form-select">
                <option value="pending" <?= ($existingPay['payment_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid" <?= ($existingPay['payment_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="refunded" <?= ($existingPay['payment_status'] ?? '') === 'refunded' ? 'selected' : '' ?>>Refunded</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Transaction ID (optional)</label>
              <input type="text" name="transaction_id" class="form-control" value="<?= clean($existingPay['transaction_id'] ?? '') ?>">
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100">Save & Mark Completed</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
