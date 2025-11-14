<?php
// author: pablo rotem
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$dbHost = 'localhost';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $stmt = $pdo->query("
        SELECT user_numeric_id, last_seen, last_device_type, last_ip
        FROM tracked_users
        ORDER BY last_seen DESC
        LIMIT 100
    ");

    echo json_encode([
        'status' => 'ok',
        'users'  => $stmt->fetchAll(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
