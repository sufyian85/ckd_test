<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();
$labs = lab_labels();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $labType = post('lab_type');
    $value = post('value');
    $recordedAt = post('recorded_at') ?: date('Y-m-d');
    $notes = post('notes', '') ?: null;

    if (!array_key_exists($labType, $labs)) {
        flash_set('error', 'Please choose a valid lab type.');
    } elseif (!is_numeric($value)) {
        flash_set('error', 'Please enter a numeric value.');
    } else {
        $stmt = $db->prepare('INSERT INTO lab_results (user_id, lab_type, value, unit, recorded_at, notes) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$uid, $labType, (float) $value, $labs[$labType]['unit'], $recordedAt, $notes]);
        flash_set('success', $labs[$labType]['label'] . ' result logged.');
    }
    redirect(u('/labs.php'));
}

$stmt = $db->prepare('SELECT * FROM lab_results WHERE user_id = ? ORDER BY recorded_at DESC, id DESC LIMIT 40');
$stmt->execute([$uid]);
$labResults = $stmt->fetchAll();

$selectedLab = get('lab_type', 'egfr');
if (!array_key_exists($selectedLab, $labs)) {
    $selectedLab = 'egfr';
}

$pageTitle = 'Labs';
$active = 'labs';
$extraScripts = [u('/assets/js/charts.js')];
include __DIR__ . '/includes/header.php';
?>
<h1>Lab results</h1>
<p class="muted">Record the numbers your care team shares with you to see how they change over time.</p>

<div class="grid grid--2">
  <div class="card" id="log-lab">
    <div class="card__header"><h2>Log a lab result</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field">
        <label for="lab_type">Lab</label>
        <select id="lab_type" name="lab_type" required>
          <?php foreach ($labs as $key => $meta): ?>
            <option value="<?= h($key) ?>"><?= h($meta['label']) ?> (<?= h($meta['unit']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div class="field"><label for="value">Value</label><input type="number" step="0.01" id="value" name="value" required></div>
        <div class="field"><label for="lab_recorded_at">Date</label><input type="date" id="lab_recorded_at" name="recorded_at" value="<?= h(date('Y-m-d')) ?>"></div>
      </div>
      <div class="field"><label for="lab_notes">Notes (optional)</label><input type="text" id="lab_notes" name="notes" maxlength="255"></div>
      <button type="submit" class="btn">Save result</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header">
      <h2>Trend</h2>
    </div>
    <form method="get" class="field" style="margin-bottom:12px;">
      <label for="lab_type_select">Choose lab to view</label>
      <select id="lab_type_select" name="lab_type" onchange="this.form.submit()">
        <?php foreach ($labs as $key => $meta): ?>
          <option value="<?= h($key) ?>" <?= $selectedLab === $key ? 'selected' : '' ?>><?= h($meta['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <div class="chart-wrap"><canvas id="lab-chart" class="chart" height="240"></canvas></div>
    <p class="field__hint"><?= h($labs[$selectedLab]['ref']) ?></p>
  </div>
</div>

<div class="card">
  <div class="card__header"><h2>History</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Lab</th><th>Value</th><th>Notes</th></tr></thead>
      <tbody>
      <?php foreach ($labResults as $r): ?>
        <tr>
          <td><?= h(date('M j, Y', strtotime($r['recorded_at']))) ?></td>
          <td><?= h($labs[$r['lab_type']]['label'] ?? $r['lab_type']) ?></td>
          <td><?= h(number_format((float)$r['value'], 2)) ?> <?= h($r['unit']) ?></td>
          <td class="muted"><?= h($r['notes'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$labResults): ?><tr><td colspan="4" class="empty-state">No lab results logged yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
loadChart('lab-chart', '<?= u('/api/labs_data.php?lab_type=') . h($selectedLab) ?>');
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
