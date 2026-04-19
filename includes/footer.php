<?php

?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <span class="brand-leaf">🌿</span>
            <strong><?= SITE_NAME ?></strong>
            <p>Connecting farmers with the tools they need, when they need them.</p>
        </div>
        <div class="footer-links">
            <h4>Platform</h4>
            <a href="<?= SITE_URL ?>/equipment.php">Browse Equipment</a>
            <a href="<?= SITE_URL ?>/upload.php">List Your Equipment</a>
            <a href="<?= SITE_URL ?>/login.php">Sign In / Register</a>
        </div>
        <div class="footer-links">
            <h4>Categories</h4>
            <a href="<?= SITE_URL ?>/equipment.php?category=1">Tractors</a>
            <a href="<?= SITE_URL ?>/equipment.php?category=2">Harvesters</a>
            <a href="<?= SITE_URL ?>/equipment.php?category=3">Irrigation</a>
            <a href="<?= SITE_URL ?>/equipment.php?category=5">Seeders</a>
        </div>
        <div class="footer-links">
            <h4>Support</h4>
            <a href="#">How it Works</a>
            <a href="#">Safety Tips</a>
            <a href="#">Contact Us</a>
            <a href="#">Terms &amp; Privacy</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© <?= date('Y') ?> <?= SITE_NAME ?>. Built to empower modern agriculture.</p>
    </div>
</footer>

</body>
</html>
