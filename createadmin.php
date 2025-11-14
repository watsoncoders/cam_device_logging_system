<?php
// author: pablo rotem
declare(strict_types=1);

// ======== הגדרות בסיס נתונים – להתאים לשרת שלך ======== //
$dbHost = 'localhost';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$error  = null;
$success = null;

// ניסיון להתחבר ל-DB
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
} catch (Throwable $e) {
    $error = 'שגיאה בחיבור למסד הנתונים: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

// טיפול בטופס
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($username === '' || $password === '' || $password2 === '') {
        $error = 'נא למלא את כל השדות.';
    } elseif ($password !== $password2) {
        $error = 'הסיסמאות אינן תואמות.';
    } elseif (mb_strlen($password) < 8) {
        $error = 'הסיסמה חייבת להכיל לפחות 8 תווים.';
    } else {
        try {
            // בדיקה אם המשתמש כבר קיים
            $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = :u");
            $stmt->execute([':u' => $username]);
            if ($stmt->fetch()) {
                $error = 'שם משתמש זה כבר קיים.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $insert = $pdo->prepare("
                    INSERT INTO admin_users (username, password_hash)
                    VALUES (:u, :p)
                ");
                $insert->execute([
                    ':u' => $username,
                    ':p' => $hash,
                ]);

                $success = 'אדמין חדש נוצר בהצלחה.';
            }
        } catch (Throwable $e) {
            $error = 'שגיאה בשמירת המשתמש: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>יצירת משתמש אדמין חדש</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: radial-gradient(circle at top, #1f2937, #020617 55%);
            color: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            background: rgba(15, 23, 42, 0.98);
            border-radius: 18px;
            padding: 20px 22px;
            max-width: 360px;
            width: 100%;
            box-shadow: 0 18px 40px rgba(0,0,0,0.5);
            border: 1px solid #1f2937;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 20px;
            text-align: center;
        }
        p.sub {
            margin: 0 0 16px;
            font-size: 13px;
            text-align: center;
            color: #9ca3af;
        }
        label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
        }
        input {
            width: 100%;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid #374151;
            background: #020617;
            color: #e5e7eb;
            font-size: 14px;
            margin-bottom: 10px;
        }
        input:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 1px rgba(249,115,22,0.5);
        }
        button {
            width: 100%;
            padding: 10px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #f97316, #fb923c);
            color: #111827;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            margin-top: 4px;
        }
        button:hover {
            filter: brightness(1.05);
        }
        .msg {
            font-size: 13px;
            padding: 8px 10px;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .msg.error {
            background: rgba(220,38,38,0.12);
            border: 1px solid rgba(239,68,68,0.7);
            color: #fecaca;
        }
        .msg.success {
            background: rgba(22,163,74,0.12);
            border: 1px solid rgba(34,197,94,0.7);
            color: #bbf7d0;
        }
        .warning {
            margin-top: 10px;
            font-size: 11px;
            color: #facc15;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="card">
    <h1>יצירת אדמין חדש</h1>
    <p class="sub">טהור בדו, מומלץ למחוק את הקובץ לאחר השימוש.</p>

    <?php if ($error): ?>
        <div class="msg error"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="msg success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <label for="username">שם משתמש</label>
        <input type="text" name="username" id="username" required
               value="<?= isset($username) ? htmlspecialchars($username, ENT_QUOTES, 'UTF-8') : '' ?>">

        <label for="password">סיסמה</label>
        <input type="password" name="password" id="password" required>

        <label for="password2">אימות סיסמה</label>
        <input type="password" name="password2" id="password2" required>

        <button type="submit">צור משתמש אדמין</button>
    </form>

    <div class="warning">
        ⚠ אחרי יצירת המשתמש, מומלץ למחוק את הקובץ create_admin.php<br>
        או להגביל גישה אליו (למשל בסיסמת HTTP / IP).
    </div>
</div>
</body>
</html>
