<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$role = $_POST['role'] ?? ($_GET['role'] ?? 'patient');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        if ($role === 'patient') {
            $stmt = $pdo->prepare('SELECT * FROM patients WHERE email = ?');
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = 'Your account has been blocked. Please contact the hospital admin.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['patient_id']   = $user['id'];
                    $_SESSION['patient_name'] = $user['name'];
                    redirect('patient/dashboard.php');
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } elseif ($role === 'doctor') {
            $stmt = $pdo->prepare('SELECT * FROM doctors WHERE email = ?');
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = 'Your account has been disabled. Please contact the hospital admin.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['doctor_id']   = $user['id'];
                    $_SESSION['doctor_name'] = $user['name'];
                    redirect('doctor/dashboard.php');
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } elseif ($role === 'admin') {
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                redirect('admin/dashboard.php');
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
  <div class="card auth-card w-100">
    <div class="card-body p-4">
      <h4 class="mb-3">Login to Bhaskar HMS</h4>

      <ul class="nav nav-pills mb-3" role="tablist">
        <li class="nav-item"><a class="nav-link <?= $role === 'patient' ? 'active' : '' ?>" href="login.php?role=patient">Patient</a></li>
        <li class="nav-item"><a class="nav-link <?= $role === 'doctor' ? 'active' : '' ?>" href="login.php?role=doctor">Doctor</a></li>
        <li class="nav-item"><a class="nav-link <?= $role === 'admin' ? 'active' : '' ?>" href="login.php?role=admin">Admin</a></li>
      </ul>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= clean($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="role" value="<?= clean($role) ?>">
        <div class="mb-3">
          <label class="form-label"><?= $role === 'admin' ? 'Username' : 'Email address' ?></label>
          <input type="text" name="identifier" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login as <?= ucfirst(clean($role)) ?></button>
      </form>

      <?php if ($role === 'patient'): ?>
        <p class="text-center mt-3 mb-0">New here? <a href="register.php">Create a patient account</a></p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
