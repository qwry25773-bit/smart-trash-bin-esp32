<?php
require __DIR__ . '/db.php';

try {
    $pdo = get_pdo();
    $sql = 'SELECT id, device_id, `mode`, input_value, output_value, lid, timer_s, created_at FROM states ORDER BY id DESC LIMIT 10';
    $rows = $pdo->query($sql)->fetchAll();
    $result = [];
    foreach ($rows as $r) {
        $result[] = [
            'id' => (int) $r['id'],
            'mode' => $r['mode'],
            'distance_cm' => $r['input_value'] === null ? null : (float) $r['input_value'],
            'lid' => $r['lid'],
            'servo_angle' => (int) $r['output_value'],
            'created_at' => $r['created_at']
        ];
    }
    json_out($result);
} catch (Exception $e) {
    json_out(['error' => $e->getMessage()], 500);
}
