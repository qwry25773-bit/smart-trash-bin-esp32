<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

function json_out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_pdo($withDb = true) {
    $options = [
        [8889, 'root', 'root'],
        [3306, 'root', 'root'],
        [3306, 'root', '']
    ];
    $lastError = '';
    foreach ($options as $o) {
        try {
            $dsn = 'mysql:host=127.0.0.1;port=' . $o[0] . ';' . ($withDb ? 'dbname=iot_system;' : '') . 'charset=utf8mb4';
            return new PDO($dsn, $o[1], $o[2], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $e) {
            $lastError = $e->getMessage();
        }
    }
    throw new Exception('Cannot connect to MySQL: ' . $lastError);
}

function last_state($pdo) {
    $sql = 'SELECT device_id, `mode`, input_value, output_value, lid, timer_s, created_at FROM states ORDER BY id DESC LIMIT 1';
    return $pdo->query($sql)->fetch();
}

function row_to_state($r) {
    return [
        'device_id' => $r['device_id'],
        'mode' => $r['mode'],
        'distance_cm' => $r['input_value'] === null ? null : (float) $r['input_value'],
        'lid' => $r['lid'],
        'servo_angle' => (int) $r['output_value'],
        'timer_s' => (int) $r['timer_s'],
        'updated_at' => $r['created_at']
    ];
}
