<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['patient_id'])) {
    redirect('patient/dashboard.php');
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'gender' => '', 'dob' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']    = trim($_POST['name'] ?? '');
    $old['email']   = trim($_POST['email'] ?? '');
    $old['phone']   = trim($_POST['phone'] ?? '');
    $old['gender']  = trim($_POST['gender'] ?? '');
    $old['dob']     = trim($_POST['dob'] ?? '');
    $old['address'] = trim($_POST['address'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Full name is required.';
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // ---- Duplicate email check (case-insensitive) ----
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM patients WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT); // never store or display plain text
        $stmt = $pdo->prepare('INSERT INTO patients (name, email, password, phone, gender, dob, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $old['name'],
            $old['email'],
            $hashed,
            $old['phone'] ?: null,
            $old['gender'] ?: null,
            $old['dob'] ?: null,
            $old['address'] ?: null,
        ]);
        set_flash('success', 'Registration successful! You can now log in.');
        redirect('login.php');
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
  <div class="card auth-card w-100">
    <div class="card-body p-4">
      <h4 class="mb-1">Create your patient account</h4>
      <p class="text-muted mb-4">Book appointments and manage your visits online.</p>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= clean($old['name']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email address</label>
          <input type="email" name="email" class="form-control" value="<?= clean($old['email']) ?>" required>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= clean($old['phone']) ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= clean($old['dob']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">Select</option>
            <option <?= $old['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
            <option <?= $old['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            <option <?= $old['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" value="<?= clean($old['address']) ?>">
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100">Register</button>
      </form>
      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Login here</a></p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
