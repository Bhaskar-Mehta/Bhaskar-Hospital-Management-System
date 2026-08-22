<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = [];
$old = ['name' => '', 'email' => '', 'specialization' => '', 'qualification' => '', 'phone' => '', 'consultation_fee' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $v) $old[$key] = trim($_POST[$key] ?? '');
    $password = $_POST['password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Name is required.';
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM doctors WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'A doctor with this email already exists.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $fee = $old['consultation_fee'] !== '' ? (float) $old['consultation_fee'] : 500.00;
        $stmt = $pdo->prepare('INSERT INTO doctors (name, email, password, specialization, qualification, phone, consultation_fee) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$old['name'], $old['email'], $hashed, $old['specialization'] ?: null, $old['qualification'] ?: null, $old['phone'] ?: null, $fee]);
        set_flash('success', 'Doctor added successfully.');
        redirect('doctors.php');
    }
}

$pageTitle = 'Add Doctor';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Add New Doctor</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" value="<?= clean($old['name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= clean($old['email']) ?>" required></div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Specialization</label><input type="text" name="specialization" class="form-control" value="<?= clean($old['specialization']) ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Qualification</label><input type="text" name="qualification" class="form-control" value="<?= clean($old['qualification']) ?>"></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= clean($old['phone']) ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Consultation Fee (NPR)</label><input type="number" step="0.01" name="consultation_fee" class="form-control" value="<?= clean($old['consultation_fee']) ?>"></div>
          </div>
          <div class="mb-3"><label class="form-label">Temporary Password</label><input type="password" name="password" class="form-control" required minlength="6">
            <small class="text-muted">The doctor should change this after their first login.</small>
          </div>
          <button type="submit" class="btn btn-primary w-100">Add Doctor</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
