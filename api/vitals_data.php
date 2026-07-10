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
$type = get('type', 'bp');

if ($type === 'bp') {
    $stmt = $db->prepare('SELECT * FROM bp_logs WHERE user_id = ? ORDER BY recorded_at ASC LIMIT 60');
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
    echo json_encode([
        'labels' => array_map(fn($r) => date('M j', strtotime($r['recorded_at'])), $rows),
        'series' => [
            ['name' => 'Systolic', 'color' => '#2f7a6f', 'data' => array_map(fn($r) => (int)$r['systolic'], $rows)],
            ['name' => 'Diastolic', 'color' => '#3f8fd6', 'data' => array_map(fn($r) => (int)$r['diastolic'], $rows)],
        ],
    ]);
} elseif ($type === 'weight') {
    $stmt = $db->prepare('SELECT * FROM weight_logs WHERE user_id = ? ORDER BY recorded_at ASC LIMIT 60');
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
    echo json_encode([
        'labels' => array_map(fn($r) => date('M j', strtotime($r['recorded_at'])), $rows),
        'series' => [
            ['name' => 'Weight (kg)', 'color' => '#2f7a6f', 'data' => array_map(fn($r) => (float)$r['weight_kg'], $rows)],
        ],
    ]);
} else {
    echo json_encode(['labels' => [], 'series' => []]);
}
