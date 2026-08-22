<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_patient();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT pay.*, d.name AS doctor_name, d.specialization, pt.name AS patient_name, pt.email AS patient_email,
           a.appointment_date, a.appointment_time
    FROM payments pay
    JOIN doctors d ON d.id = pay.doctor_id
    JOIN patients pt ON pt.id = pay.patient_id
    JOIN appointments a ON a.id = pay.appointment_id
    WHERE pay.id = ? AND pay.patient_id = ?
");
$stmt->execute([$id, $_SESSION['patient_id']]);
$bill = $stmt->fetch();

if (!$bill) {
    set_flash('error', 'Receipt not found.');
    redirect('billing.php');
}

$pageTitle = 'Receipt';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Receipt <?= clean($bill['receipt_no']) ?></span>
        <button class="btn btn-sm btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
      </div>
      <div class="card-body receipt-box m-3">
        <div class="text-center mb-3">
          <h5>Bhaskar Hospital Management System</h5>
          <small class="text-muted">Official Payment Receipt</small>
        </div>
        <hr>
        <div class="row mb-2"><div class="col-6">Receipt No.</div><div class="col-6 text-end"><?= clean($bill['receipt_no']) ?></div></div>
        <div class="row mb-2"><div class="col-6">Patient</div><div class="col-6 text-end"><?= clean($bill['patient_name']) ?></div></div>
        <div class="row mb-2"><div class="col-6">Doctor</div><div class="col-6 text-end">Dr. <?= clean($bill['doctor_name']) ?> (<?= clean($bill['specialization']) ?>)</div></div>
        <div class="row mb-2"><div class="col-6">Visit Date</div><div class="col-6 text-end"><?= clean($bill['appointment_date']) ?> <?= clean(substr($bill['appointment_time'], 0, 5)) ?></div></div>
        <hr>
        <div class="row mb-2"><div class="col-6">Consultation Fee</div><div class="col-6 text-end">NPR <?= number_format($bill['consultation_fee'], 2) ?></div></div>
        <div class="row mb-2"><div class="col-6">Tax</div><div class="col-6 text-end">NPR <?= number_format($bill['tax_amount'], 2) ?></div></div>
        <div class="row mb-2 fw-bold"><div class="col-6">Total Amount</div><div class="col-6 text-end">NPR <?= number_format($bill['amount'], 2) ?></div></div>
        <hr>
        <div class="row mb-2"><div class="col-6">Payment Method</div><div class="col-6 text-end"><?= clean($bill['payment_method']) ?></div></div>
        <div class="row mb-2"><div class="col-6">Transaction ID</div><div class="col-6 text-end"><?= clean($bill['transaction_id'] ?: '—') ?></div></div>
        <div class="row mb-2"><div class="col-6">Status</div><div class="col-6 text-end"><?= status_badge($bill['payment_status']) ?></div></div>
        <div class="row"><div class="col-6">Paid On</div><div class="col-6 text-end"><?= clean($bill['paid_at'] ?: '—') ?></div></div>
      </div>
      <div class="card-footer no-print">
        <a href="billing.php" class="btn btn-sm btn-secondary">Back</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
