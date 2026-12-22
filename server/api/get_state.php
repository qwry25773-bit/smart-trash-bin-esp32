<?php
require __DIR__ . '/db.php';

try {
    $pdo = get_pdo();
    $row = last_state($pdo);
    if (!$row) {
        json_out(['error' => 'no state in database, open setup.php first'], 404);
    }
    json_out(row_to_state($row));
} catch (Exception $e) {
    json_out(['error' => $e->getMessage()], 500);
}
