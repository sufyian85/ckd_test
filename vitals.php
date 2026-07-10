<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $type = post('form_type');

    if ($type === 'bp') {
        $systolic = (int) post('systolic');
        $diastolic = (int) post('diastolic');
        $pulse = post('pulse', '') !== '' ? (int) post('pulse') : null;
        $recordedAt = post('recorded_at') ?: date('Y-m-d H:i:s');
        $notes = post('notes', '') ?: null;

        if ($systolic < 40 || $systolic > 300 || $diastolic < 20 || $diastolic > 200) {
            flash_set('error', 'Please enter a realistic blood pressure reading.');
        } else {
            $stmt = $db->prepare('INSERT INTO bp_logs (user_id, systolic, diastolic, pulse, recorded_at, notes) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$uid, $systolic, $diastolic, $pulse, $recordedAt, $notes]);
            flash_set('success', 'Blood pressure logged.');
        }
    } elseif ($type === 'weight') {
        $weight = (float) post('weight_kg');
        $recordedAt = post('recorded_at') ?: date('Y-m-d H:i:s');
        $notes = post('notes', '') ?: null;
        if ($weight <= 0 || $weight > 400) {
            flash_set('error', 'Please enter a realistic weight.');
        } else {
            $stmt = $db->prepare('INSERT INTO weight_logs (user_id, weight_kg, recorded_at, notes) VALUES (?,?,?,?)');
            $stmt->execute([$uid, $weight, $recordedAt, $notes]);
            flash_set('success', 'Weight logged.');
        }
    } elseif ($type === 'fluid') {
        $volume = (int) post('volume_ml');
        $source = post('source', '') ?: null;
        $recordedAt = post('recorded_at') ?: date('Y-m-d H:i:s');
        if ($volume <= 0 || $volume > 5000) {
            flash_set('error', 'Please enter a realistic fluid volume in mL.');
        } else {
            $stmt = $db->prepare('INSERT INTO fluid_logs (user_id, volume_ml, source, recorded_at) VALUES (?,?,?,?)');
            $stmt->execute([$uid, $volume, $source, $recordedAt]);
            flash_set('success', 'Fluid intake logged.');
        }
    } elseif ($type === 'urine') {
        $volume = (int) post('volume_ml');
        $recordedAt = post('recorded_at') ?: date('Y-m-d H:i:s');
        $notes = post('notes', '') ?: null;
        if ($volume < 0 || $volume > 5000) {
            flash_set('error', 'Please enter a realistic volume in mL.');
        } else {
            $stmt = $db->prepare('INSERT INTO urine_logs (user_id, volume_ml, recorded_at, notes) VALUES (?,?,?,?)');
            $stmt->execute([$uid, $volume, $recordedAt, $notes]);
            flash_set('success', 'Urine output logged.');
        }
    }

    redirect(u('/vitals.php'));
}

$stmt = $db->prepare('SELECT * FROM bp_logs WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 15');
$stmt->execute([$uid]);
$bpLogs = $stmt->fetchAll();

$stmt = $db->prepare('SELECT * FROM weight_logs WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 15');
$stmt->execute([$uid]);
$weightLogs = $stmt->fetchAll();

$stmt = $db->prepare('SELECT * FROM fluid_logs WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 15');
$stmt->execute([$uid]);
$fluidLogs = $stmt->fetchAll();

$user = current_user();
$today = date('Y-m-d');
$stmt = $db->prepare('SELECT COALESCE(SUM(volume_ml),0) AS total FROM fluid_logs WHERE user_id = ? AND DATE(recorded_at) = ?');
$stmt->execute([$uid, $today]);
$fluidToday = (int) $stmt->fetch()['total'];
$fluidLimit = $user['fluid_limit_ml'] ? (int) $user['fluid_limit_ml'] : null;
$fluidPct = $fluidLimit ? min(100, round(($fluidToday / $fluidLimit) * 100)) : 0;

$pageTitle = 'Vitals';
$active = 'vitals';
$extraScripts = [u('/assets/js/charts.js')];
include __DIR__ . '/includes/header.php';
?>
<h1>Vitals</h1>
<p class="muted">Track blood pressure, weight, and fluid intake. Same time of day gives the most useful trends.</p>

<div class="grid grid--2">
  <div class="card" id="log-bp">
    <div class="card__header"><h2>Log blood pressure</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="bp">
      <div class="form-row">
        <div class="field"><label for="systolic">Systolic</label><input type="number" id="systolic" name="systolic" required min="40" max="300"></div>
        <div class="field"><label for="diastolic">Diastolic</label><input type="number" id="diastolic" name="diastolic" required min="20" max="200"></div>
        <div class="field"><label for="pulse">Pulse (optional)</label><input type="number" id="pulse" name="pulse" min="20" max="250"></div>
      </div>
      <div class="field">
        <label for="bp_recorded_at">When</label>
        <input type="datetime-local" id="bp_recorded_at" name="recorded_at" value="<?= h(date('Y-m-d\TH:i')) ?>">
      </div>
      <div class="field"><label for="bp_notes">Notes (optional)</label><input type="text" id="bp_notes" name="notes" maxlength="255"></div>
      <button type="submit" class="btn">Save reading</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Blood pressure trend</h2></div>
    <div class="chart-wrap"><canvas id="bp-chart" class="chart" height="240"></canvas></div>
    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead><tr><th>When</th><th>Reading</th><th>Pulse</th></tr></thead>
        <tbody>
        <?php foreach ($bpLogs as $log): ?>
          <tr>
            <td><?= h(date('M j, g:ia', strtotime($log['recorded_at']))) ?></td>
            <td><?= (int)$log['systolic'] ?>/<?= (int)$log['diastolic'] ?></td>
            <td><?= $log['pulse'] ? (int)$log['pulse'] : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$bpLogs): ?><tr><td colspan="3" class="empty-state">No readings yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid grid--2">
  <div class="card" id="log-weight">
    <div class="card__header"><h2>Log weight</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="weight">
      <div class="form-row">
        <div class="field"><label for="weight_kg">Weight (kg)</label><input type="number" step="0.1" id="weight_kg" name="weight_kg" required min="1" max="400"></div>
        <div class="field"><label for="weight_recorded_at">When</label><input type="datetime-local" id="weight_recorded_at" name="recorded_at" value="<?= h(date('Y-m-d\TH:i')) ?>"></div>
      </div>
      <div class="field"><label for="weight_notes">Notes (optional)</label><input type="text" id="weight_notes" name="notes" maxlength="255"></div>
      <button type="submit" class="btn">Save weight</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Weight trend</h2></div>
    <div class="chart-wrap"><canvas id="weight-chart" class="chart" height="240"></canvas></div>
  </div>
</div>

<div class="grid grid--2">
  <div class="card" id="log-fluid">
    <div class="card__header"><h2>Log fluid intake</h2></div>
    <?php if ($fluidLimit): ?>
      <div class="progress-row"><span>Today: <?= $fluidToday ?> / <?= $fluidLimit ?> mL</span><span><?= $fluidPct ?>%</span></div>
      <div class="progress"><div class="progress__bar <?= $fluidPct >= 100 ? 'is-danger' : ($fluidPct >= 80 ? 'is-warning' : '') ?>" style="width:<?= $fluidPct ?>%"></div></div>
      <div style="height:14px;"></div>
    <?php else: ?>
      <p class="field__hint">Set a daily fluid allowance in <a href="<?= u('/profile.php') ?>">Profile</a> to track progress against it.</p>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="fluid">
      <div class="form-row">
        <div class="field"><label for="volume_ml">Volume (mL)</label><input type="number" id="volume_ml" name="volume_ml" required min="1" max="5000"></div>
        <div class="field"><label for="source">Type</label>
          <select id="source" name="source">
            <option value="Water">Water</option>
            <option value="Tea/Coffee">Tea / coffee</option>
            <option value="Juice">Juice</option>
            <option value="Soup">Soup</option>
            <option value="Milk">Milk</option>
            <option value="Other">Other</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn">Add fluid</button>
    </form>
  </div>

  <div class="card" id="log-urine">
    <div class="card__header"><h2>Log urine output <span class="muted" style="font-weight:400;">(optional)</span></h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="urine">
      <div class="form-row">
        <div class="field"><label for="urine_volume_ml">Volume (mL)</label><input type="number" id="urine_volume_ml" name="volume_ml" required min="0" max="5000"></div>
      </div>
      <div class="field"><label for="urine_notes">Notes (optional)</label><input type="text" id="urine_notes" name="notes" maxlength="255" placeholder="e.g. colour, foaminess"></div>
      <button type="submit" class="btn btn--ghost">Add urine output</button>
    </form>
  </div>
</div>

<script>
loadChart('bp-chart', '<?= u('/api/vitals_data.php?type=bp') ?>');
loadChart('weight-chart', '<?= u('/api/vitals_data.php?type=weight') ?>');
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
