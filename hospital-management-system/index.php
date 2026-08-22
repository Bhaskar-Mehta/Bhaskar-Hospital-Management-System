<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero mb-5">
  <div class="row align-items-center">
    <div class="col-lg-7">
      <h1 class="fw-bold mb-3">Bhaskar Hospital Management System</h1>
      <p class="lead mb-4">Book appointments, manage patient records, and track doctor schedules — all from one clean, simple dashboard.</p>
      <?php if (empty($_SESSION['patient_id']) && empty($_SESSION['doctor_id']) && empty($_SESSION['admin_id'])): ?>
        <a href="register.php" class="btn btn-light btn-lg me-2">Register as Patient</a>
        <a href="login.php" class="btn btn-outline-light btn-lg">Login</a>
      <?php endif; ?>
    </div>
    <div class="col-lg-5 text-center d-none d-lg-block">
      <i class="bi bi-hospital" style="font-size: 10rem; opacity: 0.85;"></i>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <i class="bi bi-person-heart fs-1 text-primary"></i>
        <h5 class="mt-3">For Patients</h5>
        <p class="text-muted">Register, log in, book appointments with the right doctor, and keep track of your visit history and bills in one place.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <i class="bi bi-clipboard2-pulse fs-1 text-success"></i>
        <h5 class="mt-3">For Doctors</h5>
        <p class="text-muted">See your upcoming appointments, confirm or decline requests, and add prescriptions after each consultation.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <i class="bi bi-speedometer2 fs-1 text-warning"></i>
        <h5 class="mt-3">For Admins</h5>
        <p class="text-muted">Manage patients, doctors, appointments, feedback and billing records from a single dashboard, with CSV export.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
