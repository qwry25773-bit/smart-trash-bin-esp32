<?php
header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/api/db.php';
header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = get_pdo(false);

    $pdo->exec('CREATE DATABASE IF NOT EXISTS iot_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE iot_system');

    $pdo->exec('CREATE TABLE IF NOT EXISTS devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        device_id VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS states (
        id INT AUTO_INCREMENT PRIMARY KEY,
        device_id VARCHAR(50) NOT NULL,
        `mode` VARCHAR(20) NOT NULL,
        input_value DECIMAL(6,1) NULL,
        output_value INT NOT NULL DEFAULT 0,
        lid VARCHAR(10) NOT NULL DEFAULT \'closed\',
        timer_s INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_device_id (device_id, id)
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS commands (
        id INT AUTO_INCREMENT PRIMARY KEY,
        device_id VARCHAR(50) NOT NULL,
        command VARCHAR(30) NOT NULL,
        `value` VARCHAR(30) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    $pdo->exec("INSERT IGNORE INTO devices (device_id, name) VALUES ('BIN-01', 'Умная мусорная корзина')");

    $count = (int) $pdo->query('SELECT COUNT(*) FROM states')->fetchColumn();
    if ($count === 0) {
        $pdo->exec("INSERT INTO states (device_id, `mode`, input_value, output_value, lid, timer_s) VALUES ('BIN-01', 'AUTO', 18.5, 90, 'open', 0)");
    }

    echo "OK\n";
    echo "Database iot_system is ready.\n";
    echo "Tables: devices, states, commands\n";
    echo "Rows in states: " . (int) $pdo->query('SELECT COUNT(*) FROM states')->fetchColumn() . "\n";
} catch (Exception $e) {
    http_response_code(500);
    echo "ERROR\n" . $e->getMessage() . "\n";
}
