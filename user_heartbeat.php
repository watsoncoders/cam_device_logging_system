<?php
// author: pablo rotem
// PHP 8.3 – heartbeat של המשתמש לעדכון "נוכחות" ובדיקת בקשות צילום

header('Content-Type: application/json; charset=utf-8');

$dbHost = 'localhost';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO(
        $dsn,
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $raw = file_get_contents('php://input');
    if ($raw === false) {
        throw new RuntimeException('no body');
    }

    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    $userNumericId = (int)($data['user_numeric_id'] ?? 0);
    $position      = $data['position'] ?? null;
    $deviceType    = $data['deviceType'] ?? 'desktop';

    if ($userNumericId <= 0) {
        throw new InvalidArgumentException('invalid user numeric id');
    }

    $lat      = null;
    $lng      = null;
    $accuracy = null;

    if (is_array($position)) {
        $lat      = isset($position['lat']) ? (float)$position['lat'] : null;
        $lng      = isset($position['lng']) ? (float)$position['lng'] : null;
        $accuracy = isset($position['accuracy']) ? (float)$position['accuracy'] : null;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    // בדיקה אם המשתמש כבר קיים
    $stmt = $pdo->prepare("SELECT user_numeric_id FROM tracked_users WHERE user_numeric_id = :uid");
    $stmt->execute([':uid' => $userNumericId]);
    $exists = $stmt->fetch();

    $now = date('Y-m-d H:i:s');

    if ($exists) {
        $upd = $pdo->prepare("
            UPDATE tracked_users
            SET last_seen = :ls,
                last_latitude = :lat,
                last_longitude = :lng,
                last_accuracy = :acc,
                last_device_type = :dev,
                last_ip = :ip
            WHERE user_numeric_id = :uid
        ");
        $upd->execute([
            ':ls'  => $now,
            ':lat' => $lat,
            ':lng' => $lng,
            ':acc' => $accuracy,
            ':dev' => $deviceType,
            ':ip'  => $ip,
            ':uid' => $userNumericId,
        ]);
    } else {
        $ins = $pdo->prepare("
            INSERT INTO tracked_users
                (user_numeric_id, first_seen, last_seen,
                 last_latitude, last_longitude, last_accuracy,
                 last_device_type, last_ip, consent_given)
            VALUES
                (:uid, :fs, :ls, :lat, :lng, :acc, :dev, :ip, 1)
        ");
        $ins->execute([
            ':uid' => $userNumericId,
            ':fs'  => $now,
            ':ls'  => $now,
            ':lat' => $lat,
            ':lng' => $lng,
            ':acc' => $accuracy,
            ':dev' => $deviceType,
            ':ip'  => $ip,
        ]);
    }

    // בדיקה אם יש בקשת צילום ממתינה
    $stmtReq = $pdo->prepare("
        SELECT id
        FROM snapshot_requests
        WHERE user_numeric_id = :uid
          AND status = 'pending'
        ORDER BY requested_at ASC
        LIMIT 1
    ");
    $stmtReq->execute([':uid' => $userNumericId]);
    $req = $stmtReq->fetch();

    $takeSnapshot = false;

    if ($req) {
        $takeSnapshot = true;

        // נסמן שהבקשה טופלה (האדמין רצה צילום, והלקוח קיבל את הבקשה)
        $updReq = $pdo->prepare("
            UPDATE snapshot_requests
            SET status = 'processed',
                processed_at = :now
            WHERE id = :id
        ");
        $updReq->execute([
            ':now' => $now,
            ':id'  => $req['id'],
        ]);
    }

    echo json_encode([
        'status'        => 'ok',
        'take_snapshot' => $takeSnapshot,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
