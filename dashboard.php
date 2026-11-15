<?php
session_start();

if (!isset($_SESSION['user_role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['user_role'];
$login = $_SESSION['user_login'];

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Panel Projektu - Albion Analyzer</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: #1e293b; padding: 30px; border-radius: 8px; border: 1px solid #334155; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding-bottom: 15px; margin-bottom: 20px; }
        .badge { background: #0284c7; color: white; padding: 4px 10px; border-radius: 12px; font-size: 12px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .card { background: #0f172a; border: 1px solid #334155; padding: 15px; border-radius: 6px; }
        .card h3 { margin-top: 0; color: #38bdf8; font-size: 16px; }
        .admin-box { background: #451a03; border: 1px solid #b45309; padding: 15px; border-radius: 6px; margin-top: 20px; }
        .admin-box h3 { color: #fbbf24; margin-top: 0; }
        ul { padding-left: 20px; margin: 5px 0; color: #cbd5e1; }
        li { margin-bottom: 5px; }
        a { color: #38bdf8; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .logout { display: inline-block; margin-top: 25px; color: #f87171; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h1>Witaj, <?php echo htmlspecialchars($login); ?></h1>
            <small style="color: #94a3b8;">Projekt: Analiza opłacalności przedmiotów w Albion Online</small>
        </div>
        <span class="badge">Rola: <?php echo $role; ?></span>
    </div>

    <div class="grid">
        <div class="card">
            <h3>📊 Kalkulator Craftingu</h3>
            <p style="font-size: 13px; color: #94a3b8;">Moduł obliczania marży, podatków, Setup Fee oraz współczynnika RRR.</p>
            <ul>
                <li>Wybór przedmiotu z bazy danych</li>
                <li>Kalkulacja zysku netto z uwzględnieniem Focusa</li>
            </ul>
        </div>

        <div class="card">
            <h3>🔔 Monitoring Zleceń</h3>
            <p style="font-size: 13px; color: #94a3b8;">Sekcja śledzenia aktywnych ofert oraz wykrywania podcięć cenowych.</p>
            <ul>
                <li>Statusy ofert buy/sell</li>
                <li>Alerty o zmianach cen rynkowych</li>
            </ul>
        </div>
    </div>

    <?php if ($role === 'admin'): ?>
        <div class="admin-box">
            <h3>🛠️ Panel Administratora</h3>
            <p style="font-size: 13px; color: #fde68a;">Funkcje zarządzania dostępne wyłącznie dla administratora:</p>
            <ul>
                <li>Zarządzanie bazą cen rynkowych</li>
                <li>Konfiguracja globalnych ustawień systemu i miast</li>
                <li>Podgląd logów i stanu aplikacji</li>
            </ul>
        </div>
    <?php endif; ?>

    <a class="logout" href="dashboard.php?logout=1">← Wyloguj się z systemu</a>
</div>

</body>
</html>