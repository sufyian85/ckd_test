<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(u('/dashboard.php'));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = post('full_name');
    $email    = strtolower(post('email', ''));
    $password = post('password', '');
    $confirm  = post('password_confirm', '');

    if ($fullName === '' || strlen($fullName) > 120) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = ckd_db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        $stmt = ckd_db()->prepare(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) ckd_db()->lastInsertId();

        flash_set('success', 'Welcome! Your CKD Patient Diary account is ready. Set your targets in Profile whenever your care team gives you numbers to track.');
        redirect(u('/dashboard.php'));
    }
}

$pageTitle = 'Create your account';
include __DIR__ . '/includes/header.php';
?>
<div class="card card--auth">
  <h1>Create your account</h1>
  <p class="muted">A private space to track your own kidney health day to day.</p>

  <?php foreach ($errors as $error): ?>
    <p class="flash flash--error" style="margin:0 0 12px;"><?= h($error) ?></p>
  <?php endforeach; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="full_name">Full name</label>
      <input type="text" id="full_name" name="full_name" value="<?= h(post('full_name', '')) ?>" required maxlength="120">
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= h(post('email', '')) ?>" required maxlength="190">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required minlength="8">
      <p class="field__hint">At least 8 characters.</p>
    </div>
    <div class="field">
      <label for="password_confirm">Confirm password</label>
      <input type="password" id="password_confirm" name="password_confirm" required minlength="8">
    </div>
    <button type="submit" class="btn btn--block">Create account</button>
  </form>
  <p class="text-center muted" style="margin-top:16px;">Already have an account? <a href="<?= u('/login.php') ?>">Log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
