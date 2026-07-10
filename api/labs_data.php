<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$uid = current_user_id();
$db = ckd_db();
$labType = get('lab_type', 'egfr');
$validTypes = array_keys(lab_labels());
if (!in_array($labType, $validTypes, true)) {
    $labType = 'egfr';
}

$stmt = $db->prepare('SELECT * FROM lab_results WHERE user_id = ? AND lab_type = ? ORDER BY recorded_at ASC LIMIT 60');
$stmt->execute([$uid, $labType]);
$rows = $stmt->fetchAll();
$meta = lab_labels()[$labType];

echo json_encode([
    'labels' => array_map(fn($r) => date('M j', strtotime($r['recorded_at'])), $rows),
    'series' => [
        ['name' => $meta['label'], 'color' => '#2f7a6f', 'data' => array_map(fn($r) => (float)$r['value'], $rows)],
    ],
]);
