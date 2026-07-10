<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$pageTitle = 'Learn';
$active = 'education';
include __DIR__ . '/includes/header.php';
?>
<h1>Learn about CKD</h1>
<p class="muted">General educational information, not medical advice. Always follow your own care team's guidance.</p>

<div class="card education-card">
  <h3>CKD stages (by eGFR)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Stage</th><th>Description</th><th>eGFR (mL/min/1.73m²)</th></tr></thead>
      <tbody>
      <?php foreach (ckd_stage_table() as $row): ?>
        <tr><td><?= h($row['stage']) ?></td><td><?= h($row['desc']) ?></td><td><?= h($row['egfr']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="field__hint">Kidney specialists also weigh urine albumin (ACR) alongside eGFR for a fuller picture of risk — ask your care team where you fall on both measures.</p>
</div>

<div class="grid grid--2">
  <div class="card education-card">
    <h3>Understanding your labs</h3>
    <ul class="link-list">
      <?php foreach (lab_labels() as $meta): ?>
        <li><strong><?= h($meta['label']) ?></strong> (<?= h($meta['unit']) ?>) — <?= h($meta['ref']) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card education-card">
    <h3>Diet basics for CKD</h3>
    <ul class="link-list">
      <li><strong>Sodium:</strong> too much can raise blood pressure and cause fluid retention. Watch processed and fast foods.</li>
      <li><strong>Potassium:</strong> some fruits/vegetables (bananas, oranges, potatoes) are high in potassium, which can be risky as kidney function declines.</li>
      <li><strong>Phosphorus:</strong> watch for added phosphates in processed meats, colas, and packaged foods.</li>
      <li><strong>Protein:</strong> the right amount depends on your stage and whether you're on dialysis — ask your care team for your target.</li>
      <li><strong>Fluid:</strong> if you have a fluid allowance, remember soups, ice, and other liquid foods count too.</li>
    </ul>
  </div>
</div>

<div class="card education-card">
  <h3>Medications to discuss carefully with your care team</h3>
  <p>People with reduced kidney function are generally advised to avoid or use caution with:</p>
  <ul class="link-list">
    <li><strong>NSAIDs</strong> — ibuprofen, naproxen, diclofenac, and similar over-the-counter pain relievers</li>
    <li><strong>Certain antibiotics</strong> and contrast dye used in some imaging scans</li>
    <li><strong>Herbal supplements</strong> — many haven't been evaluated for kidney safety</li>
    <li>Any new prescription or over-the-counter medicine — always check with your care team or pharmacist first</li>
  </ul>
</div>

<div class="card education-card">
  <h3>Symptoms worth telling your care team about</h3>
  <ul class="link-list">
    <li>New or worsening swelling in your legs, ankles, or face</li>
    <li>Shortness of breath, especially when lying down</li>
    <li>Big changes in how much you're urinating, or foamy/dark urine</li>
    <li>Persistent nausea, vomiting, or loss of appetite</li>
    <li>Severe fatigue or trouble concentrating</li>
  </ul>
</div>

<div class="disclaimer">
  This page provides general educational information sourced from reputable kidney health organizations. It is not a diagnosis or treatment plan. Please talk with your nephrologist, physician, or dietitian about what applies to you.
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
