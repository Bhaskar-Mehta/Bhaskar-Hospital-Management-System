<?php
// Expects $pageTitle to optionally be set before include.
// Detects which role (if any) is logged in to build the right nav.
$loggedRole = null;
$loggedName = null;
if (!empty($_SESSION['patient_id'])) { $loggedRole = 'patient'; $loggedName = $_SESSION['patient_name']; }
if (!empty($_SESSION['doctor_id']))  { $loggedRole = 'doctor';  $loggedName = $_SESSION['doctor_name']; }
if (!empty($_SESSION['admin_id']))   { $loggedRole = 'admin';   $loggedName = $_SESSION['admin_name']; }

// Figure out relative path prefix so this header works from root, /patient, /doctor, /admin
$inSubfolder = strpos($_SERVER['PHP_SELF'], '/patient/') !== false
    || strpos($_SERVER['PHP_SELF'], '/doctor/') !== false
    || strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
$base = $inSubfolder ? '..' : '.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' | ' : '' ?>Bhaskar Hospital Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bhms-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= $base ?>/index.php"><i class="bi bi-hospital me-1"></i>Bhaskar HMS</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto align-items-lg-center">
      <?php if ($loggedRole === 'patient'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/patient/dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/patient/book_appointment.php">Book Appointment</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/patient/appointments.php">My Appointments</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/patient/billing.php">Billing</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/patient/feedback.php">Feedback</a></li>
        <li class="nav-item"><span class="nav-link text-white-50"><i class="bi bi-person-circle"></i> <?= clean($loggedName) ?></span></li>
        <li class="nav-item"><a class="btn btn-sm btn-outline-light ms-2" href="<?= $base ?>/logout.php">Logout</a></li>
      <?php elseif ($loggedRole === 'doctor'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/doctor/dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/doctor/appointments.php">Appointments</a></li>
        <li class="nav-item"><span class="nav-link text-white-50"><i class="bi bi-person-circle"></i> Dr. <?= clean($loggedName) ?></span></li>
        <li class="nav-item"><a class="btn btn-sm btn-outline-light ms-2" href="<?= $base ?>/logout.php">Logout</a></li>
      <?php elseif ($loggedRole === 'admin'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/patients.php">Patients</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/doctors.php">Doctors</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/appointments.php">Appointments</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/billing.php">Billing</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/feedback.php">Feedback</a></li>
        <li class="nav-item"><span class="nav-link text-white-50"><i class="bi bi-person-circle"></i> <?= clean($loggedName) ?></span></li>
        <li class="nav-item"><a class="btn btn-sm btn-outline-light ms-2" href="<?= $base ?>/logout.php">Logout</a></li>
      <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= $base ?>/register.php">Register</a></li>
        <li class="nav-item"><a class="btn btn-sm btn-light ms-2" href="<?= $base ?>/login.php">Login</a></li>
      <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">
<?php render_flash(); ?>
