<?php

define('SETUP_KEY', 'agro2024setup'); 

$step    = $_GET['step']  ?? '1';
$authKey = $_GET['key']   ?? '';
$done    = false;
$msgs    = [];

if ($authKey !== SETUP_KEY) {
    die('<h2 style="font-family:sans-serif;color:#c0392b">Access Denied. Add ?key=' . SETUP_KEY . ' to the URL.</h2>');
}


$host    = $_POST['db_host']     ?? 'localhost';
$user    = $_POST['db_user']     ?? 'root';
$pass    = $_POST['db_pass']     ?? '';
$dbName  = $_POST['db_name']     ?? 'agri_rental_db';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbName`");
        $msgs[] = ['ok', "✅ Database '$dbName' created / confirmed."];

        $schema = file_get_contents(__DIR__ . '/db/schema.sql');
        $schema = preg_replace('/^(CREATE DATABASE.*?|USE.*?);$/im', '', $schema);
        $stmts = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($stmts as $sql) {
            if ($sql) $pdo->exec($sql);
        }
        $msgs[] = ['ok', '✅ All tables created.'];

        $uploadDir = __DIR__ . '/uploads/equipment/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
            $msgs[] = ['ok', '✅ Upload directories created.'];
        }

        $msgs[] = ['info', "ℹ️ Update <strong>includes/config.php</strong> with:<br>DB_HOST=$host, DB_USER=$user, DB_PASS=***, DB_NAME=$dbName"];
        $msgs[] = ['ok', '🎉 Setup complete! <a href="index.php">Go to Homepage →</a>'];
        $done = true;
    } catch (PDOException $e) {
        $msgs[] = ['error', '❌ Error: ' . htmlspecialchars($e->getMessage())];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AgroRent Setup</title>
<style>
body { font-family: 'Segoe UI', sans-serif; background: #f0f7f0; margin: 0; padding: 2rem; }
.box { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 16px; padding: 2.5rem; box-shadow: 0 8px 32px rgba(30,92,58,.12); }
h1 { color: #1e5c3a; margin-bottom: .5rem; }
h1 span { color: #3a9e68; }
p.sub { color: #6a8a6c; margin-bottom: 2rem; }
label { display: block; font-size: .88rem; font-weight: 600; color: #1a3a2a; margin-bottom: .3rem; margin-top: 1rem; }
input { width: 100%; padding: .65rem .9rem; border: 1.5px solid #dde8de; border-radius: 8px; font-size: .95rem; }
input:focus { outline: none; border-color: #2e7d52; box-shadow: 0 0 0 3px rgba(46,125,82,.15); }
button { margin-top: 1.5rem; width: 100%; padding: .8rem; background: #2e7d52; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
button:hover { background: #3a9e68; }
.msg { padding: .8rem 1rem; border-radius: 8px; margin-bottom: .5rem; font-size: .9rem; }
.msg.ok    { background: #d1f7e0; color: #155724; }
.msg.error { background: #f8d7da; color: #842029; }
.msg.info  { background: #cfe2ff; color: #084298; }
.warn { background: #fff3cd; color: #856404; padding: .75rem 1rem; border-radius: 8px; font-size: .85rem; margin-bottom: 1.5rem; }
</style>
</head>
<body>
<div class="box">
    <h1>🌿 <span>AgroRent</span> Setup</h1>
    <p class="sub">First-time database installation wizard</p>

    <div class="warn">⚠️ <strong>Security:</strong> Delete this file after setup is complete!</div>

    <?php foreach ($msgs as [$type, $msg]): ?>
    <div class="msg <?= $type ?>"><?= $msg ?></div>
    <?php endforeach; ?>

    <?php if (!$done): ?>
    <form method="POST" action="?key=<?= SETUP_KEY ?>">
        <label>Database Host</label>
        <input type="text" name="db_host" value="<?= htmlspecialchars($host) ?>" placeholder="localhost">

        <label>Database Username</label>
        <input type="text" name="db_user" value="<?= htmlspecialchars($user) ?>" placeholder="root">

        <label>Database Password</label>
        <input type="password" name="db_pass" placeholder="Leave blank if none">

        <label>Database Name (will be created)</label>
        <input type="text" name="db_name" value="<?= htmlspecialchars($dbName) ?>" placeholder="agri_rental_db">

        <button type="submit">🚀 Run Setup</button>
    </form>
    <?php endif; ?>
</div>
</body>
</html>
