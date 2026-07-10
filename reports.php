<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = ckd_db();
$uid = current_user_id();
$user = current_user();
$labels = symptom_labels();
$labMeta = lab_labels();

$from = get('from') ?: date('Y-m-d', strtotime('-30 days'));
$to = get('to') ?: date('Y-m-d');
$fromDt = $from . ' 00:00:00';
$toDt = $to . ' 23:59:59';

$stmt = $db->prepare('SELECT * FROM bp_logs WHERE user_id = ? AND recorded_at BETWEEN ? AND ? ORDER BY recorded_at');
$stmt->execute([$uid, $fromDt, $toDt]);
$bpLogs = $stmt->fetchAll();

$stmt = $db->prepare('SELECT * FROM weight_logs WHERE user_id = ? AND recorded_at BETWEEN ? AND ? ORDER BY recorded_at');
$stmt->execute([$uid, $fromDt, $toDt]);
$weightLogs = $stmt->fetchAll();

$stmt = $db->prepare('SELECT * FROM lab_results WHERE user_id = ? AND recorded_at BETWEEN ? AND ? ORDER BY recorded_at');
$stmt->execute([$uid, $from, $to]);
$labResults = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT ml.*, m.name FROM medication_logs ml JOIN medications m ON m.id = ml.medication_id
    WHERE ml.user_id = ? AND ml.taken_at BETWEEN ? AND ? ORDER BY ml.taken_at
");
$stmt->execute([$uid, $fromDt, $toDt]);
$medLogs = $stmt->fetchAll();
$takenCount = count(array_filter($medLogs, fn($l) => $l['status'] === 'taken'));
$totalLogged = count($medLogs);

$stmt = $db->prepare('SELECT * FROM symptom_logs WHERE user_id = ? AND logged_at BETWEEN ? AND ? ORDER BY logged_at');
$stmt->execute([$uid, $fromDt, $toDt]);
$symptomLogs = $stmt->fetchAll();

$pageTitle = 'Reports';
$active = 'reports';
include __DIR__ . '/includes/header.php';
?>
<h1>Reports</h1>
<p class="muted">Build a summary of a date range to bring to your next appointment. Use your browser's print option to save as PDF.</p>

<div class="card">
  <form method="get" class="form-row" style="align-items:end;">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= h($to) ?>"></div>
    <div class="field" style="align-self:end;"><button type="submit" class="btn">Update report</button></div>
    <div class="field" style="align-self:end;"><button type="button" class="btn btn--ghost" onclick="window.print()">Print / Save as PDF</button></div>
  </form>
</div>

<div class="card">
  <div class="card__header"><h2>Summary for <?= h($user['full_name']) ?></h2></div>
  <p class="muted"><?= h(date('M j, Y', strtotime($from))) ?> – <?= h(date('M j, Y', strtotime($to))) ?><?= $user['ckd_stage'] ? ' · CKD stage on file: ' . h($user['ckd_stage']) : '' ?></p>

  <h3>Blood pressure &amp; weight</h3>
  <?php if ($bpLogs || $weightLogs): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>BP (mmHg)</th><th>Pulse</th><th>Weight (kg)</th></tr></thead>
        <tbody>
        <?php
        $byDate = [];
        foreach ($bpLogs as $b) { $d = date('Y-m-d H:i', strtotime($b['recorded_at'])); $byDate[$d]['bp'] = $b; }
        foreach ($weightLogs as $w) { $d = date('Y-m-d H:i', strtotime($w['recorded_at'])); $byDate[$d]['weight'] = $w; }
        ksort($byDate);
        foreach ($byDate as $d => $row): ?>
          <tr>
            <td><?= h(date('M j, g:ia', strtotime($d))) ?></td>
            <td><?= isset($row['bp']) ? (int)$row['bp']['systolic'] . '/' . (int)$row['bp']['diastolic'] : '—' ?></td>
            <td><?= isset($row['bp']) && $row['bp']['pulse'] ? (int)$row['bp']['pulse'] : '—' ?></td>
            <td><?= isset($row['weight']) ? h(number_format((float)$row['weight']['weight_kg'],1)) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?><p class="empty-state">No vitals in this range.</p><?php endif; ?>

  <h3>Lab results</h3>
  <?php if ($labResults): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Lab</th><th>Value</th></tr></thead>
        <tbody>
        <?php foreach ($labResults as $r): ?>
          <tr><td><?= h(date('M j, Y', strtotime($r['recorded_at']))) ?></td><td><?= h($labMeta[$r['lab_type']]['label'] ?? $r['lab_type']) ?></td><td><?= h(number_format((float)$r['value'],2)) ?> <?= h($r['unit']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?><p class="empty-state">No lab results in this range.</p><?php endif; ?>

  <h3>Medication adherence</h3>
  <p><?= $totalLogged ? "$takenCount of $totalLogged logged doses were taken (" . round($takenCount / max(1,$totalLogged) * 100) . "%)." : 'No medication logs in this range.' ?></p>

  <h3>Symptoms</h3>
  <?php if ($symptomLogs): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Symptom</th><th>Severity</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach ($symptomLogs as $s): ?>
          <tr>
            <td><?= h(date('M j, g:ia', strtotime($s['logged_at']))) ?></td>
            <td><?= h($labels[$s['symptom_type']] ?? $s['symptom_type']) ?></td>
            <td><span class="badge badge--<?= h($s['severity']) ?>"><?= h(ucfirst($s['severity'])) ?></span></td>
            <td class="muted"><?= h($s['notes'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?><p class="empty-state">No symptoms logged in this range.</p><?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
