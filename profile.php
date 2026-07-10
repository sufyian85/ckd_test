<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    if ($action === 'update_profile') {
        $fullName = post('full_name');
        $dob = post('date_of_birth', '') ?: null;
        $stage = post('ckd_stage', '') ?: null;
        $fluidLimit = post('fluid_limit_ml', '') !== '' ? (int) post('fluid_limit_ml') : null;
        $sodiumLimit = post('sodium_limit_mg', '') !== '' ? (int) post('sodium_limit_mg') : null;
        $potassiumLimit = post('potassium_limit_mg', '') !== '' ? (int) post('potassium_limit_mg') : null;
        $phosphorusLimit = post('phosphorus_limit_mg', '') !== '' ? (int) post('phosphorus_limit_mg') : null;
        $proteinLimit = post('protein_limit_g', '') !== '' ? (int) post('protein_limit_g') : null;

        if ($fullName === '' || $fullName === null) {
            $errors[] = 'Please enter your full name.';
        } else {
            $stmt = $db->prepare('UPDATE users SET full_name=?, date_of_birth=?, ckd_stage=?, fluid_limit_ml=?, sodium_limit_mg=?, potassium_limit_mg=?, phosphorus_limit_mg=?, protein_limit_g=? WHERE id=?');
            $stmt->execute([$fullName, $dob, $stage, $fluidLimit, $sodiumLimit, $potassiumLimit, $phosphorusLimit, $proteinLimit, $uid]);
            flash_set('success', 'Profile updated.');
            redirect(u('/profile.php'));
        }
    } elseif ($action === 'change_password') {
        $current = post('current_password', '');
        $new = post('new_password', '');
        $confirm = post('new_password_confirm', '');

        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$uid]);
        $hash = $stmt->fetch()['password_hash'];

        if (!password_verify($current, $hash)) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $stmt = $db->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash_set('success', 'Password changed.');
            redirect(u('/profile.php'));
        }
    }
}

$user = current_user();
$pageTitle = 'Profile';
$active = '';
include __DIR__ . '/includes/header.php';
?>
<h1>Profile &amp; targets</h1>
<p class="muted">Set the numbers your care team gave you so the diary can show progress against them.</p>

<?php foreach ($errors as $error): ?><p class="flash flash--error"><?= h($error) ?></p><?php endforeach; ?>

<div class="grid grid--2">
  <div class="card">
    <div class="card__header"><h2>Your details</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" value="<?= h($user['full_name']) ?>" required maxlength="120"></div>
      <div class="form-row">
        <div class="field"><label for="date_of_birth">Date of birth</label><input type="date" id="date_of_birth" name="date_of_birth" value="<?= h($user['date_of_birth'] ?? '') ?>"></div>
        <div class="field">
          <label for="ckd_stage">CKD stage (optional)</label>
          <select id="ckd_stage" name="ckd_stage">
            <option value="">Not set</option>
            <?php foreach (['1','2','3a','3b','4','5'] as $s): ?>
              <option value="<?= $s ?>" <?= $user['ckd_stage'] === $s ? 'selected' : '' ?>>Stage <?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <fieldset>
        <legend>Daily targets (from your care team)</legend>
        <div class="form-row">
          <div class="field"><label for="fluid_limit_ml">Fluid (mL)</label><input type="number" id="fluid_limit_ml" name="fluid_limit_ml" min="0" value="<?= h($user['fluid_limit_ml'] ?? '') ?>"></div>
          <div class="field"><label for="sodium_limit_mg">Sodium (mg)</label><input type="number" id="sodium_limit_mg" name="sodium_limit_mg" min="0" value="<?= h($user['sodium_limit_mg'] ?? '') ?>"></div>
          <div class="field"><label for="potassium_limit_mg">Potassium (mg)</label><input type="number" id="potassium_limit_mg" name="potassium_limit_mg" min="0" value="<?= h($user['potassium_limit_mg'] ?? '') ?>"></div>
          <div class="field"><label for="phosphorus_limit_mg">Phosphorus (mg)</label><input type="number" id="phosphorus_limit_mg" name="phosphorus_limit_mg" min="0" value="<?= h($user['phosphorus_limit_mg'] ?? '') ?>"></div>
          <div class="field"><label for="protein_limit_g">Protein (g)</label><input type="number" id="protein_limit_g" name="protein_limit_g" min="0" value="<?= h($user['protein_limit_g'] ?? '') ?>"></div>
        </div>
      </fieldset>
      <button type="submit" class="btn">Save changes</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Change password</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="field"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" required></div>
      <div class="field"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" required minlength="8"></div>
      <div class="field"><label for="new_password_confirm">Confirm new password</label><input type="password" id="new_password_confirm" name="new_password_confirm" required minlength="8"></div>
      <button type="submit" class="btn btn--ghost">Change password</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
