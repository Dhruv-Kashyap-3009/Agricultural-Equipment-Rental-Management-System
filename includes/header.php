<?php

require_once __DIR__ . '/config.php';
$currentUser = getCurrentUser();
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <a href="<?= SITE_URL ?>/index.php" class="brand">
            <span class="brand-leaf">🌿</span>
            <span class="brand-text"><?= SITE_NAME ?></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="<?= SITE_URL ?>/index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
                🏠 Home
            </a>
            <a href="<?= SITE_URL ?>/equipment.php" class="nav-link <?= $currentPage === 'equipment' ? 'active' : '' ?>">
                🚜 Equipment
            </a>
            <?php if ($currentUser): ?>
                <a href="<?= SITE_URL ?>/upload.php" class="nav-link <?= $currentPage === 'upload' ? 'active' : '' ?>">
                    ➕ List Equipment
                </a>
                <a href="<?= SITE_URL ?>/profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">
                    👤 Profile
                </a>
                <a href="<?= SITE_URL ?>/logout.php" class="nav-link nav-link--logout">
                    Sign Out
                </a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php" class="nav-link nav-btn <?= $currentPage === 'login' ? 'active' : '' ?>">
                    Sign In / Register
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
<div class="flash flash--<?= clean($flash['type']) ?>" id="flashMsg">
    <span><?= clean($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()" class="flash-close">✕</button>
</div>
<?php endif; ?>

<script>
document.getElementById('navToggle')?.addEventListener('click', function() {
    document.getElementById('mainNav').classList.toggle('open');
    this.classList.toggle('active');
});
</script>
