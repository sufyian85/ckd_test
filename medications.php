<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    if ($action === 'add_medication') {
        $name = post('name');
        $dose = post('dose', '') ?: null;
        $frequency = post('frequency', '') ?: null;
        $scheduleTime = post('schedule_time', '') ?: null;
        $nephrotoxic = post('nephrotoxic_flag') ? 1 : 0;

        if ($name === '' || $name === null) {
            flash_set('error', 'Please enter a medication name.');
        } else {
            $stmt = $db->prepare('INSERT INTO medications (user_id, name, dose, frequency, schedule_time, nephrotoxic_flag) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$uid, $name, $dose, $frequency, $scheduleTime, $nephrotoxic]);
            flash_set('success', 'Medication added.');
        }
    } elseif ($action === 'deactivate_medication') {
        $medId = (int) post('medication_id');
        $stmt = $db->prepare('UPDATE medications SET active = 0 WHERE id = ? AND user_id = ?');
        $stmt->execute([$medId, $uid]);
        flash_set('success', 'Medication removed from your active list.');
    } elseif ($action === 'log_dose') {
        $medId = (int) post('medication_id');
        $status = post('status');
        $takenAt = post('taken_at') ?: date('Y-m-d H:i:s');

        $stmt = $db->prepare('SELECT id FROM medications WHERE id = ? AND user_id = ?');
        $stmt->execute([$medId, $uid]);
        $validStatuses = ['taken', 'missed', 'skipped'];

        if (!$stmt->fetch() || !in_array($status, $validStatuses, true)) {
            flash_set('error', 'Could not log that dose.');
        } else {
            $stmt = $db->prepare('INSERT INTO medication_logs (medication_id, user_id, status, taken_at) VALUES (?,?,?,?)');
            $stmt->execute([$medId, $uid, $status, $takenAt]);
            flash_set('success', 'Dose logged.');
        }
    }

    redirect(u('/medications.php'));
}

$stmt = $db->prepare('SELECT * FROM medications WHERE user_id = ? AND active = 1 ORDER BY name');
$stmt->execute([$uid]);
$medications = $stmt->fetchAll();

$today = date('Y-m-d');
$stmt = $db->prepare("SELECT medication_id, status FROM medication_logs WHERE user_id = ? AND DATE(taken_at) = ?");
$stmt->execute([$uid, $today]);
$todayLogsByMed = [];
foreach ($stmt->fetchAll() as $row) {
    $todayLogsByMed[$row['medication_id']][] = $row['status'];
}

$stmt = $db->prepare('
    SELECT ml.*, m.name FROM medication_logs ml
    JOIN medications m ON m.id = ml.medication_id
    WHERE ml.user_id = ? ORDER BY ml.taken_at DESC LIMIT 20
');
$stmt->execute([$uid]);
$recentLogs = $stmt->fetchAll();

$pageTitle = 'Medications';
$active = 'medications';
include __DIR__ . '/includes/header.php';
?>
<h1>Medications</h1>
<p class="muted">Keep your medication list up to date and log whether you took each dose.</p>

<div class="card disclaimer">
  <strong>Before taking any new medication, including over-the-counter pain relief:</strong> people with CKD are usually advised to avoid NSAIDs (ibuprofen, naproxen, diclofenac) and to check with their care team before starting any new drug or supplement, since some common medicines can be hard on the kidneys. See <a href="<?= u('/education.php') ?>">Learn</a> for more.
</div>

<div class="grid grid--2">
  <div class="card">
    <div class="card__header"><h2>Add a medication</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_medication">
      <div class="field"><label for="name">Medication name</label><input type="text" id="name" name="name" required maxlength="120"></div>
      <div class="form-row">
        <div class="field"><label for="dose">Dose</label><input type="text" id="dose" name="dose" maxlength="60" placeholder="e.g. 10 mg"></div>
        <div class="field"><label for="frequency">Frequency</label><input type="text" id="frequency" name="frequency" maxlength="80" placeholder="e.g. Once daily"></div>
        <div class="field"><label for="schedule_time">Usual time(s)</label><input type="text" id="schedule_time" name="schedule_time" maxlength="60" placeholder="e.g. 08:00"></div>
      </div>
      <div class="pill-check">
        <input type="checkbox" id="nephrotoxic_flag" name="nephrotoxic_flag" value="1">
        <label for="nephrotoxic_flag" style="margin:0;">Flag as a drug to discuss carefully with my care team (e.g. NSAID or other kidney-sensitive medicine)</label>
      </div>
      <button type="submit" class="btn">Add medication</button>
    </form>
  </div>

  <div class="card">
    <div class="card__header"><h2>Today's medications</h2></div>
    <?php if ($medications): ?>
      <?php foreach ($medications as $med): $statuses = $todayLogsByMed[$med['id']] ?? []; ?>
        <div class="card" style="box-shadow:none;border:1px solid var(--color-border);margin-bottom:12px;">
          <div class="card__header" style="margin-bottom:6px;">
            <div>
              <strong><?= h($med['name']) ?></strong>
              <?php if ($med['nephrotoxic_flag']): ?><span class="badge badge--flag">Discuss with care team</span><?php endif; ?>
              <div class="muted" style="font-size:0.88rem;"><?= h($med['dose'] ?: '') ?> <?= h($med['frequency'] ? '· ' . $med['frequency'] : '') ?> <?= h($med['schedule_time'] ? '· ' . $med['schedule_time'] : '') ?></div>
            </div>
          </div>
          <div class="btn-row">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="log_dose"><input type="hidden" name="medication_id" value="<?= (int)$med['id'] ?>"><input type="hidden" name="status" value="taken"><input type="hidden" name="taken_at" value="<?= h(date('Y-m-d H:i:s')) ?>"><button class="btn btn--small">Taken</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="log_dose"><input type="hidden" name="medication_id" value="<?= (int)$med['id'] ?>"><input type="hidden" name="status" value="missed"><input type="hidden" name="taken_at" value="<?= h(date('Y-m-d H:i:s')) ?>"><button class="btn btn--small btn--ghost">Missed</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="log_dose"><input type="hidden" name="medication_id" value="<?= (int)$med['id'] ?>"><input type="hidden" name="status" value="skipped"><input type="hidden" name="taken_at" value="<?= h(date('Y-m-d H:i:s')) ?>"><button class="btn btn--small btn--ghost">Skipped</button></form>
            <form method="post" data-confirm="Remove this medication from your active list?"><?= csrf_field() ?><input type="hidden" name="action" value="deactivate_medication"><input type="hidden" name="medication_id" value="<?= (int)$med['id'] ?>"><button class="btn btn--small btn--danger">Remove</button></form>
          </div>
          <?php if ($statuses): ?>
            <div style="margin-top:8px;">Today: <?php foreach ($statuses as $s): ?><span class="badge badge--<?= h($s) ?>"><?= h(ucfirst($s)) ?></span> <?php endforeach; ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="empty-state">No active medications yet. Add one to start tracking adherence.</p>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card__header"><h2>Recent dose history</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>When</th><th>Medication</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($recentLogs as $log): ?>
        <tr>
          <td><?= h(date('M j, g:ia', strtotime($log['taken_at']))) ?></td>
          <td><?= h($log['name']) ?></td>
          <td><span class="badge badge--<?= h($log['status']) ?>"><?= h(ucfirst($log['status'])) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentLogs): ?><tr><td colspan="3" class="empty-state">No doses logged yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
