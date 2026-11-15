<?php
session_start();

if (isset($_SESSION['user_role'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = trim($_POST['password']);

    if ($login === 'admin' && $password === '123') {
        $_SESSION['user_login'] = $login;
        $_SESSION['user_role'] = 'admin';
        header("Location: dashboard.php");
        exit;
    } elseif ($login === 'user' && $password === '123') {
        $_SESSION['user_login'] = $login;
        $_SESSION['user_role'] = 'user';
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Nieprawidłowy login lub hasło!";
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Albion Analyzer - Logowanie</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #f8fafc; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { width: 320px; background: #1e293b; padding: 30px; border-radius: 8px; border: 1px solid #334155; box-shadow: 0 4px 15px rgba(0,0,0,0.3); }
        h2 { margin-top: 0; color: #38bdf8; font-size: 20px; text-align: center; }
        p.subtitle { font-size: 12px; color: #94a3b8; text-align: center; margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-size: 13px; color: #cbd5e1; }
        input { width: 100%; padding: 10px; margin-bottom: 15px; background: #0f172a; border: 1px solid #334155; border-radius: 4px; color: #fff; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #0284c7; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background: #0369a1; }
        .error { color: #f87171; font-size: 13px; margin-bottom: 15px; text-align: center; }
        .hint { font-size: 11px; color: #64748b; margin-top: 20px; text-align: center; border-top: 1px solid #334155; padding-top: 10px; }
    </style>
</head>
<body>

<div class="box">
    <h2>Albion Analyzer</h2>
    <p class="subtitle">Automatyzacja analizy i zlecenia rynkowe</p>
    
    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Login:</label>
        <input type="text" name="login" required>

        <label>Hasło:</label>
        <input type="password" name="password" required>

        <button type="submit">Zaloguj się</button>
    </form>

    <div class="hint">
        Test: <b>admin / 123</b> lub <b>user / 123</b>
    </div>
</div>

</body>
</html>