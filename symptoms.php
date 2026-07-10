<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();
$labels = symptom_labels();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $symptomType = post('symptom_type');
    $severity = post('severity');
    $notes = post('notes', '') ?: null;
    $loggedAt = post('logged_at') ?: date('Y-m-d H:i:s');

    $validSeverities = ['mild', 'moderate', 'severe'];
    if (!array_key_exists($symptomType, $labels) || !in_array($severity, $validSeverities, true)) {
        flash_set('error', 'Please choose a symptom and severity.');
    } else {
        $stmt = $db->prepare('INSERT INTO symptom_logs (user_id, symptom_type, severity, notes, logged_at) VALUES (?,?,?,?,?)');
        $stmt->execute([$uid, $symptomType, $severity, $notes, $loggedAt]);
        flash_set('success', 'Symptom logged.');

        if ($severity === 'severe') {
            flash_set('info', 'You logged a severe symptom. If this is new, worsening, or concerning, please contact your care team or seek medical attention.');
        }
    }
    redirect(u('/symptoms.php'));
}

$stmt = $db->prepare('SELECT * FROM symptom_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 30');
$stmt->execute([$uid]);
$logs = $stmt->fetchAll();

$pageTitle = 'Symptoms';
$active = 'symptoms';
include __DIR__ . '/includes/header.php';
?>
<h1>Symptom diary</h1>
<p class="muted">A quick way to note how you're feeling, so you and your care team can spot patterns.</p>

<div class="grid grid--2">
  <div class="card" id="log-symptom">
    <div class="card__header"><h2>Log a symptom</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field">
        <label for="symptom_type">Symptom</label>
        <select id="symptom_type" name="symptom_type" required>
          <?php foreach ($labels as $key => $label): ?>
            <option value="<?= h($key) ?>"><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="severity">Severity</label>
        <select id="severity" name="severity" required>
          <option value="mild">Mild</option>
          <option value="moderate">Moderate</option>
          <option value="severe">Severe</option>
        </select>
      </div>
      <div class="field"><label for="symptom_logged_at">When</label><input type="datetime-local" id="symptom_logged_at" name="logged_at" value="<?= h(date('Y-m-d\TH:i')) ?>"></div>
      <div class="field"><label for="symptom_notes">Notes (optional)</label><textarea id="symptom_notes" name="notes" maxlength="255"></textarea></div>
      <button type="submit" class="btn">Log symptom</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Timeline</h2></div>
    <?php if ($logs): ?>
      <ul class="link-list">
        <?php foreach ($logs as $log): ?>
          <li>
            <span class="badge badge--<?= h($log['severity']) ?>"><?= h(ucfirst($log['severity'])) ?></span>
            <?= h($labels[$log['symptom_type']] ?? ucfirst($log['symptom_type'])) ?>
            <div class="muted" style="font-size:0.85rem;"><?= h(date('M j, g:ia', strtotime($log['logged_at']))) ?><?= $log['notes'] ? ' — ' . h($log['notes']) : '' ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-state">No symptoms logged yet.</p>
    <?php endif; ?>
  </div>
</div>

<div class="disclaimer">
  This diary is not a substitute for medical care. If you experience severe swelling, chest pain, severe shortness of breath, confusion, or very little/no urine output, seek urgent medical attention.
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
