<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $mealType = post('meal_type');
    $foodName = post('food_name');
    $sodium = post('sodium_mg', '') !== '' ? (int) post('sodium_mg') : null;
    $potassium = post('potassium_mg', '') !== '' ? (int) post('potassium_mg') : null;
    $phosphorus = post('phosphorus_mg', '') !== '' ? (int) post('phosphorus_mg') : null;
    $protein = post('protein_g', '') !== '' ? (int) post('protein_g') : null;
    $fluid = post('fluid_ml', '') !== '' ? (int) post('fluid_ml') : null;
    $loggedAt = post('logged_at') ?: date('Y-m-d H:i:s');
    $notes = post('notes', '') ?: null;

    $validMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
    if (!in_array($mealType, $validMeals, true) || $foodName === '' || $foodName === null) {
        flash_set('error', 'Please choose a meal type and enter a food name.');
    } else {
        $stmt = $db->prepare('INSERT INTO diet_entries (user_id, meal_type, food_name, sodium_mg, potassium_mg, phosphorus_mg, protein_g, fluid_ml, logged_at, notes) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$uid, $mealType, $foodName, $sodium, $potassium, $phosphorus, $protein, $fluid, $loggedAt, $notes]);

        if ($fluid) {
            $stmt = $db->prepare('INSERT INTO fluid_logs (user_id, volume_ml, source, recorded_at) VALUES (?,?,?,?)');
            $stmt->execute([$uid, $fluid, 'Food/meal: ' . $foodName, $loggedAt]);
        }

        flash_set('success', 'Meal logged.');
    }
    redirect(u('/diet.php'));
}

$today = date('Y-m-d');
$stmt = $db->prepare('SELECT * FROM diet_entries WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC');
$stmt->execute([$uid, $today]);
$todayEntries = $stmt->fetchAll();

$totals = ['sodium_mg' => 0, 'potassium_mg' => 0, 'phosphorus_mg' => 0, 'protein_g' => 0];
foreach ($todayEntries as $e) {
    foreach ($totals as $k => $v) {
        $totals[$k] += (int) ($e[$k] ?? 0);
    }
}

$targets = [
    'sodium_mg' => $user['sodium_limit_mg'],
    'potassium_mg' => $user['potassium_limit_mg'],
    'phosphorus_mg' => $user['phosphorus_limit_mg'],
    'protein_g' => $user['protein_limit_g'],
];
$nutrientLabels = ['sodium_mg' => 'Sodium', 'potassium_mg' => 'Potassium', 'phosphorus_mg' => 'Phosphorus', 'protein_g' => 'Protein'];
$nutrientUnits = ['sodium_mg' => 'mg', 'potassium_mg' => 'mg', 'phosphorus_mg' => 'mg', 'protein_g' => 'g'];

$stmt = $db->prepare('SELECT * FROM diet_entries WHERE user_id = ? ORDER BY logged_at DESC LIMIT 25');
$stmt->execute([$uid]);
$recentEntries = $stmt->fetchAll();

$pageTitle = 'Diet';
$active = 'diet';
include __DIR__ . '/includes/header.php';
?>
<h1>Diet diary</h1>
<p class="muted">Log meals and see how today compares with the daily targets your care team gave you.</p>

<div class="card">
  <div class="card__header"><h2>Today's totals</h2></div>
  <div class="grid grid--4">
    <?php foreach ($totals as $key => $value): $limit = $targets[$key]; $pct = $limit ? min(100, round(($value / $limit) * 100)) : 0; ?>
      <div>
        <div class="progress-row"><span><?= h($nutrientLabels[$key]) ?></span><span><?= $value ?><?= $limit ? ' / ' . $limit : '' ?> <?= h($nutrientUnits[$key]) ?></span></div>
        <?php if ($limit): ?>
          <div class="progress"><div class="progress__bar <?= $pct >= 100 ? 'is-danger' : ($pct >= 80 ? 'is-warning' : '') ?>" style="width:<?= $pct ?>%"></div></div>
        <?php else: ?>
          <p class="field__hint">No target set</p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (!array_filter($targets)): ?>
    <p class="field__hint" style="margin-top:12px;">Set your daily sodium, potassium, phosphorus, and protein targets in <a href="<?= u('/profile.php') ?>">Profile</a> to track progress.</p>
  <?php endif; ?>
</div>

<div class="grid grid--2">
  <div class="card" id="log-food">
    <div class="card__header"><h2>Log a meal</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="field">
          <label for="meal_type">Meal</label>
          <select id="meal_type" name="meal_type" required>
            <option value="breakfast">Breakfast</option>
            <option value="lunch">Lunch</option>
            <option value="dinner">Dinner</option>
            <option value="snack">Snack</option>
          </select>
        </div>
        <div class="field"><label for="food_name">Food / dish</label><input type="text" id="food_name" name="food_name" required maxlength="150"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="sodium_mg">Sodium (mg)</label><input type="number" id="sodium_mg" name="sodium_mg" min="0"></div>
        <div class="field"><label for="potassium_mg">Potassium (mg)</label><input type="number" id="potassium_mg" name="potassium_mg" min="0"></div>
        <div class="field"><label for="phosphorus_mg">Phosphorus (mg)</label><input type="number" id="phosphorus_mg" name="phosphorus_mg" min="0"></div>
        <div class="field"><label for="protein_g">Protein (g)</label><input type="number" id="protein_g" name="protein_g" min="0"></div>
        <div class="field"><label for="fluid_ml">Fluid (mL, if liquid)</label><input type="number" id="fluid_ml" name="fluid_ml" min="0"></div>
      </div>
      <div class="field"><label for="diet_logged_at">When</label><input type="datetime-local" id="diet_logged_at" name="logged_at" value="<?= h(date('Y-m-d\TH:i')) ?>"></div>
      <div class="field"><label for="diet_notes">Notes (optional)</label><input type="text" id="diet_notes" name="notes" maxlength="255"></div>
      <button type="submit" class="btn">Log meal</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Today's meals</h2></div>
    <?php if ($todayEntries): ?>
      <ul class="link-list">
        <?php foreach ($todayEntries as $e): ?>
          <li>
            <strong><?= h(ucfirst($e['meal_type'])) ?>:</strong> <?= h($e['food_name']) ?>
            <div class="muted" style="font-size:0.85rem;">
              <?= h(date('g:ia', strtotime($e['logged_at']))) ?>
              <?php if ($e['sodium_mg']) echo ' · Na ' . (int)$e['sodium_mg'] . 'mg'; ?>
              <?php if ($e['potassium_mg']) echo ' · K ' . (int)$e['potassium_mg'] . 'mg'; ?>
              <?php if ($e['phosphorus_mg']) echo ' · P ' . (int)$e['phosphorus_mg'] . 'mg'; ?>
              <?php if ($e['protein_g']) echo ' · Protein ' . (int)$e['protein_g'] . 'g'; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-state">No meals logged today yet.</p>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card__header"><h2>Recent history</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Meal</th><th>Food</th><th>Na (mg)</th><th>K (mg)</th><th>P (mg)</th><th>Protein (g)</th></tr></thead>
      <tbody>
      <?php foreach ($recentEntries as $e): ?>
        <tr>
          <td><?= h(date('M j, g:ia', strtotime($e['logged_at']))) ?></td>
          <td><?= h(ucfirst($e['meal_type'])) ?></td>
          <td><?= h($e['food_name']) ?></td>
          <td><?= $e['sodium_mg'] !== null ? (int)$e['sodium_mg'] : '—' ?></td>
          <td><?= $e['potassium_mg'] !== null ? (int)$e['potassium_mg'] : '—' ?></td>
          <td><?= $e['phosphorus_mg'] !== null ? (int)$e['phosphorus_mg'] : '—' ?></td>
          <td><?= $e['protein_g'] !== null ? (int)$e['protein_g'] : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentEntries): ?><tr><td colspan="7" class="empty-state">No meals logged yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
