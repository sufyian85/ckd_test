<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(u('/dashboard.php'));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = strtolower(post('email', ''));
    $password = post('password', '');

    if (!attempt_login($email, $password)) {
        $errors[] = 'Incorrect email or password.';
    } else {
        redirect(u('/dashboard.php'));
    }
}

$pageTitle = 'Log in';
include __DIR__ . '/includes/header.php';
?>
<div class="card card--auth">
  <h1>Welcome back</h1>
  <p class="muted">Log in to your CKD Patient Diary.</p>

  <?php foreach ($errors as $error): ?>
    <p class="flash flash--error" style="margin:0 0 12px;"><?= h($error) ?></p>
  <?php endforeach; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= h(post('email', '')) ?>" required>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
    </div>
    <button type="submit" class="btn btn--block">Log in</button>
  </form>
  <p class="text-center muted" style="margin-top:16px;">New here? <a href="<?= u('/register.php') ?>">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
