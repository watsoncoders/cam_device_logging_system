<?php
// author: pablo rotem
session_start();

$dbHost = 'localhost';
$dbName = 'your_database_name';
$dbUser = 'your_db_user';
$dbPass = 'your_db_password';
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'שם משתמש או סיסמה לא נכונים';
        }
    } catch (Throwable $e) {
        $error = 'שגיאה במערכת: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}

?>
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>התחברות אדמין</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: system-ui, Arial; background:#0f172a; color:#e5e7eb; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; }
        .card { background:#020617; padding:24px; border-radius:16px; width:320px; box-shadow:0 10px 30px rgba(0,0,0,0.5); }
        h1 { margin-top:0; margin-bottom:16px; font-size:20px; text-align:center; }
        label { display:block; margin-bottom:6px; font-size:14px; }
        input { width:100%; padding:8px 10px; border-radius:8px; border:1px solid #1f2937; margin-bottom:12px; background:#020617; color:#e5e7eb; }
        button { width:100%; padding:10px; border-radius:999px; border:none; background:#f97316; color:#111827; font-weight:600; cursor:pointer; }
        .error { color:#fca5a5; font-size:13px; margin-bottom:8px; text-align:center; }
    </style>
</head>
<body>
<div class="card">
    <h1>התחברות אדמין</h1>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post">
        <label for="username">שם משתמש</label>
        <input type="text" name="username" id="username" required>

        <label for="password">סיסמה</label>
        <input type="password" name="password" id="password" required>

        <button type="submit">התחברות</button>
    </form>
</div>
</body>
</html>
