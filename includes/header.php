<?php
/** Shared page header/nav. Expects $APP_NAME and an optional $pageTitle. */
$user = current_user();
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(($pageTitle ?? '') . ($pageTitle ? ' · ' : '') . $APP_NAME) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="icon" href="data:,">
</head>
<body>
<?php foreach (flash_all() as $flash): ?>
  <div class="flash flash--<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
<?php endforeach; ?>

<?php if ($user): ?>
<header class="app-shell">
  <div class="app-shell__brand">
    <span class="app-shell__logo" aria-hidden="true">◍</span>
    <span class="app-shell__title"><?= h($APP_NAME) ?></span>
  </div>
  <nav class="app-shell__nav" aria-label="Main navigation">
    <a href="/dashboard.php" class="<?= $active === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
    <a href="/vitals.php" class="<?= $active === 'vitals' ? 'is-active' : '' ?>">Vitals</a>
    <a href="/labs.php" class="<?= $active === 'labs' ? 'is-active' : '' ?>">Labs</a>
    <a href="/diet.php" class="<?= $active === 'diet' ? 'is-active' : '' ?>">Diet</a>
    <a href="/medications.php" class="<?= $active === 'medications' ? 'is-active' : '' ?>">Medications</a>
    <a href="/symptoms.php" class="<?= $active === 'symptoms' ? 'is-active' : '' ?>">Symptoms</a>
    <a href="/reports.php" class="<?= $active === 'reports' ? 'is-active' : '' ?>">Reports</a>
    <a href="/education.php" class="<?= $active === 'education' ? 'is-active' : '' ?>">Learn</a>
  </nav>
  <div class="app-shell__user">
    <a href="/profile.php" class="app-shell__user-link"><?= h($user['full_name']) ?></a>
    <a href="/logout.php" class="btn btn--ghost btn--small">Log out</a>
  </div>
  <button class="app-shell__nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false">☰</button>
</header>
<?php endif; ?>

<main class="page <?= $user ? 'page--app' : 'page--auth' ?>">
