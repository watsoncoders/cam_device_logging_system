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
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    $userId = (int)($data['user_numeric_id'] ?? 0);
    if ($userId <= 0) {
        throw new InvalidArgumentException('invalid user id');
    }

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO snapshot_requests (user_numeric_id, admin_id)
        VALUES (:uid, :aid)
    ");
    $stmt->execute([
        ':uid' => $userId,
        ':aid' => (int)$_SESSION['admin_id'],
    ]);

    echo json_encode([
        'status'  => 'ok',
        'message' => 'בקשת צילום נוצרה בהצלחה.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
