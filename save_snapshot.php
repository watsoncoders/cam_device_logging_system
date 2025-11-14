<?php
// author: pablo rotem
// PHP 8.3 – צילום + GPS + device_type + Rate Limit + לוגינג ל-MySQL + מדינה

header('Content-Type: application/json; charset=utf-8');

// ---------- הגדרות בסיס נתונים (לעדכן) ----------
$dbHost = 'localhost';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';

// בסיס URL ציבורי לאתר (ליצירת image_url)
$publicBaseUrl = 'https://example.com'; // לעדכן לדומיין שלך

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

/**
 * פונקציית עזר (stub) לחילוץ מדינה לפי lat/lng או IP.
 * כאן תשלים לפי שירות geocoding שאתה רוצה (GeoIP / API חיצוני).
 * כרגע היא מחזירה null בלבד כדי לא לשבור את הקוד.
 */
function resolveCountry(?float $lat, ?float $lng, ?string $ip): array
{
    // TODO: לחבר לשירות אמיתי:
    // לדוגמה:
    // - MaxMind GeoIP
    // - ip-api.com
    // - ipinfo.io
    // - Google Geocoding (אם יש לך lat/lng)
    //
    // החזרת מערך: ['code' => 'IL', 'name' => 'Israel']
    return [null, null];
}

/**
 * יצירת / קריאת user_numeric_id מהקוקי.
 * הערך הוא timestamp מספרי של הזמן הראשון שבו המשתמש נכנס (פעם ראשונה שיוצר הקוקי).
 */
function getOrCreateUserNumericId(): int
{
    $cookieName = 'snapshot_user_id';

    if (isset($_COOKIE[$cookieName]) && ctype_digit($_COOKIE[$cookieName])) {
        return (int)$_COOKIE[$cookieName];
    }

    // פעם ראשונה – לוקחים את time() כתאריך-זמן מספרי
    $userId = time();

    // שמירת קוקי לשנתיים קדימה (לפי הצורך שלך)
    setcookie(
        $cookieName,
        (string)$userId,
        [
            'expires'  => time() + 60 * 60 * 24 * 365 * 2,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']), // רצוי HTTPS
            'httponly' => false,                    // אפשר true אם לא צריך JS
            'samesite' => 'Lax',
        ]
    );

    return $userId;
}

try {
    // ---------- חיבור ל-MySQL ----------
    $pdo = new PDO(
        $dsn,
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    // ---------- קריאת JSON מהבקשה ----------
    $raw = file_get_contents('php://input');
    if ($raw === false) {
        throw new RuntimeException('לא התקבלה בקשה תקינה (אין תוכן).');
    }

    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    $imageBase64 = $data['image']      ?? null;
    $position    = $data['position']   ?? null;
    $userAgent   = $data['userAgent']  ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $timestamp   = $data['timestamp']  ?? date('c');
    $clientDeviceType = $data['deviceType'] ?? null;

    if (!$imageBase64) {
        throw new InvalidArgumentException('חסרה תמונה (image) בבקשה.');
    }

    // ---------- המרת Base64 לבינארי ----------
    $binaryImage = base64_decode($imageBase64, true);
    if ($binaryImage === false) {
        throw new RuntimeException('לא ניתן לפענח את קובץ התמונה (Base64).');
    }

    // ---------- user_numeric_id (מזהה משתמש אוטומטי) ----------
    $userNumericId = getOrCreateUserNumericId();

    // ---------- IP ----------
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    // ---------- device_type ----------
    $deviceType = $clientDeviceType;
    if (!$deviceType) {
        $uaLower = mb_strtolower((string)$userAgent);
        $deviceType = 'desktop';

        if (str_contains($uaLower, 'mobile') || str_contains($uaLower, 'iphone') || str_contains($uaLower, 'android')) {
            $deviceType = 'mobile';
        }

        if (str_contains($uaLower, 'tablet') || str_contains($uaLower, 'ipad')) {
            $deviceType = 'tablet';
        }
    }

    $allowedDeviceTypes = ['desktop', 'mobile', 'tablet'];
    if (!in_array($deviceType, $allowedDeviceTypes, true)) {
        $deviceType = 'desktop';
    }

    // ---------- Rate Limit: צילום אחד כל 30 דקות למשתמש ----------
    $rateLimitSeconds = 30 * 60; // 30 דקות

    $stmtLast = $pdo->prepare("
        SELECT created_at
        FROM snapshot_events
        WHERE user_numeric_id = :uid
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmtLast->execute([':uid' => $userNumericId]);
    $lastRow = $stmtLast->fetch();

    if ($lastRow) {
        $lastTime = new DateTime($lastRow['created_at']);
        $now      = new DateTime('now');
        $diffSec  = $now->getTimestamp() - $lastTime->getTimestamp();

        if ($diffSec < $rateLimitSeconds) {
            $remaining = $rateLimitSeconds - $diffSec;

            http_response_code(429);
            echo json_encode(
                [
                    'status'            => 'rate_limited',
                    'message'           => 'ניתן ליצור צילום פעם ב-30 דקות בלבד.',
                    'remaining_seconds' => $remaining,
                ],
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }
    }

    // ---------- תאריך לתיקייה ----------
    $datePart   = date('Y-m-d', strtotime($timestamp));
    $folderName = sprintf('%s.%s', $deviceType, $datePart);

    $baseDir   = __DIR__ . '/uploads';
    $targetDir = $baseDir . '/' . $folderName;

    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('נכשל ליצור תיקייה: ' . $targetDir);
        }
    }

    // ---------- שם קובץ ייחודי ----------
    $id       = bin2hex(random_bytes(8)); // snapshot_id
    $fileName = "snapshot_{$id}.jpg";

    $imgPath  = $targetDir . '/' . $fileName;

    if (file_put_contents($imgPath, $binaryImage) === false) {
        throw new RuntimeException('נכשל לשמור את קובץ התמונה.');
    }

    // ---------- URL של התמונה ----------
    // אפשר לבחור כתובת יחסית או מלאה:
    $relativeUrl = '/uploads/' . rawurlencode($folderName) . '/' . rawurlencode($fileName);
    $imageUrl    = rtrim($publicBaseUrl, '/') . $relativeUrl;

    // ---------- נתוני מיקום ----------
    $lat      = null;
    $lng      = null;
    $accuracy = null;

    if (is_array($position)) {
        $lat      = isset($position['lat']) ? (float)$position['lat'] : null;
        $lng      = isset($position['lng']) ? (float)$position['lng'] : null;
        $accuracy = isset($position['accuracy']) ? (float)$position['accuracy'] : null;
    }

    // ---------- מדינה לפי geocoding (stub) ----------
    [$countryCode, $countryName] = resolveCountry($lat, $lng, $ip);

    // ---------- מטא־דאטה JSON בקובץ (אופציונלי) ----------
    $metaPath = $targetDir . "/snapshot_{$id}.json";
    $meta = [
        'id'             => $id,
        'timestamp'      => $timestamp,
        'user_numeric_id'=> $userNumericId,
        'device'         => $deviceType,
        'folder'         => $folderName,
        'file'           => $fileName,
        'image_url'      => $imageUrl,
        'position'       => [
            'lat'      => $lat,
            'lng'      => $lng,
            'accuracy' => $accuracy,
        ],
        'country_code'   => $countryCode,
        'country_name'   => $countryName,
        'userAgent'      => $userAgent,
        'ip'             => $ip,
    ];

    file_put_contents(
        $metaPath,
        json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );

    // ---------- לוגינג לטבלת MySQL ----------
    $stmt = $pdo->prepare("
        INSERT INTO snapshot_events
            (snapshot_id, user_numeric_id, folder_name, file_name, image_url, device_type,
             latitude, longitude, accuracy, country_code, country_name, ip, user_agent, created_at)
        VALUES
            (:snapshot_id, :user_numeric_id, :folder_name, :file_name, :image_url, :device_type,
             :latitude, :longitude, :accuracy, :country_code, :country_name, :ip, :user_agent, NOW())
    ");

    $stmt->execute([
        ':snapshot_id'     => $id,
        ':user_numeric_id' => $userNumericId,
        ':folder_name'     => $folderName,
        ':file_name'       => $fileName,
        ':image_url'       => $imageUrl,
        ':device_type'     => $deviceType,
        ':latitude'        => $lat,
        ':longitude'       => $lng,
        ':accuracy'        => $accuracy,
        ':country_code'    => $countryCode,
        ':country_name'    => $countryName,
        ':ip'              => $ip,
        ':user_agent'      => $userAgent,
    ]);

    echo json_encode(
        [
            'status'       => 'ok',
            'id'           => $id,
            'folder'       => $folderName,
            'file'         => $fileName,
            'device'       => $deviceType,
            'image_url'    => $imageUrl,
            'user_numeric_id' => $userNumericId,
        ],
        JSON_UNESCAPED_UNICODE
    );
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(
        [
            'status'  => 'error',
            'message' => $e->getMessage(),
        ],
        JSON_UNESCAPED_UNICODE
    );
}
