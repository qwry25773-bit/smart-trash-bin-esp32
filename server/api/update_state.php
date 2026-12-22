<?php
require __DIR__ . '/db.php';

try {
    $pdo = get_pdo();

    $input = $_REQUEST;
    $raw = file_get_contents('php://input');
    if ($raw) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }

    $last = last_state($pdo);
    if (!$last) {
        $last = [
            'device_id' => 'BIN-01',
            'mode' => 'AUTO',
            'input_value' => null,
            'output_value' => 0,
            'lid' => 'closed',
            'timer_s' => 0
        ];
    }

    $allowedModes = ['AUTO', 'MANUAL', 'DEMO', 'SAFE'];

    $mode = isset($input['mode']) ? $input['mode'] : $last['mode'];
    if (!in_array($mode, $allowedModes, true)) {
        json_out(['error' => 'unknown mode'], 400);
    }

    $deviceId = isset($input['device_id']) ? $input['device_id'] : $last['device_id'];

    if (array_key_exists('distance_cm', $input)) {
        $distance = ($input['distance_cm'] === null || $input['distance_cm'] === '') ? null : (float) $input['distance_cm'];
    } else {
        $distance = $last['input_value'];
    }

    $lidGiven = isset($input['lid']);
    $lid = $lidGiven ? $input['lid'] : $last['lid'];
    if (!in_array($lid, ['open', 'closed'], true)) {
        json_out(['error' => 'unknown lid value'], 400);
    }

    $angle = isset($input['servo_angle']) ? (int) $input['servo_angle'] : (int) $last['output_value'];
    $timer = isset($input['timer_s']) ? (int) $input['timer_s'] : (int) $last['timer_s'];

    if ($mode !== 'AUTO' && $mode !== $last['mode'] && !$lidGiven) {
        $lid = 'closed';
        $angle = 0;
        $timer = 0;
    }

    $stmt = $pdo->prepare('INSERT INTO states (device_id, `mode`, input_value, output_value, lid, timer_s) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$deviceId, $mode, $distance, $angle, $lid, $timer]);

    $source = isset($input['source']) ? $input['source'] : '';
    if ($source === 'panel') {
        $cmd = $pdo->prepare('INSERT INTO commands (device_id, command, `value`) VALUES (?, ?, ?)');
        $cmd->execute([$deviceId, 'set_mode', $mode]);
    }

    json_out(row_to_state(last_state($pdo)));
} catch (Exception $e) {
    json_out(['error' => $e->getMessage()], 500);
}
