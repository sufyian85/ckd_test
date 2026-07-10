<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user = current_user();
$db = ckd_db();
$uid = current_user_id();
$today = date('Y-m-d');

// Latest BP
$stmt = $db->prepare('SELECT * FROM bp_logs WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 1');
$stmt->execute([$uid]);
$latestBp = $stmt->fetch();

// Latest weight
$stmt = $db->prepare('SELECT * FROM weight_logs WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 1');
$stmt->execute([$uid]);
$latestWeight = $stmt->fetch();

// Today's fluid total
$stmt = $db->prepare('SELECT COALESCE(SUM(volume_ml),0) AS total FROM fluid_logs WHERE user_id = ? AND DATE(recorded_at) = ?');
$stmt->execute([$uid, $today]);
$fluidToday = (int) $stmt->fetch()['total'];
$fluidLimit = $user['fluid_limit_ml'] ? (int) $user['fluid_limit_ml'] : null;

// Today's medication adherence
$stmt = $db->prepare('SELECT COUNT(*) AS c FROM medications WHERE user_id = ? AND active = 1');
$stmt->execute([$uid]);
$activeMedCount = (int) $stmt->fetch()['c'];
$stmt = $db->prepare("SELECT COUNT(DISTINCT medication_id) AS c FROM medication_logs WHERE user_id = ? AND status = 'taken' AND DATE(taken_at) = ?");
$stmt->execute([$uid, $today]);
$medsTakenToday = (int) $stmt->fetch()['c'];

// Recent symptoms (last 7 days, moderate/severe)
$stmt = $db->prepare("SELECT * FROM symptom_logs WHERE user_id = ? AND logged_at >= (NOW() - INTERVAL 7 DAY) AND severity IN ('moderate','severe') ORDER BY logged_at DESC LIMIT 5");
$stmt->execute([$uid]);
$recentSymptoms = $stmt->fetchAll();

// Latest eGFR
$stmt = $db->prepare("SELECT * FROM lab_results WHERE user_id = ? AND lab_type = 'egfr' ORDER BY recorded_at DESC LIMIT 1");
$stmt->execute([$uid]);
$latestEgfr = $stmt->fetch();

$symptomLabels = symptom_labels();

$pageTitle = 'Dashboard';
$active = 'dashboard';
include __DIR__ . '/includes/header.php';
?>
<h1>Hello, <?= h(explode(' ', $user['full_name'])[0]) ?> 👋</h1>
<p class="muted">Here's a snapshot of your kidney health tracking. Everything you log stays private to your account.</p>

<div class="grid grid--4" style="margin-top:20px;">
  <div class="stat">
    <div class="stat__label">Blood pressure</div>
    <?php if ($latestBp): ?>
      <div class="stat__value"><?= (int)$latestBp['systolic'] ?>/<?= (int)$latestBp['diastolic'] ?></div>
      <div class="stat__meta">mmHg · <?= h(date('M j, g:ia', strtotime($latestBp['recorded_at']))) ?></div>
    <?php else: ?>
      <div class="stat__value">—</div>
      <div class="stat__meta">No readings yet</div>
    <?php endif; ?>
  </div>

  <div class="stat">
    <div class="stat__label">Weight</div>
    <?php if ($latestWeight): ?>
      <div class="stat__value"><?= h(number_format((float)$latestWeight['weight_kg'], 1)) ?> kg</div>
      <div class="stat__meta"><?= h(date('M j', strtotime($latestWeight['recorded_at']))) ?></div>
    <?php else: ?>
      <div class="stat__value">—</div>
      <div class="stat__meta">No readings yet</div>
    <?php endif; ?>
  </div>

  <div class="stat <?= $fluidLimit && $fluidToday > $fluidLimit ? 'stat--danger' : '' ?>">
    <div class="stat__label">Fluid today</div>
    <div class="stat__value"><?= (int)$fluidToday ?> mL</div>
    <div class="stat__meta"><?= $fluidLimit ? 'of ' . (int)$fluidLimit . ' mL allowance' : 'Set an allowance in Profile' ?></div>
  </div>

  <div class="stat <?= ($activeMedCount > 0 && $medsTakenToday < $activeMedCount) ? 'stat--warning' : '' ?>">
    <div class="stat__label">Meds taken today</div>
    <div class="stat__value"><?= $medsTakenToday ?>/<?= $activeMedCount ?></div>
    <div class="stat__meta"><a href="<?= u('/medications.php') ?>">Log medications →</a></div>
  </div>
</div>

<div class="grid grid--2" style="margin-top:4px;">
  <div class="card">
    <div class="card__header">
      <h2>Quick log</h2>
    </div>
    <div class="btn-row">
      <a href="<?= u('/vitals.php') ?>#log-bp" class="btn btn--ghost">+ Blood pressure</a>
      <a href="<?= u('/vitals.php') ?>#log-weight" class="btn btn--ghost">+ Weight</a>
      <a href="<?= u('/vitals.php') ?>#log-fluid" class="btn btn--ghost">+ Fluid</a>
      <a href="<?= u('/diet.php') ?>#log-food" class="btn btn--ghost">+ Meal</a>
      <a href="<?= u('/symptoms.php') ?>#log-symptom" class="btn btn--ghost">+ Symptom</a>
      <a href="<?= u('/labs.php') ?>#log-lab" class="btn btn--ghost">+ Lab result</a>
    </div>
  </div>

  <div class="card">
    <div class="card__header"><h2>Kidney function (eGFR)</h2></div>
    <?php if ($latestEgfr): ?>
      <div class="stat__value" style="margin:0;"><?= h(number_format((float)$latestEgfr['value'],0)) ?> <span style="font-size:1rem;font-weight:600;color:var(--color-text-muted);">mL/min/1.73m²</span></div>
      <p class="muted" style="margin-top:6px;">Last recorded <?= h(date('M j, Y', strtotime($latestEgfr['recorded_at']))) ?>. CKD stage on file: <strong><?= h($user['ckd_stage'] ?: 'not set') ?></strong>.</p>
      <a href="<?= u('/labs.php') ?>">View lab trends →</a>
    <?php else: ?>
      <p class="muted">No eGFR result logged yet.</p>
      <a href="<?= u('/labs.php') ?>#log-lab" class="btn btn--small">Log a lab result</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card__header"><h2>Recent notable symptoms (7 days)</h2></div>
  <?php if ($recentSymptoms): ?>
    <ul class="link-list">
      <?php foreach ($recentSymptoms as $s): ?>
        <li>
          <span class="badge badge--<?= h($s['severity']) ?>"><?= h(ucfirst($s['severity'])) ?></span>
          <?= h($symptomLabels[$s['symptom_type']] ?? ucfirst($s['symptom_type'])) ?>
          — <span class="muted"><?= h(date('M j, g:ia', strtotime($s['logged_at']))) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="empty-state">No moderate or severe symptoms logged this week.</p>
  <?php endif; ?>
  <a href="<?= u('/symptoms.php') ?>">Go to symptom diary →</a>
</div>

<div class="disclaimer">
  This diary helps you track your own numbers over time. It is not a diagnostic tool — always follow your care team's guidance and contact them about any concerning symptoms or readings.
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
